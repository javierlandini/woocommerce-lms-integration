<?php
/**
 * Plugin Name:       LMS Course Commerce
 * Description:       Sells Litmos courses through WooCommerce and syncs buyers to HubSpot. Interview demo project.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Javier Landini
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lms-course-commerce
 * WC requires at least: 9.0
 *
 * @package LmsCourseCommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'LMSCC_VERSION', '0.1.0' );
define( 'LMSCC_PLUGIN_FILE', __FILE__ );
define( 'LMSCC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/*
 * Minimal PSR-4 autoloader: LmsCourseCommerce\PostType\Course => src/PostType/Course.php.
 * No Composer needed at runtime, so the plugin folder can be zipped and installed as is.
 */
spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'LmsCourseCommerce\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) );
		$file     = LMSCC_PLUGIN_DIR . 'src/' . $relative . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

/*
 * Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
 * Must run on before_woocommerce_init. The plugin only touches orders through
 * WC_Order CRUD methods, never through post meta, so this is true.
 */
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', LMSCC_PLUGIN_FILE, true );
		}
	}
);

require LMSCC_PLUGIN_DIR . 'includes/template-functions.php';

register_activation_hook( __FILE__, array( \LmsCourseCommerce\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \LmsCourseCommerce\Plugin::class, 'deactivate' ) );

// Boot after all plugins are loaded, so WooCommerce classes are available.
add_action( 'plugins_loaded', array( \LmsCourseCommerce\Plugin::class, 'instance' ) );
