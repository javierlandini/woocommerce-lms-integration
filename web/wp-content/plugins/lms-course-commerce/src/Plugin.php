<?php
/**
 * Plugin bootstrap.
 *
 * @package LmsCourseCommerce
 */

namespace LmsCourseCommerce;

use LmsCourseCommerce\Admin\CourseMetaBox;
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

		if ( is_admin() ) {
			( new CourseMetaBox() )->register_hooks();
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
