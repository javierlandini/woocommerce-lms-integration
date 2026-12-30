<?php
/**
 * Catalog Child theme functions.
 *
 * Storefront enqueues a child theme's style.css by itself, so there is no enqueue here.
 * The theme only presents data: it reads courses through the plugin's lmscc_* helpers
 * and never touches post meta, so it can be replaced by a Divi child theme.
 *
 * @package catalog-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Show course pages full width (no sidebar), using Storefront's own body class.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function catalog_child_body_class( array $classes ): array {
	if ( is_post_type_archive( 'course' ) || is_singular( 'course' ) ) {
		$classes[] = 'storefront-full-width-content';
	}
	return $classes;
}
add_filter( 'body_class', 'catalog_child_body_class' );
