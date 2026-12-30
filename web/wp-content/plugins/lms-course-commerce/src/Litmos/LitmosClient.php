<?php
/**
 * Litmos API client.
 *
 * @package LmsCourseCommerce
 */

namespace LmsCourseCommerce\Litmos;

defined( 'ABSPATH' ) || exit;

/**
 * Reads courses from Litmos (or the local mock) over HTTP, cached in a transient.
 */
final class LitmosClient {

	public const CACHE_KEY = 'lmscc_litmos_courses';

	/**
	 * Constructor.
	 *
	 * @param string $base_url  API base URL, without trailing slash.
	 * @param string $api_key   Litmos API key, sent as the "apikey" header.
	 * @param int    $cache_ttl Seconds to cache the course list.
	 */
	public function __construct(
		private string $base_url,
		private string $api_key,
		private int $cache_ttl = HOUR_IN_SECONDS
	) {}

	/**
	 * Build a client from environment variables, falling back to the local mock.
	 *
	 * LITMOS_API_BASE and LITMOS_API_KEY come from the gitignored .ddev/.env.
	 */
	public static function from_environment(): self {
		$base = (string) getenv( 'LITMOS_API_BASE' );
		$key  = (string) getenv( 'LITMOS_API_KEY' );

		if ( '' === $base ) {
			// The mock is this same site. Use http: WordPress's bundled CA list does not
			// trust DDEV's local mkcert certificate, so an https loopback would fail.
			$base = untrailingslashit( set_url_scheme( rest_url( MockLitmosApi::REST_NAMESPACE ), 'http' ) );
			$key  = '' === $key ? 'mock-api-key' : $key;
		}

		return new self( $base, $key );
	}

	/**
	 * Get all courses.
	 *
	 * @param bool $force_refresh Skip the transient and call the API.
	 * @return array<int, array<string, mixed>>|\WP_Error
	 */
	public function get_courses( bool $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$url = add_query_arg(
			array(
				'source' => 'lms-course-commerce',
				'format' => 'json',
			),
			$this->base_url . '/courses'
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 15,
				'headers' => array(
					'apikey' => $this->api_key,
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $status ) {
			return new \WP_Error(
				'lmscc_litmos_http',
				sprintf( 'Litmos returned HTTP %d for %s', $status, $url )
			);
		}

		$courses = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $courses ) ) {
			return new \WP_Error( 'lmscc_litmos_json', 'Litmos returned invalid JSON.' );
		}

		set_transient( self::CACHE_KEY, $courses, $this->cache_ttl );

		return $courses;
	}
}
