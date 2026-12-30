<?php
/**
 * Schema.org JSON-LD for courses.
 *
 * @package LmsCourseCommerce
 */

namespace LmsCourseCommerce\Frontend;

use LmsCourseCommerce\PostType\Course;

defined( 'ABSPATH' ) || exit;

/**
 * Prints Course JSON-LD on single courses and an ItemList on the catalog.
 *
 * This lives in the plugin, not the theme, so structured data survives a theme switch.
 */
final class CourseSchema {

	/**
	 * Hook into WordPress.
	 */
	public function register_hooks(): void {
		add_action( 'wp_head', array( $this, 'print_schema' ) );
	}

	/**
	 * Print the JSON-LD for the current page, if it is a course page.
	 */
	public function print_schema(): void {
		if ( is_singular( Course::POST_TYPE ) ) {
			$data = $this->course( get_queried_object() );
		} elseif ( is_post_type_archive( Course::POST_TYPE ) ) {
			$data = $this->item_list();
		} else {
			return;
		}

		/**
		 * Filter the JSON-LD before output. Return an empty value to print nothing.
		 *
		 * @param array $data Schema.org data.
		 */
		$data = apply_filters( 'lmscc_course_schema', $data );
		if ( empty( $data ) ) {
			return;
		}

		// JSON_HEX_TAG turns "<" into \u003C, so no value can close the script tag.
		wp_print_inline_script_tag(
			(string) wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ),
			array( 'type' => 'application/ld+json' )
		);
	}

	/**
	 * Course entity for one post.
	 *
	 * @param \WP_Post $post Course post.
	 * @return array<string, mixed>
	 */
	private function course( \WP_Post $post ): array {
		$course = lmscc_get_course( $post );
		$url    = get_permalink( $post );

		$data = array(
			'@context'          => 'https://schema.org',
			'@type'             => 'Course',
			'name'              => get_the_title( $post ),
			'description'       => wp_strip_all_tags( get_the_excerpt( $post ) ),
			'url'               => $url,
			'provider'          => array(
				'@type'  => 'Organization',
				'name'   => get_bloginfo( 'name' ),
				'sameAs' => home_url( '/' ),
			),
			'hasCourseInstance' => array(
				array(
					'@type'      => 'CourseInstance',
					'courseMode' => 'Online',
				),
			),
		);

		if ( $course && '' !== $course['litmos_id'] ) {
			$data['courseCode'] = $course['litmos_id'];
		}

		if ( $course && '' !== $course['price'] ) {
			$data['offers'] = array(
				array(
					'@type'         => 'Offer',
					'category'      => 'Paid',
					'price'         => $course['price'],
					'priceCurrency' => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD',
					'availability'  => 'https://schema.org/InStock',
					'url'           => $url,
				),
			);
		}

		return $data;
	}

	/**
	 * ItemList of the courses on the current archive page.
	 *
	 * @return array<string, mixed>
	 */
	private function item_list(): array {
		global $wp_query;

		$items    = array();
		$position = 1;
		foreach ( $wp_query->posts as $post ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $position++,
				'url'      => get_permalink( $post ),
			);
		}

		return array(
			'@context'        => 'https://schema.org',
			'@type'           => 'ItemList',
			'itemListElement' => $items,
		);
	}
}
