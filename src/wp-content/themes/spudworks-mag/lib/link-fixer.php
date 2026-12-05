<?php
/**
 * spudWorks Magazine — daily plain-link cleanup (WP-Cron).
 *
 * The Insert/Edit Link search (admin/editor-tools.php) hands drafts a plain
 * ?p=ID link, since a draft's slug isn't settled yet. Once that draft goes
 * live the link still works (WordPress redirects it), but every post holding
 * it should point straight at the real permalink. Each morning this job checks
 * only the posts still in motion — scheduled ones, plus those published in the
 * last 48 hours (a wide window in case a run was missed) — and rewrites any
 * ?p=ID link in them whose target is now published. Older published posts are
 * never scanned, so the cost tracks the publishing queue, not the archive.
 *
 * Scheduled as a single event re-armed on init rather than a 'daily'
 * recurrence, so it stays pinned to local wall-clock time across DST changes.
 * Loads on every request because WP-Cron runs off front-end hits.
 */

define('SPUDMAG_LINK_FIXER_HOOK', 'spudmag_fix_plain_links');

// Local time the cleanup runs, a few minutes after the usual 7:00 publish slot.
define('SPUDMAG_LINK_FIXER_TIME', '07:05');

/**
 * Arm the next run if none is pending.
 */
function spudmagLinkFixerSchedule() {
	if (wp_next_scheduled(SPUDMAG_LINK_FIXER_HOOK)) {
		return;
	}

	$next = new DateTimeImmutable('today ' . SPUDMAG_LINK_FIXER_TIME, wp_timezone());
	if ($next->getTimestamp() <= time()) {
		$next = $next->modify('+1 day');
	}
	wp_schedule_single_event($next->getTimestamp(), SPUDMAG_LINK_FIXER_HOOK);
}
add_action('init', 'spudmagLinkFixerSchedule');

/**
 * Drop the pending run when the theme is switched away from.
 */
function spudmagLinkFixerUnschedule() {
	wp_clear_scheduled_hook(SPUDMAG_LINK_FIXER_HOOK);
}
add_action('switch_theme', 'spudmagLinkFixerUnschedule');

/**
 * Rewrite plain ?p=ID links to published posts inside the in-flight posts.
 *
 * Two queries regardless of archive size: one for the candidate posts, one
 * (in spudmagRewritePlainLinks) to learn which of the IDs they link to are
 * published. Links to targets still unpublished are left for a later run.
 *
 * @return int Number of posts whose content changed.
 */
function spudmagFixPlainLinks() {
	global $wpdb;

	$since = gmdate('Y-m-d H:i:s', time() - 48 * HOUR_IN_SECONDS);
	$candidates = $wpdb->get_results($wpdb->prepare(
		"SELECT ID, post_content FROM {$wpdb->posts}
		 WHERE post_type <> 'revision'
		   AND (post_status = 'future' OR (post_status = 'publish' AND post_date_gmt >= %s))
		   AND post_content LIKE %s",
		$since,
		'%' . $wpdb->esc_like('?p=') . '%'
	));

	return spudmagRewritePlainLinks($candidates);
}
add_action(SPUDMAG_LINK_FIXER_HOOK, 'spudmagFixPlainLinks');

/**
 * Fix a post's links the moment it is first scheduled, so the morning run
 * only has to catch targets that publish later. Rescheduling (future to
 * future) is left to the cron.
 */
function spudmagFixPlainLinksOnSchedule($newStatus, $oldStatus, $post) {
	if ($newStatus !== 'future' || $oldStatus === 'future' || $post->post_type === 'revision') {
		return;
	}
	spudmagRewritePlainLinks(array($post));
}
add_action('transition_post_status', 'spudmagFixPlainLinksOnSchedule', 10, 3);

/**
 * Swap ?p=ID links to published posts for their permalinks in the given posts.
 *
 * Writes post_content directly rather than through wp_update_post(), so the
 * fix doesn't spawn revisions, bump modified dates or re-fire save_post
 * handlers for what is a mechanical URL swap. Safe inside
 * transition_post_status: the row is already saved by the time it fires.
 *
 * @param object[] $posts Objects with ID and post_content (rows or WP_Posts).
 * @return int Number of posts whose content changed.
 */
function spudmagRewritePlainLinks($posts) {
	global $wpdb;

	if (!$posts) {
		return 0;
	}

	// The home URL with either scheme (or none), an optional slash, then ?p=ID.
	$host = preg_quote(preg_replace('#^https?:#', '', untrailingslashit(home_url())), '#');
	$pattern = '#(?:https?:)?' . $host . '/?\?p=(\d+)(?!\d)#';

	$linkedIds = array();
	foreach ($posts as $post) {
		if (preg_match_all($pattern, $post->post_content, $matches)) {
			$linkedIds = array_merge($linkedIds, $matches[1]);
		}
	}
	$linkedIds = array_unique(array_map('intval', $linkedIds));
	if (!$linkedIds) {
		return 0;
	}

	$placeholders = implode(',', array_fill(0, count($linkedIds), '%d'));
	$publishedIds = $wpdb->get_col($wpdb->prepare(
		"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND ID IN ($placeholders)",
		$linkedIds
	));
	if (!$publishedIds) {
		return 0;
	}
	$publishedIds = array_flip(array_map('intval', $publishedIds));

	$changed = 0;
	foreach ($posts as $post) {
		$content = preg_replace_callback($pattern, function ($match) use ($publishedIds) {
			return isset($publishedIds[(int) $match[1]]) ? get_permalink((int) $match[1]) : $match[0];
		}, $post->post_content);
		if ($content === null || $content === $post->post_content) {
			continue;
		}

		$wpdb->update($wpdb->posts, array('post_content' => $content), array('ID' => $post->ID));
		clean_post_cache($post->ID);
		$changed++;
	}

	return $changed;
}
