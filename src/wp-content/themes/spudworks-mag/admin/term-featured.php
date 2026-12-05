<?php
/**
 * "Featured" flag for tags.
 *
 * Only featured tags appear as chips in article headers and on cards (see
 * spudmagTermChips()); the under-post tag list still shows every tag. The flag
 * lives in termmeta under METATERMFEATURED as '1'. Not featured means *no row*
 * (unchecking deletes it), so the front-end query is a plain join and tags
 * created anywhere else (e.g. the post editor's tag box) are non-featured by
 * default.
 *
 * Adds the checkbox to both the Add New Tag form and the Edit Tag screen, and a
 * ✓ / ✗ "Featured" column ahead of Count on the tag list table.
 */

define('SPUDMAG_TERM_FEATURED_NONCE', 'spudmag_term_featured_nonce');

/**
 * Checkbox on the Add New Tag form beside the list table.
 */
function spudmagTermFeaturedAddField() {
	wp_nonce_field('spudmagTermFeatured', SPUDMAG_TERM_FEATURED_NONCE);
	?>
	<div class="form-field term-featured-wrap">
		<label for="spudmag-term-featured">
			<input type="checkbox" name="spudmag_term_featured" id="spudmag-term-featured" value="1">
			<?php esc_html_e('Featured', 'spudworks-mag'); ?>
		</label>
		<p><?php esc_html_e('Featured tags can appear on cards and article headers. All tags still show at the bottom of a post.', 'spudworks-mag'); ?></p>
	</div>
	<?php
}
add_action('post_tag_add_form_fields', 'spudmagTermFeaturedAddField');

/**
 * Checkbox row on the Edit Tag screen.
 */
function spudmagTermFeaturedEditField($term) {
	$isFeatured = get_term_meta($term->term_id, METATERMFEATURED, true) === '1';
	?>
	<tr class="form-field term-featured-wrap">
		<th scope="row"><?php esc_html_e('Featured', 'spudworks-mag'); ?></th>
		<td>
			<?php wp_nonce_field('spudmagTermFeatured', SPUDMAG_TERM_FEATURED_NONCE); ?>
			<label for="spudmag-term-featured">
				<input type="checkbox" name="spudmag_term_featured" id="spudmag-term-featured" value="1"<?php checked($isFeatured); ?>>
				<?php esc_html_e('Featured', 'spudworks-mag'); ?>
			</label>
			<p class="description"><?php esc_html_e('Featured tags can appear on cards and article headers. All tags still show at the bottom of a post.', 'spudworks-mag'); ?></p>
		</td>
	</tr>
	<?php
}
add_action('post_tag_edit_form_fields', 'spudmagTermFeaturedEditField');

/**
 * Save the flag from either form. Requires our nonce, so saves that never
 * showed the checkbox (Quick Edit, the post editor's tag box, wp-cli) leave
 * the flag untouched instead of clearing it.
 */
function spudmagTermFeaturedSave($termId) {
	if (!isset($_POST[SPUDMAG_TERM_FEATURED_NONCE])) {
		return;
	}
	if (!wp_verify_nonce(sanitize_key(wp_unslash($_POST[SPUDMAG_TERM_FEATURED_NONCE])), 'spudmagTermFeatured')) {
		return;
	}
	if (!current_user_can('edit_term', $termId)) {
		return;
	}

	if (!empty($_POST['spudmag_term_featured'])) {
		update_term_meta($termId, METATERMFEATURED, '1');
	} else {
		delete_term_meta($termId, METATERMFEATURED);
	}
}
add_action('created_post_tag', 'spudmagTermFeaturedSave');
add_action('edited_post_tag', 'spudmagTermFeaturedSave');

/**
 * Insert the Featured column just before Count ('posts').
 */
function spudmagTermFeaturedColumn($columns) {
	$newColumns = array();
	foreach ($columns as $key => $label) {
		if ($key === 'posts') {
			$newColumns['spudmag_featured'] = __('Featured', 'spudworks-mag');
		}
		$newColumns[$key] = $label;
	}
	if (!isset($newColumns['spudmag_featured'])) {
		$newColumns['spudmag_featured'] = __('Featured', 'spudworks-mag');
	}
	return $newColumns;
}
add_filter('manage_edit-post_tag_columns', 'spudmagTermFeaturedColumn');

/**
 * Green ✓ / red ✗ per row. get_terms() primes the term-meta cache for the whole
 * list table, so get_term_meta() here costs no extra queries.
 */
function spudmagTermFeaturedColumnContent($content, $columnName, $termId) {
	if ($columnName !== 'spudmag_featured') {
		return $content;
	}
	if (get_term_meta($termId, METATERMFEATURED, true) === '1') {
		return '<span class="spudmag-featured spudmag-featured--yes" aria-hidden="true">&#10003;</span>'
			. '<span class="screen-reader-text">' . esc_html__('Featured', 'spudworks-mag') . '</span>';
	}
	return '<span class="spudmag-featured spudmag-featured--no" aria-hidden="true">&#10007;</span>'
		. '<span class="screen-reader-text">' . esc_html__('Not featured', 'spudworks-mag') . '</span>';
}
add_filter('manage_post_tag_custom_column', 'spudmagTermFeaturedColumnContent', 10, 3);
