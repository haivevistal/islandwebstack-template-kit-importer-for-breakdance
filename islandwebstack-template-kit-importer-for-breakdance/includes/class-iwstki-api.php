<?php
/**
 * Connection to the template library service.
 *
 * @package IslandWebStackTemplateKitImporterForBreakdance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Talks to the template library. Nothing is sent until an administrator has
 * connected the site on the plugin's first screen (option iwstki_connected).
 */
class IWSTKI_API {

	/** Largest answer accepted from the library for a kit or build package, in bytes. */
	const MAX_PACKAGE_BYTES = 8388608;

	/** Largest answer accepted from the library for anything else, in bytes. */
	const MAX_ANSWER_BYTES = 2097152;

	/**
	 * Base URL of the template library, without a trailing slash.
	 *
	 * @return string
	 */
	public static function store() {
		/**
		 * Filters the template library URL.
		 *
		 * @param string $url Library URL. Must be an https address.
		 */
		$url  = (string) apply_filters( 'iwstki_store_url', IWSTKI_STORE_URL );
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		if ( 0 !== strpos( $url, 'https://' ) || '' === $host ) {
			$url = IWSTKI_STORE_URL;
		}
		// Only the scheme and host are used, so a filtered address can't carry a path, query or user name.
		return 'https://' . strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	}

	/**
	 * Host name of the template library.
	 *
	 * @return string
	 */
	public static function store_host() {
		return (string) wp_parse_url( self::store(), PHP_URL_HOST );
	}

	/**
	 * Keeps a link from the library only when it points at the library itself.
	 *
	 * @param mixed $url Link from a library answer.
	 * @return string The link, or '' when it points elsewhere.
	 */
	public static function store_link( $url ) {
		$url = is_string( $url ) ? $url : '';
		if ( '' === $url ) {
			return '';
		}
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
			return '';
		}
		$host = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
		$sch  = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
		return ( 'https' === $sch && self::store_host() === $host ) ? esc_url_raw( $url, array( 'https' ) ) : '';
	}

	/**
	 * This site's address, as sent with license and import requests.
	 *
	 * @return string
	 */
	public static function site() {
		return home_url( '/' );
	}

	/**
	 * Whether an administrator has agreed to connect to the library.
	 *
	 * @return bool
	 */
	public static function connected() {
		return (bool) get_option( 'iwstki_connected', false );
	}

	/**
	 * Saved license key, or ''.
	 *
	 * @return string
	 */
	public static function key() {
		return trim( (string) get_option( 'iwstki_license_key', '' ) );
	}

	/**
	 * The saved key with all but its last four characters hidden, for display.
	 *
	 * @return string
	 */
	public static function masked_key() {
		$key = self::key();
		if ( '' === $key ) {
			return '';
		}
		$tail = substr( $key, -4 );
		return preg_replace( '/[A-Z0-9]/', '•', substr( $key, 0, -4 ) ) . $tail;
	}

	/**
	 * Whether a slug is a kit slug or a build code the library could know.
	 *
	 * @param mixed $slug Slug to test.
	 * @return bool
	 */
	public static function valid_slug( $slug ) {
		return is_string( $slug ) && ( (bool) preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,78}[a-z0-9])?$/', $slug ) || self::is_build( $slug ) );
	}

	/**
	 * Clears every cached library answer.
	 */
	public static function clear_cache() {
		delete_transient( 'iwstki_catalog' );
		delete_transient( 'iwstki_license' );
		delete_transient( 'iwstki_builds' );
	}

	/**
	 * Sends one request to the library.
	 *
	 * @param string     $method  GET or POST.
	 * @param string     $path    Path starting with /api/.
	 * @param array|null $body    JSON body, or null.
	 * @param int        $timeout Seconds.
	 * @param int        $limit   Largest answer accepted, in bytes.
	 * @return array|WP_Error Decoded JSON answer.
	 */
	public static function request( $method, $path, $body = null, $timeout = 30, $limit = self::MAX_ANSWER_BYTES ) {
		if ( ! self::connected() ) {
			return new WP_Error( 'iwstki_not_connected', __( 'This site is not connected to the template library yet.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		if ( ! in_array( $method, array( 'GET', 'POST' ), true ) || ! preg_match( '#^/api/[A-Za-z0-9/_%.-]+$#', (string) $path ) || false !== strpos( (string) $path, '..' ) ) {
			return new WP_Error( 'iwstki_bad_request', __( 'Invalid request to the template library.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		$args = array(
			'method'              => $method,
			'timeout'             => $timeout,
			// The library answers directly. Not following redirects keeps every request,
			// and the license key in it, on the library's own host.
			'redirection'         => 0,
			'sslverify'           => true,
			'reject_unsafe_urls'  => true,
			'limit_response_size' => (int) $limit,
			'user-agent'          => 'IslandWebStackTemplateKitImporterForBreakdance/' . IWSTKI_VERSION,
			'headers'             => array(
				'Accept' => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}
		$res = wp_safe_remote_request( self::store() . $path, $args );
		if ( is_wp_error( $res ) ) {
			return new WP_Error(
				'iwstki_http',
				sprintf(
					/* translators: %s: error message from the HTTP request. */
					__( 'Could not reach the template library: %s', 'islandwebstack-template-kit-importer-for-breakdance' ),
					$res->get_error_message()
				)
			);
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( $code >= 300 && $code < 400 ) {
			return new WP_Error(
				'iwstki_redirect',
				sprintf(
					/* translators: %d: HTTP status code. */
					__( 'The template library sent a redirect (HTTP %d), which this plugin does not follow.', 'islandwebstack-template-kit-importer-for-breakdance' ),
					$code
				)
			);
		}
		$raw = (string) wp_remote_retrieve_body( $res );
		if ( strlen( $raw ) >= (int) $limit ) {
			return new WP_Error( 'iwstki_too_big', __( 'The template library sent an answer that is too large.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		$data = json_decode( $raw, true, 64 );
		if ( ! is_array( $data ) ) {
			return new WP_Error(
				'iwstki_bad_json',
				sprintf(
					/* translators: %d: HTTP status code. */
					__( 'The template library sent an unexpected answer (HTTP %d).', 'islandwebstack-template-kit-importer-for-breakdance' ),
					$code
				)
			);
		}
		if ( $code >= 400 ) {
			$msg = isset( $data['error'] ) && is_string( $data['error'] )
				? $data['error']
				: sprintf(
					/* translators: %d: HTTP status code. */
					__( 'Template library error (HTTP %d).', 'islandwebstack-template-kit-importer-for-breakdance' ),
					$code
				);
			return new WP_Error( 'iwstki_api_' . $code, sanitize_text_field( $msg ), $data );
		}
		return $data;
	}

	/**
	 * The list of kits, cached for an hour.
	 *
	 * @param bool $force Skip the cache.
	 * @return array|WP_Error
	 */
	public static function catalog( $force = false ) {
		$cached = get_transient( 'iwstki_catalog' );
		if ( ! $force && is_array( $cached ) ) {
			return $cached;
		}
		$data = self::request( 'GET', '/api/catalog' );
		if ( ! is_wp_error( $data ) ) {
			if ( ! isset( $data['kits'] ) || ! is_array( $data['kits'] ) ) {
				$data['kits'] = array();
			}
			set_transient( 'iwstki_catalog', $data, HOUR_IN_SECONDS );
		}
		return $data;
	}

	/**
	 * One kit from the cached list.
	 *
	 * @param string $slug Kit slug.
	 * @return array|null
	 */
	public static function kit( $slug ) {
		$cat = get_transient( 'iwstki_catalog' );
		if ( ! is_array( $cat ) || empty( $cat['kits'] ) ) {
			return null;
		}
		foreach ( (array) $cat['kits'] as $k ) {
			if ( isset( $k['slug'] ) && $k['slug'] === $slug ) {
				return $k;
			}
		}
		return null;
	}

	/**
	 * Checks the saved key.
	 *
	 * @param string|null $key Key, or null for the saved key.
	 * @return array|WP_Error
	 */
	public static function license_check( $key = null ) {
		$key = null === $key ? self::key() : $key;
		if ( '' === $key ) {
			return new WP_Error( 'iwstki_no_key', __( 'No license key saved.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		$data = self::request(
			'POST',
			'/api/license/check',
			array(
				'key'  => $key,
				'site' => self::site(),
			)
		);
		if ( ! is_wp_error( $data ) ) {
			set_transient( 'iwstki_license', $data, 12 * HOUR_IN_SECONDS );
		}
		return $data;
	}

	/**
	 * Activates a key on this site.
	 *
	 * @param string $key License key.
	 * @return array|WP_Error
	 */
	public static function license_activate( $key ) {
		$data = self::request(
			'POST',
			'/api/license/activate',
			array(
				'key'  => $key,
				'site' => self::site(),
			)
		);
		delete_transient( 'iwstki_builds' );
		if ( ! is_wp_error( $data ) ) {
			set_transient( 'iwstki_license', $data, 12 * HOUR_IN_SECONDS );
		}
		return $data;
	}

	/**
	 * Frees this site's place on the saved key.
	 *
	 * @return array|WP_Error
	 */
	public static function license_deactivate() {
		$data = self::request(
			'POST',
			'/api/license/deactivate',
			array(
				'key'  => self::key(),
				'site' => self::site(),
			)
		);
		delete_transient( 'iwstki_license' );
		delete_transient( 'iwstki_builds' );
		return $data;
	}

	/**
	 * Cached license details, or null.
	 *
	 * @return array|null
	 */
	public static function license() {
		if ( '' === self::key() || ! self::connected() ) {
			return null;
		}
		$lic = get_transient( 'iwstki_license' );
		if ( false === $lic ) {
			$lic = self::license_check();
		}
		return is_array( $lic ) ? $lic : null;
	}

	/**
	 * Whether the saved key covers a paid kit.
	 *
	 * @param string $slug Kit slug.
	 * @return bool
	 */
	public static function owns( $slug ) {
		$lic = self::license();
		return $lic && ! empty( $lic['valid'] ) && ! empty( $lic['kits'] ) && in_array( $slug, (array) $lic['kits'], true );
	}

	/**
	 * Downloads a kit or build import package.
	 *
	 * The license key is only sent when the kit is not known to be free.
	 *
	 * @param string $slug Kit slug or build code.
	 * @return array|WP_Error
	 */
	public static function package( $slug ) {
		if ( ! self::valid_slug( $slug ) ) {
			return new WP_Error( 'iwstki_slug', __( 'That kit or build code is not valid.', 'islandwebstack-template-kit-importer-for-breakdance' ) );
		}
		$body = array( 'site' => self::site() );
		$kit  = self::kit( $slug );
		if ( '' !== self::key() && ! ( $kit && ! empty( $kit['free'] ) ) ) {
			$body['key'] = self::key();
		}
		if ( self::is_build( $slug ) ) {
			return self::request( 'POST', '/api/builds/' . rawurlencode( substr( $slug, 6 ) ) . '/package', $body, 60, self::MAX_PACKAGE_BYTES );
		}
		return self::request( 'POST', '/api/kits/' . rawurlencode( $slug ) . '/package', $body, 60, self::MAX_PACKAGE_BYTES );
	}

	/**
	 * A custom build made on the library has a code like build-ab12cd34ef.
	 *
	 * @param string $slug Slug to test.
	 * @return bool
	 */
	public static function is_build( $slug ) {
		return (bool) preg_match( '/^build-[a-z0-9]{10}$/', (string) $slug );
	}

	/**
	 * Custom builds saved on the library account that holds the saved key.
	 *
	 * @param bool $force Skip the cache.
	 * @return array|WP_Error
	 */
	public static function builds( $force = false ) {
		if ( '' === self::key() || ! self::connected() ) {
			return array(
				'builds'  => array(),
				'account' => false,
			);
		}
		$data = $force ? false : get_transient( 'iwstki_builds' );
		if ( ! is_array( $data ) ) {
			$data = self::request( 'POST', '/api/license/builds', array( 'key' => self::key() ) );
			if ( ! is_wp_error( $data ) ) {
				set_transient( 'iwstki_builds', $data, 5 * MINUTE_IN_SECONDS );
			}
		}
		return $data;
	}
}
