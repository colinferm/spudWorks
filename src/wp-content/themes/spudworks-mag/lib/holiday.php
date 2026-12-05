<?php
/**
 * Holiday themes: seasonal dress-up for the home page, chosen in
 * Customizer -> Site Identity.
 *
 * All of the decoration lives in css/_holiday.scss and is keyed on a single
 * body class (holiday-christmas / holiday-newyear / holiday-july4). This file
 * only decides whether that class is present: on the front page, when a
 * holiday other than "Standard" is selected. Every other page always renders the standard theme.
 */

define('SPUDMAG_HOLIDAY_SETTING', 'spudmag_holiday_theme');

/**
 * The selectable holiday themes, keyed by the slug used in the body class.
 */
function spudmagHolidayThemes() {
	return array(
		'standard'  => __('Standard', 'spudworks-mag'),
		'christmas' => __('Christmas', 'spudworks-mag'),
		'newyear'   => __("New Year's", 'spudworks-mag'),
		'july4'     => __('4th of July', 'spudworks-mag')
	);
}

/**
 * Customizer sanitize callback: anything not in the whitelist falls back to
 * the standard theme.
 */
function spudmagSanitizeHolidayTheme($value) {
	$themes = spudmagHolidayThemes();
	return array_key_exists($value, $themes) ? $value : 'standard';
}

/**
 * The holiday currently selected (always a valid slug).
 */
function spudmagCurrentHoliday() {
	return spudmagSanitizeHolidayTheme(get_theme_mod(SPUDMAG_HOLIDAY_SETTING, 'standard'));
}

/**
 * Adds the "Holiday theme" dropdown to Customizer -> Site Identity.
 */
function spudmagHolidayCustomizer($wpCustomize) {
	$wpCustomize->add_setting(SPUDMAG_HOLIDAY_SETTING, array(
		'type'              => 'theme_mod',
		'capability'        => 'edit_theme_options',
		'default'           => 'standard',
		'transport'         => 'refresh',
		'sanitize_callback' => 'spudmagSanitizeHolidayTheme'
	));

	$wpCustomize->add_control(SPUDMAG_HOLIDAY_SETTING, array(
		'label'       => __('Holiday theme', 'spudworks-mag'),
		'description' => __('Seasonal decorations (hats, falling snow or fireworks, a dressed-up header and footer). Shown on the home page only.', 'spudworks-mag'),
		'section'     => 'title_tagline',
		'type'        => 'select',
		'choices'     => spudmagHolidayThemes(),
		'priority'    => 60
	));
}
add_action('customize_register', 'spudmagHolidayCustomizer');

/**
 * Adds holiday-{slug} to the front page's body classes when a holiday is on.
 */
function spudmagHolidayBodyClass($classes) {
	if (!is_front_page()) {
		return $classes;
	}

	$holiday = spudmagCurrentHoliday();
	if ($holiday !== 'standard') {
		$classes[] = 'holiday-' . $holiday;
	}

	return $classes;
}
add_filter('body_class', 'spudmagHolidayBodyClass');
