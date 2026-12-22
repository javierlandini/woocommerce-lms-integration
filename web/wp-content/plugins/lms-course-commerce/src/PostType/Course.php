<?php
/**
 * The "course" custom post type and its meta fields.
 *
 * @package LmsCourseCommerce
 */

namespace LmsCourseCommerce\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the course post type and its registered (typed, sanitized, REST-exposed) meta.
 */
final class Course {

	public const POST_TYPE = 'course';

	public const META_LITMOS_ID    = '_lmscc_litmos_course_id';
	public const META_PRICE        = '_lmscc_price';
	public const META_MEMBER_PRICE = '_lmscc_member_price';
	public const META_ELIGIBILITY  = '_lmscc_eligibility';

	public const ELIGIBILITY_PUBLIC  = 'public';
	public const ELIGIBILITY_MEMBERS = 'members_only';

	/**
	 * Hook into WordPress.
	 */
	public function register_hooks(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_meta' ) );
	}

	/**
	 * Allowed eligibility values and their labels.
	 *
	 * @return array<string, string>
	 */
	public static function eligibility_options(): array {
		return array(
			self::ELIGIBILITY_PUBLIC  => __( 'Anyone can buy', 'lms-course-commerce' ),
			self::ELIGIBILITY_MEMBERS => __( 'Members only', 'lms-course-commerce' ),
		);
	}

	/**
	 * Register the post type.
	 */
	public function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Courses', 'lms-course-commerce' ),
					'singular_name' => __( 'Course', 'lms-course-commerce' ),
					'add_new_item'  => __( 'Add New Course', 'lms-course-commerce' ),
					'edit_item'     => __( 'Edit Course', 'lms-course-commerce' ),
					'all_items'     => __( 'All Courses', 'lms-course-commerce' ),
					'search_items'  => __( 'Search Courses', 'lms-course-commerce' ),
					'not_found'     => __( 'No courses found.', 'lms-course-commerce' ),
				),
				'public'       => true,
				'has_archive'  => 'courses',
				'rewrite'      => array(
					'slug'       => 'courses',
					'with_front' => false,
				),
				'menu_icon'    => 'dashicons-welcome-learn-more',
				// "custom-fields" is required for registered meta to appear in the REST API.
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields' ),
				'show_in_rest' => true,
			)
		);
	}

	/**
	 * Register the course meta fields.
	 *
	 * The leading underscore makes each key "protected": hidden from the generic
	 * Custom Fields box, so it is only edited through our meta box or the REST API.
	 */
	public function register_meta(): void {
		$fields = array(
			self::META_LITMOS_ID    => array(
				'description'       => 'Litmos course ID used for enrollment.',
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			),
			self::META_PRICE        => array(
				'description'       => 'List price, decimal string such as "199.00".',
				'sanitize_callback' => array( self::class, 'sanitize_price' ),
				'default'           => '',
			),
			self::META_MEMBER_PRICE => array(
				'description'       => 'Price for members, decimal string. Empty means no member discount.',
				'sanitize_callback' => array( self::class, 'sanitize_price' ),
				'default'           => '',
			),
			self::META_ELIGIBILITY  => array(
				'description'       => 'Who may buy the course.',
				'sanitize_callback' => array( self::class, 'sanitize_eligibility' ),
				'default'           => self::ELIGIBILITY_PUBLIC,
			),
		);

		foreach ( $fields as $key => $args ) {
			register_post_meta(
				self::POST_TYPE,
				$key,
				array_merge(
					$args,
					array(
						'type'          => 'string',
						'single'        => true,
						'show_in_rest'  => true,
						// Protected meta needs an explicit auth callback to be writable over REST.
						'auth_callback' => static function ( $allowed, $meta_key, $post_id ) {
							return current_user_can( 'edit_post', $post_id );
						},
					)
				)
			);
		}
	}

	/**
	 * Normalize a price to a two-decimal string, or '' when empty or invalid.
	 *
	 * Prices are stored as strings, not floats, as WooCommerce does, to avoid rounding drift.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_price( $value ): string {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $value || ! is_numeric( $value ) || (float) $value < 0 ) {
			return '';
		}
		return number_format( (float) $value, 2, '.', '' );
	}

	/**
	 * Keep eligibility to a known value.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_eligibility( $value ): string {
		$value = is_string( $value ) ? sanitize_key( $value ) : '';
		return array_key_exists( $value, self::eligibility_options() ) ? $value : self::ELIGIBILITY_PUBLIC;
	}
}
