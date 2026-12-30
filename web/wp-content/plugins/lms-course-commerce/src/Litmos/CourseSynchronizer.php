<?php
/**
 * Litmos feed to course post synchronizer.
 *
 * @package LmsCourseCommerce
 */

namespace LmsCourseCommerce\Litmos;

use LmsCourseCommerce\PostType\Course;

defined( 'ABSPATH' ) || exit;

/**
 * Creates and updates course posts from Litmos course records.
 *
 * Field ownership: Litmos owns title, descriptions and active status. WordPress owns
 * price, member price and eligibility: the feed price only seeds a newly created course.
 * Unchanged records are skipped by comparing a hash of the source record, so the sync
 * can run any number of times.
 */
final class CourseSynchronizer {

	public const META_SOURCE_HASH = '_lmscc_litmos_hash';

	/**
	 * Sync a list of Litmos courses.
	 *
	 * @param array<int, array<string, mixed>> $courses Litmos course records.
	 * @param bool                             $dry_run Report changes without saving.
	 * @return array<int, array{litmos_id: string, title: string, action: string, post_id: int}>
	 */
	public function sync( array $courses, bool $dry_run = false ): array {
		$report = array();

		foreach ( $courses as $course ) {
			$report[] = $this->sync_one( is_array( $course ) ? $course : array(), $dry_run );
		}

		return $report;
	}

	/**
	 * Sync a single record.
	 *
	 * @param array<string, mixed> $course  Litmos course record.
	 * @param bool                 $dry_run Report without saving.
	 * @return array{litmos_id: string, title: string, action: string, post_id: int}
	 */
	private function sync_one( array $course, bool $dry_run ): array {
		$litmos_id = sanitize_text_field( (string) ( $course['Id'] ?? '' ) );
		$title     = sanitize_text_field( (string) ( $course['Name'] ?? '' ) );
		$row       = array(
			'litmos_id' => $litmos_id,
			'title'     => $title,
			'action'    => 'skipped',
			'post_id'   => 0,
		);

		if ( '' === $litmos_id || '' === $title ) {
			return $row;
		}

		$hash    = md5( (string) wp_json_encode( $course ) );
		$post_id = $this->find_post_id( $litmos_id );

		if ( $post_id && get_post_meta( $post_id, self::META_SOURCE_HASH, true ) === $hash ) {
			$row['action']  = 'unchanged';
			$row['post_id'] = $post_id;
			return $row;
		}

		$postarr = array(
			'post_type'    => Course::POST_TYPE,
			'post_title'   => $title,
			'post_content' => wp_kses_post( (string) ( $course['EcommerceLongDescription'] ?? $course['Description'] ?? '' ) ),
			'post_excerpt' => sanitize_textarea_field( (string) ( $course['EcommerceShortDescription'] ?? '' ) ),
			'post_status'  => empty( $course['Active'] ) ? 'draft' : 'publish',
			'meta_input'   => array(
				Course::META_LITMOS_ID => $litmos_id,
				self::META_SOURCE_HASH => $hash,
			),
		);

		if ( $post_id ) {
			$postarr['ID'] = $post_id;
			$row['action'] = 'updated';
		} else {
			// Seed commerce fields only on create; editors own them afterwards.
			$postarr['meta_input'][ Course::META_PRICE ]       = empty( $course['ForSale'] ) ? '' : ( $course['Price'] ?? '' );
			$postarr['meta_input'][ Course::META_ELIGIBILITY ] = Course::ELIGIBILITY_PUBLIC;

			$row['action'] = 'created';
		}

		if ( $dry_run ) {
			$row['post_id'] = $post_id;
			return $row;
		}

		$result = $post_id ? wp_update_post( $postarr, true ) : wp_insert_post( $postarr, true );
		if ( is_wp_error( $result ) ) {
			$row['action'] = 'error: ' . $result->get_error_message();
			return $row;
		}

		$row['post_id'] = (int) $result;
		return $row;
	}

	/**
	 * Find the course post for a Litmos ID, in any status except trash.
	 *
	 * @param string $litmos_id Litmos course ID.
	 */
	private function find_post_id( string $litmos_id ): int {
		$ids = get_posts(
			array(
				'post_type'      => Course::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small table; runs only during sync.
				'meta_query'     => array(
					array(
						'key'   => Course::META_LITMOS_ID,
						'value' => $litmos_id,
					),
				),
			)
		);

		return $ids ? (int) $ids[0] : 0;
	}
}
