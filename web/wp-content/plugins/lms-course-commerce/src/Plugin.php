<?php
/**
 * Plugin bootstrap.
 *
 * @package LmsCourseCommerce
 */

namespace LmsCourseCommerce;

use LmsCourseCommerce\Admin\CourseMetaBox;
use LmsCourseCommerce\Cli\CoursesCommand;
use LmsCourseCommerce\Frontend\CatalogQuery;
use LmsCourseCommerce\Frontend\CourseSchema;
use LmsCourseCommerce\Litmos\MockLitmosApi;
use LmsCourseCommerce\PostType\Course;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin's services to WordPress hooks.
 */
final class Plugin {

	/**
	 * Single instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Get (and on first call, boot) the plugin.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->register_hooks();
		}
		return self::$instance;
	}

	/**
	 * Attach every service to its hooks.
	 */
	private function register_hooks(): void {
		( new Course() )->register_hooks();
		( new MockLitmosApi() )->register_hooks();
		( new CatalogQuery() )->register_hooks();
		( new CourseSchema() )->register_hooks();

		if ( is_admin() ) {
			( new CourseMetaBox() )->register_hooks();
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'lmscc courses', CoursesCommand::class );
		}
	}

	/**
	 * Activation: register the post type, then rebuild rewrite rules so /courses/ resolves.
	 */
	public static function activate(): void {
		( new Course() )->register_post_type();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation: drop our rewrite rules.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
