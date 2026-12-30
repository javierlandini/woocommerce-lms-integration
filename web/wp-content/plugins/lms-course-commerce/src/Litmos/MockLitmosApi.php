<?php
/**
 * Local mock of the Litmos REST API.
 *
 * @package LmsCourseCommerce
 */

namespace LmsCourseCommerce\Litmos;

defined( 'ABSPATH' ) || exit;

/**
 * Serves a fake Litmos API from WordPress's own REST API, only on local or development sites.
 *
 * The real API lives at https://api.litmos.com/v1.svc and authenticates with an "apikey" header.
 * This mock keeps the same path and header, so LitmosClient works unchanged against either.
 */
final class MockLitmosApi {

	public const REST_NAMESPACE = 'lmscc-mock/v1';

	/**
	 * Whether the mock is available in this environment.
	 */
	public static function is_enabled(): bool {
		return in_array( wp_get_environment_type(), array( 'local', 'development' ), true );
	}

	/**
	 * Hook into WordPress.
	 */
	public function register_hooks(): void {
		if ( self::is_enabled() ) {
			add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		}
	}

	/**
	 * Register the mock routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/courses',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_courses' ),
				'permission_callback' => array( $this, 'check_api_key' ),
			)
		);
	}

	/**
	 * Like Litmos, refuse requests without an apikey header.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function check_api_key( \WP_REST_Request $request ) {
		if ( '' !== (string) $request->get_header( 'apikey' ) ) {
			return true;
		}
		return new \WP_Error( 'lmscc_mock_unauthorized', 'Missing apikey header.', array( 'status' => 401 ) );
	}

	/**
	 * GET /courses: return the course list from data/litmos-courses.json.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_courses() {
		$json    = file_get_contents( LMSCC_PLUGIN_DIR . 'data/litmos-courses.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file, not a URL.
		$courses = false === $json ? null : json_decode( $json, true );
		if ( ! is_array( $courses ) ) {
			return new \WP_Error( 'lmscc_mock_feed', 'Mock feed is missing or invalid.', array( 'status' => 500 ) );
		}
		return rest_ensure_response( $courses );
	}
}
