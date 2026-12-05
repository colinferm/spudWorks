<?php
/**
 * spudWorks Magazine — display + query helpers.
 *
 * These are deliberately built on WP_Query and the core meta/term APIs rather
 * than raw SQL so the theme behaves correctly on any subsite of a multisite
 * network and degrades gracefully against arbitrary content.
 */

/**
 * One "beat" of the varied card rhythm used by the home grid and archives.
 * Cycling this across a list of posts yields an irregular, hand-composed
 * layout rather than a uniform matrix. Returns array('tpl' => ..., 'span' => ...).
 * Spans only take effect at the 6-column desktop breakpoint.
 */
function spudmagCardBeat($index) {
	$rhythm = array(
		array('tpl' => 'card-overlay', 'span' => 'span-3 row-2'),
		array('tpl' => 'card-under',   'span' => 'span-3'),
		array('tpl' => 'card-under',   'span' => 'span-3'),
		array('tpl' => 'card-overlay', 'span' => 'span-2'),
		array('tpl' => 'card-overlay',   'span' => 'span-2'),
		array('tpl' => 'card-overlay',   'span' => 'span-2'),
		array('tpl' => 'card-under',   'span' => 'span-3'),
		array('tpl' => 'card-overlay', 'span' => 'span-3 row-2'),
		array('tpl' => 'card-under',   'span' => 'span-3'),
		array('tpl' => 'card-overlay', 'span' => 'span-3'),
		array('tpl' => 'card-under',   'span' => 'span-3'),
		array('tpl' => 'card-under',   'span' => 'span-3'),
		array('tpl' => 'card-overlay', 'span' => 'span-3')
	);
	return $rhythm[$index % count($rhythm)];
}

/**
 * The chosen content template for a post: 'default', 'fiction', or 'showcase'.
 */
function spudmagGetTemplate($postId) {
	$value = get_post_meta($postId, METATEMPLATE, true);
	$allowed = array('default', 'fiction', 'showcase');
	return in_array($value, $allowed, true) ? $value : 'showcase';
}

/**
 * The chosen page template for a page: 'default' or 'landing'. Unlike posts
 * (spudmagGetTemplate() defaults unset to 'showcase'), an unset page always
 * falls back to 'default' so every existing page keeps its current look.
 */
function spudmagGetPageTemplate($postId) {
	$value = get_post_meta($postId, METAPAGETEMPLATE, true);
	$allowed = array('default', 'landing');
	return in_array($value, $allowed, true) ? $value : 'default';
}

/**
 * The two Landing Page sidebar galleries. Always returns exactly two entries
 * — array('title' => string, 'ids' => int[], 'columns' => int 1-6) — so
 * callers never need to check array shape, only whether 'ids' is empty.
 */
function spudmagGetPageGalleries($postId) {
	$stored = get_post_meta($postId, METAGALLERIES, true);
	$stored = is_array($stored) ? $stored : array();

	$galleries = array();
	for ($i = 0; $i < 2; $i++) {
		$entry = isset($stored[$i]) && is_array($stored[$i]) ? $stored[$i] : array();
		$ids = isset($entry['ids']) && is_array($entry['ids']) ? array_map('intval', $entry['ids']) : array();
		$columns = isset($entry['columns']) ? (int) $entry['columns'] : 2;
		$galleries[] = array(
			'title'   => isset($entry['title']) ? (string) $entry['title'] : '',
			'ids'     => array_values(array_filter($ids)),
			'columns' => max(1, min(6, $columns ?: 2))
		);
	}
	return $galleries;
}

/**
 * The hand-picked "related articles" list for a Landing Page, in curator
 * order. Filters to posts that are still published, so a later unpublish or
 * delete quietly drops the entry instead of leaving a dead card.
 *
 * @return int[]
 */
function spudmagGetPageRelated($postId) {
	$stored = get_post_meta($postId, METARELATED, true);
	$stored = is_array($stored) ? $stored : array();

	$related = array();
	foreach ($stored as $id) {
		$id = (int) $id;
		if ($id > 0 && get_post_status($id) === 'publish' && !in_array($id, $related, true)) {
			$related[] = $id;
		}
	}
	return $related;
}

/**
 * The heading for a Landing Page's related-articles section. Falls back to a
 * sensible default when left blank.
 */
function spudmagGetPageRelatedTitle($postId) {
	$title = trim((string) get_post_meta($postId, METARELATEDTITLE, true));
	return $title !== '' ? $title : __('Related Articles', 'spudworks-mag');
}

/**
 * The optional secondary headline for a post (empty string if none).
 */
function spudmagGetSubhead($postId) {
	return trim((string) get_post_meta($postId, METASUBHEAD, true));
}

/**
 * The review rating for a post on a 0.5-5 scale (0.0 when unset/blank). Only
 * meaningful for posts in the Reviews category; used to emit a schema Review.
 */
function spudmagGetRating($postId) {
	$value = get_post_meta($postId, METARATING, true);
	if (is_array($value)) {
		$value = reset($value);
	}
	if ($value === '' || $value === null) {
		return 0.0;
	}
	return max(0.0, min(5.0, (float) $value));
}

/**
 * The name of the thing a review is about (empty string if none).
 */
function spudmagGetReviewItem($postId) {
	$value = get_post_meta($postId, METAREVIEWITEM, true);
	if (is_array($value)) {
		$value = reset($value);
	}
	return trim((string) $value);
}

/**
 * The schema.org @types Google accepts for a Review's itemReviewed (a subset of
 * the broader schema vocabulary — plain "Thing" is valid schema but Google
 * rejects it for review snippets). Key = the @type emitted in the JSON-LD;
 * value = the label shown in the editor. Ordered alphabetically by label.
 */
function spudmagReviewTypes() {
	return array(
		'SoftwareApplication' => __('App', 'spudworks-mag'),
		'Audiobook'           => __('Audio Book', 'spudworks-mag'),
		'Book'              => __('Book', 'spudworks-mag'),
		'BookSeries'          => __('Book Series', 'spudworks-mag'),
		'Course'              => __('Course List', 'spudworks-mag'),
		'Game'                => __('Game', 'spudworks-mag'),
		'Movie'               => __('Movie', 'spudworks-mag'),
		'MovieSeries'         => __('Movie Series', 'spudworks-mag'),
		'PodcastEpisode'      => __('Podcast Episode', 'spudworks-mag'),
		'PodcastSeason'       => __('Podcast Season', 'spudworks-mag'),
		'PodcastSeries'       => __('Podcast Series', 'spudworks-mag'),
		'Product'             => __('Product', 'spudworks-mag'),
		'TVEpisode'           => __('TV Episode', 'spudworks-mag'),
		'TVSeason'            => __('TV Season', 'spudworks-mag'),
		'TVSeries'            => __('TV Series', 'spudworks-mag'),
		'VideoGame'           => __('Video Game', 'spudworks-mag'),
		'VideoGameSeries'     => __('Video Game Series', 'spudworks-mag')
	);
}

/**
 * The chosen itemReviewed @type for a post, validated against the allowed list.
 * Falls back to the generic-but-Google-valid 'Product' when nothing valid is set.
 */
function spudmagGetReviewType($postId) {
	$value = get_post_meta($postId, METAREVIEWTYPE, true);
	if (is_array($value)) {
		$value = reset($value);
	}
	$value = (string) $value;
	return array_key_exists($value, spudmagReviewTypes()) ? $value : 'Product';
}

/**
 * A post's primary category: the first real (non-"uncategorized") category,
 * which drives the breadcrumb trail and schema articleSection. Returns a
 * WP_Term or null when the post has only the default category.
 */
function spudmagPrimaryCategory($postId) {
	$cats = get_the_category($postId);
	if (!is_array($cats)) {
		return null;
	}
	foreach ($cats as $cat) {
		if ($cat->slug !== 'uncategorized') {
			return $cat;
		}
	}
	return null;
}

/**
 * Sort terms by popularity (post count, most first); ties break by name so the
 * order is stable wherever this runs.
 */
function spudmagTermCountSort($a, $b) {
	if ($a->count === $b->count) {
		return strcasecmp($a->name, $b->name);
	}
	return $b->count - $a->count;
}

/**
 * A post's *featured* tags (termmeta METATERMFEATURED = '1'), most popular
 * first, ties by name. Returns lightweight objects with term_id/name/slug/
 * count, enough for get_term_link() via the term_id.
 *
 * @return object[]
 */
function spudmagFeaturedTags($postId) {
	global $wpdb;

	$sql = $wpdb->prepare(
		"SELECT t.term_id, t.name, t.slug, tt.count
		FROM {$wpdb->term_relationships} tr
		INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'post_tag'
		INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
		INNER JOIN {$wpdb->termmeta} tm ON tm.term_id = t.term_id AND tm.meta_key = %s AND tm.meta_value = '1'
		WHERE tr.object_id = %d
		ORDER BY tt.count DESC, t.name ASC",
		METATERMFEATURED,
		$postId
	);
	$rows = $wpdb->get_results($sql);
	return is_array($rows) ? $rows : array();
}

/**
 * Output tag/category "chips" for a post:
 *   1. the post's single most popular category first (by post count, skipping
 *      the default "uncategorized");
 *   2. then its tags ordered by popularity (post count, most first).
 *
 * $featuredOnly (the default, used by cards and article headers) limits step 2
 * to featured tags; false (the under-post list) uses every tag. $max caps the
 * total chip count; 0 means no cap. Renders nothing with no terms.
 */
function spudmagTermChips($postId, $max = 3, $featuredOnly = true) {
	$chips = array();

	// Lead with the most popular real category.
	$cats = get_the_category($postId);
	if (is_array($cats)) {
		$cats = array_filter($cats, function($cat) {
			return $cat->slug !== 'uncategorized';
		});
		if (!empty($cats)) {
			usort($cats, 'spudmagTermCountSort');
			$chips[] = $cats[0];
		}
	}

	// Then tags, most popular first.
	if ($featuredOnly) {
		$tags = spudmagFeaturedTags($postId);
		$chips = array_merge($chips, $tags);
	} else {
		$tags = get_the_tags($postId);
		if (is_array($tags)) {
			usort($tags, 'spudmagTermCountSort');
			$chips = array_merge($chips, $tags);
		}
	}

	if ($max > 0) {
		$chips = array_slice($chips, 0, $max);
	}
	if (empty($chips)) {
		return;
	}

	echo '<ul class="term-chips">';
	foreach ($chips as $term) {
		$link = $term instanceof WP_Term ? get_term_link($term) : get_term_link((int) $term->term_id, 'post_tag');
		if (is_wp_error($link)) {
			continue;
		}
		echo '<li><a href="' . esc_url($link) . '">' . esc_html($term->name) . '</a></li>';
	}
	echo '</ul>';
}

/**
 * Whether a byline should be shown for this post. The design hides bylines
 * gracefully; an author with no public display name suppresses it.
 */
function spudmagHasByline($postId) {
	$author = (int) get_post_field('post_author', $postId);
	return $author > 0 && get_the_author_meta('display_name', $author) !== '';
}

/**
 * Posts for the home page: the featured hero (if any), the row of up to 3
 * posts beneath it, and the grid of posts after that. Nothing appears twice
 * across the three.
 *
 * The hero is the newest *published* sticky post, so a sticky post scheduled
 * ahead takes over the hero by itself once its date passes. The row prefers
 * the next-newest sticky posts (so pinning ahead of time reserves a row spot
 * too, not just the hero), newest first; any slots sticky posts don't fill
 * are backfilled with the next latest posts. The grid is everything left
 * over, newest first.
 *
 * Returns an array with keys 'featured' (int post ID, 0 when none),
 * 'row' (int[], up to 3 post IDs) and 'items' (WP_Post[]).
 */
function spudmagHomeItems($count = 12) {
	global $wpdb;

	$featuredId = 0;
	$stickyIds = get_option('sticky_posts');
	$stickyIds = is_array($stickyIds) ? $stickyIds : array();

	// Only the ID is needed downstream, so this stays a single lean lookup
	// rather than a WP_Query that would hydrate a whole post to be thrown away.
	if (!empty($stickyIds)) {
		$placeholders = implode(',', array_fill(0, count($stickyIds), '%d'));

		$featuredId = (int) $wpdb->get_var($wpdb->prepare(
			"SELECT ID
			FROM {$wpdb->posts}
			WHERE post_type = 'post'
				AND post_status = 'publish'
				AND ID IN ($placeholders)
			ORDER BY post_date DESC
			LIMIT 1",
			$stickyIds
		));
	}

	// Same lean lookup for the row, just excluding the hero and capped at 3.
	$rowStickyIds = array();
	$otherStickyIds = array_values(array_diff($stickyIds, array($featuredId)));
	if (!empty($otherStickyIds)) {
		$placeholders = implode(',', array_fill(0, count($otherStickyIds), '%d'));

		$rowStickyIds = array_map('intval', $wpdb->get_col($wpdb->prepare(
			"SELECT ID
			FROM {$wpdb->posts}
			WHERE post_type = 'post'
				AND post_status = 'publish'
				AND ID IN ($placeholders)
			ORDER BY post_date DESC
			LIMIT 3",
			$otherStickyIds
		)));
	}

	$itemsQuery = new WP_Query(array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => $count,
		'ignore_sticky_posts' => true,
		'post__not_in'        => $featuredId ? array($featuredId) : array(),
		'no_found_rows'       => true
	));
	$items = $itemsQuery->posts;
	wp_reset_postdata();

	// Drop any row stickies already in $items (they're about to be placed in
	// the row explicitly), then backfill the row from what's left, newest
	// first, so the rest becomes the grid with nothing repeated.
	$remaining = array_values(array_filter($items, function ($post) use ($rowStickyIds) {
		return !in_array($post->ID, $rowStickyIds, true);
	}));
	$backfillCount = max(0, 3 - count($rowStickyIds));
	$backfillIds = array_map(function ($post) {
		return $post->ID;
	}, array_slice($remaining, 0, $backfillCount));

	$rowIds = array_merge($rowStickyIds, $backfillIds);
	$gridItems = array_slice($remaining, $backfillCount);

	return array('featured' => $featuredId, 'row' => $rowIds, 'items' => $gridItems);
}

/**
 * Related stories for a post, ranked tags-first.
 *
 * Every published post sharing at least one tag (featured or not) is ranked by
 * how many tags it shares, most first, then newest first — in one query, so an
 * older post with heavy overlap isn't crowded out by newer single-tag matches.
 * When that yields fewer than $count, the rest is filled with the newest posts
 * from the same categories.
 *
 * @return int[] post IDs, best match first
 */
function spudmagRelatedStories($postId, $count = 6) {
	global $wpdb;

	$postId = (int) $postId;
	$count = (int) $count;
	$tagIds = wp_get_post_tags($postId, array('fields' => 'ids'));
	$catIds = wp_get_post_categories($postId, array('fields' => 'ids'));

	$related = array();

	if (!empty($tagIds)) {
		$tagIds = array_map('intval', $tagIds);
		$placeholders = implode(',', array_fill(0, count($tagIds), '%d'));
		$sql = $wpdb->prepare(
			"SELECT p.ID, COUNT(*) AS shared
			FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'post_tag'
			INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id AND p.post_type = 'post' AND p.post_status = 'publish'
			WHERE tt.term_id IN ($placeholders) AND p.ID <> %d
			GROUP BY p.ID
			ORDER BY shared DESC, p.post_date DESC
			LIMIT %d",
			array_merge($tagIds, array($postId, $count))
		);
		$tagMatches = $wpdb->get_col($sql);
		$related = array_map('intval', $tagMatches);
	}

	$remaining = $count - count($related);
	if ($remaining > 0 && !empty($catIds)) {
		$catIds = array_map('intval', $catIds);
		$excludeIds = array_merge(array($postId), $related);
		$catPlaceholders = implode(',', array_fill(0, count($catIds), '%d'));
		$excludePlaceholders = implode(',', array_fill(0, count($excludeIds), '%d'));
		$sql = $wpdb->prepare(
			"SELECT DISTINCT p.ID, p.post_date
			FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'category'
			INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id AND p.post_type = 'post' AND p.post_status = 'publish'
			WHERE tt.term_id IN ($catPlaceholders) AND p.ID NOT IN ($excludePlaceholders)
			ORDER BY p.post_date DESC
			LIMIT %d",
			array_merge($catIds, $excludeIds, array($remaining))
		);
		$catMatches = $wpdb->get_col($sql);
		$related = array_merge($related, array_map('intval', $catMatches));
	}

	return $related;
}

/**
 * Every review on a post as a list of array(item, type, rating) entries.
 *
 * A single review keeps the three meta fields scalar; several reviews store
 * each field as an array, index-aligned. Always returns at least one entry
 * (the first mirrors the scalar getters) so callers can loop unconditionally.
 */
function spudmagGetReviews($postId) {
	$items   = get_post_meta($postId, METAREVIEWITEM, true);
	$types   = get_post_meta($postId, METAREVIEWTYPE, true);
	$ratings = get_post_meta($postId, METARATING, true);

	if (!is_array($items) && !is_array($types) && !is_array($ratings)) {
		return array(array(
			'item'   => spudmagGetReviewItem($postId),
			'type'   => spudmagGetReviewType($postId),
			'rating' => spudmagGetRating($postId)
		));
	}

	$items   = (array) $items;
	$types   = (array) $types;
	$ratings = (array) $ratings;
	$count   = max(count($items), count($types), count($ratings));
	$reviewTypes = spudmagReviewTypes();

	$reviews = array();
	for ($i = 0; $i < $count; $i++) {
		$type  = isset($types[$i]) ? (string) $types[$i] : '';
		$value = isset($ratings[$i]) ? (float) $ratings[$i] : 0.0;
		$reviews[] = array(
			'item'   => isset($items[$i]) ? trim((string) $items[$i]) : '',
			'type'   => array_key_exists($type, $reviewTypes) ? $type : 'Product',
			'rating' => max(0.0, min(5.0, $value))
		);
	}
	return $reviews;
}

/**
 * Previous/next image attachments for an image attachment page.
 *
 * Steps through the other images uploaded to the same parent post, in the
 * order WordPress itself uses for attachments (menu_order, then ID), skipping
 * any non-image media. Unattached images have no siblings, so they get no
 * navigation rather than a walk through every orphan on the site.
 *
 * Returns an array with keys 'prev' and 'next' (int attachment IDs, 0 when
 * there is none in that direction).
 */
function spudmagAdjacentImages($attachmentId) {
	global $wpdb;

	$adjacent = array('prev' => 0, 'next' => 0);
	$parentId = (int) wp_get_post_parent_id($attachmentId);
	if ($parentId === 0) {
		return $adjacent;
	}

	// Only IDs are needed to build the links, so skip hydrating posts.
	$siblingIds = array_map('intval', $wpdb->get_col($wpdb->prepare(
		"SELECT ID
		FROM {$wpdb->posts}
		WHERE post_type = 'attachment'
			AND post_parent = %d
			AND post_mime_type LIKE 'image/%%'
		ORDER BY menu_order ASC, ID ASC",
		$parentId
	)));

	$index = array_search((int) $attachmentId, $siblingIds, true);
	if ($index === false) {
		return $adjacent;
	}
	if ($index > 0) {
		$adjacent['prev'] = $siblingIds[$index - 1];
	}
	if ($index < count($siblingIds) - 1) {
		$adjacent['next'] = $siblingIds[$index + 1];
	}
	return $adjacent;
}
