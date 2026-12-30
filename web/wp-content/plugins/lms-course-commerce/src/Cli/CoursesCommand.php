<?php
/**
 * WP-CLI: wp lmscc courses ...
 *
 * @package LmsCourseCommerce
 */

namespace LmsCourseCommerce\Cli;

use LmsCourseCommerce\Litmos\CourseSynchronizer;
use LmsCourseCommerce\Litmos\LitmosClient;
use WP_CLI;
use WP_CLI\Utils;

defined( 'ABSPATH' ) || exit;

/**
 * Manage courses imported from Litmos.
 */
final class CoursesCommand {

	/**
	 * Sync courses from the Litmos feed into course posts.
	 *
	 * The feed is cached in a transient for an hour; use --force to fetch it again.
	 *
	 * ## OPTIONS
	 *
	 * [--force]
	 * : Ignore the cached feed and call the Litmos API.
	 *
	 * [--dry-run]
	 * : Show what would change without saving anything.
	 *
	 * ## EXAMPLES
	 *
	 *     wp lmscc courses sync
	 *     wp lmscc courses sync --force --dry-run
	 *
	 * @param array<int, string>   $args       Positional arguments (unused).
	 * @param array<string, mixed> $assoc_args Flags.
	 */
	public function sync( array $args, array $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- WP-CLI signature.
		$force   = (bool) Utils\get_flag_value( $assoc_args, 'force', false );
		$dry_run = (bool) Utils\get_flag_value( $assoc_args, 'dry-run', false );

		$courses = LitmosClient::from_environment()->get_courses( $force );
		if ( is_wp_error( $courses ) ) {
			WP_CLI::error( $courses->get_error_message() );
		}

		$report = ( new CourseSynchronizer() )->sync( $courses, $dry_run );

		Utils\format_items( 'table', $report, array( 'litmos_id', 'title', 'action', 'post_id' ) );

		$counts = array_count_values( wp_list_pluck( $report, 'action' ) );
		$parts  = array();
		foreach ( $counts as $action => $count ) {
			$parts[] = "{$count} {$action}";
		}
		$prefix = $dry_run ? 'Dry run: ' : '';
		WP_CLI::success( $prefix . implode( ', ', $parts ) . '.' );
	}

	/**
	 * Delete the cached Litmos feed.
	 *
	 * ## EXAMPLES
	 *
	 *     wp lmscc courses clear-cache
	 *
	 * @subcommand clear-cache
	 */
	public function clear_cache(): void {
		delete_transient( LitmosClient::CACHE_KEY );
		WP_CLI::success( 'Litmos course cache cleared.' );
	}
}
