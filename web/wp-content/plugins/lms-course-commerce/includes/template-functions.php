<?php
/**
 * Template helpers for themes.
 *
 * Themes call these instead of reading post meta directly, so the storage can change
 * (milestone 3 moves prices to WooCommerce products) without touching any theme,
 * whether it is the catalog-child theme, Divi or another one.
 *
 * @package LmsCourseCommerce
 */

use LmsCourseCommerce\PostType\Course;

defined( 'ABSPATH' ) || exit;

/**
 * Get display data for a course.
 *
 * @param int|WP_Post|null $post Course post, ID or null for the current post.
 * @return array{litmos_id: string, price: string, member_price: string, eligibility: string, eligibility_label: string, members_only: bool}|null
 */
function lmscc_get_course( $post = null ): ?array {
	$post = get_post( $post );
	if ( ! $post || Course::POST_TYPE !== $post->post_type ) {
		return null;
	}

	$eligibility = Course::sanitize_eligibility( get_post_meta( $post->ID, Course::META_ELIGIBILITY, true ) );
	$options     = Course::eligibility_options();

	$course = array(
		'litmos_id'         => (string) get_post_meta( $post->ID, Course::META_LITMOS_ID, true ),
		'price'             => (string) get_post_meta( $post->ID, Course::META_PRICE, true ),
		'member_price'      => (string) get_post_meta( $post->ID, Course::META_MEMBER_PRICE, true ),
		'eligibility'       => $eligibility,
		'eligibility_label' => $options[ $eligibility ],
		'members_only'      => Course::ELIGIBILITY_MEMBERS === $eligibility,
	);

	/**
	 * Filter the course display data.
	 *
	 * @param array   $course Course data.
	 * @param WP_Post $post   Course post.
	 */
	return apply_filters( 'lmscc_course_data', $course, $post );
}

/**
 * Format an amount as store currency HTML. Returns '' for an empty amount.
 *
 * @param string $amount Decimal amount.
 * @return string Safe HTML.
 */
function lmscc_format_price( string $amount ): string {
	if ( '' === $amount ) {
		return '';
	}
	if ( function_exists( 'wc_price' ) ) {
		return wc_price( $amount );
	}
	return esc_html( '$' . $amount );
}
