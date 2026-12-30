<?php
/**
 * Course archive query adjustments.
 *
 * @package LmsCourseCommerce
 */

namespace LmsCourseCommerce\Frontend;

use LmsCourseCommerce\PostType\Course;

defined( 'ABSPATH' ) || exit;

/**
 * Sorts the /courses/ archive by title and sets the page size.
 */
final class CatalogQuery {

	/**
	 * Hook into WordPress.
	 */
	public function register_hooks(): void {
		add_action( 'pre_get_posts', array( $this, 'adjust' ) );
	}

	/**
	 * Change the main query before it runs (no second query, unlike a custom WP_Query in the template).
	 *
	 * @param \WP_Query $query Query about to run.
	 */
	public function adjust( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( Course::POST_TYPE ) ) {
			return;
		}
		$query->set( 'orderby', 'title' );
		$query->set( 'order', 'ASC' );
		$query->set( 'posts_per_page', 12 );
	}
}
