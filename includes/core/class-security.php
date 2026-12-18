<?php
/**
 * Security helpers.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Security and validation class.
 */
class OOMT_Security {

	/**
	 * Verify the AJAX nonce.
	 *
	 * @return void
	 */
	public function verify_ajax_request() {
		$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';

		if ( 'POST' !== $request_method ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request method.', 'oriole-one-master-tools' ) ), 405 );
		}

		check_ajax_referer( 'oomt_nonce', 'nonce' );
	}

	/**
	 * Sanitize a single-line text field.
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	public function sanitize_text( $value ) {
		return sanitize_text_field( (string) $value );
	}

	/**
	 * Sanitize a multi-line textarea field.
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	public function sanitize_textarea( $value ) {
		return sanitize_textarea_field( (string) $value );
	}

	/**
	 * Determine whether an address is globally routable for provider lookup.
	 *
	 * @param mixed $ip Candidate address.
	 * @return bool
	 */
	public function is_public_ip( $ip ) {
		if ( ! is_string( $ip ) || '' === $ip || false === filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}

		$packed = inet_pton( $ip );
		if ( false === $packed ) {
			return false;
		}

		if ( 16 === strlen( $packed ) && str_repeat( "\x00", 10 ) . "\xff\xff" === substr( $packed, 0, 12 ) ) {
			$ip = inet_ntop( substr( $packed, 12, 4 ) );
		}

		$blocked = false !== strpos( $ip, ':' )
			? array(
				'::/128',
				'::1/128',
				'::ffff:0:0:0/96',
				'64:ff9b::/96',
				'64:ff9b:1::/48',
				'100::/64',
				'2001::/32',
				'2001:2::/48',
				'2001:db8::/32',
				'2001:10::/28',
				'2001:20::/28',
				'2002::/16',
				'3fff::/20',
				'fc00::/7',
				'fe80::/10',
				'fec0::/10',
				'ff00::/8',
			)
			: array( '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12', '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '192.168.0.0/16', '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4' );

		foreach ( $blocked as $cidr ) {
			if ( $this->ip_matches_cidr( $ip, $cidr ) ) {
				return false;
			}
		}

		return (bool) filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}

	/**
	 * Compare an IP address with an exact address or CIDR range.
	 *
	 * @param string $ip    Candidate address.
	 * @param string $range Exact address or CIDR.
	 * @return bool
	 */
	public function ip_matches_cidr( $ip, $range ) {
		if ( ! is_string( $ip ) || ! is_string( $range ) || false === filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}

		$parts   = explode( '/', trim( $range ), 2 );
		$network = $parts[0];
		if ( false === filter_var( $network, FILTER_VALIDATE_IP ) ) {
			return false;
		}

		$ip_bytes      = inet_pton( $ip );
		$network_bytes = inet_pton( $network );
		if ( false === $ip_bytes || false === $network_bytes || strlen( $ip_bytes ) !== strlen( $network_bytes ) ) {
			return false;
		}

		$max_bits = 8 * strlen( $ip_bytes );
		$prefix   = isset( $parts[1] ) && preg_match( '/^\d+$/', $parts[1] ) ? (int) $parts[1] : $max_bits;
		if ( $prefix < 0 || $prefix > $max_bits ) {
			return false;
		}

		$whole_bytes = intdiv( $prefix, 8 );
		$remaining   = $prefix % 8;
		if ( $whole_bytes && substr( $ip_bytes, 0, $whole_bytes ) !== substr( $network_bytes, 0, $whole_bytes ) ) {
			return false;
		}

		if ( 0 === $remaining ) {
			return true;
		}

		$mask = ( 0xff << ( 8 - $remaining ) ) & 0xff;
		return ( ord( $ip_bytes[ $whole_bytes ] ) & $mask ) === ( ord( $network_bytes[ $whole_bytes ] ) & $mask );
	}

	/**
	 * Request and decode bounded JSON from an allowlisted HTTPS provider.
	 *
	 * Redirects are followed manually so every destination is revalidated.
	 *
	 * @param string $url           Provider URL.
	 * @param array  $allowed_hosts Exact allowed host names.
	 * @param int    $timeout       Request timeout.
	 * @return array|WP_Error
	 */
	public function request_provider_json( $url, $allowed_hosts, $timeout ) {
		for ( $redirects = 0; $redirects <= 2; $redirects++ ) {
			$parts = wp_parse_url( $url );
			$host  = is_array( $parts ) && isset( $parts['host'] ) ? strtolower( $parts['host'] ) : '';
			if (
				! is_array( $parts )
				|| 'https' !== strtolower( isset( $parts['scheme'] ) ? $parts['scheme'] : '' )
				|| ! in_array( $host, $allowed_hosts, true )
				|| isset( $parts['port'] )
				|| isset( $parts['user'] )
				|| isset( $parts['pass'] )
			) {
				return new WP_Error( 'oomt_provider_unsafe', __( 'The remote lookup service returned an invalid response.', 'oriole-one-master-tools' ) );
			}

			$response = wp_safe_remote_get(
				$url,
				array(
					'timeout'             => $timeout,
					'redirection'         => 0,
					'limit_response_size' => 262144,
					'headers'             => array(
						'Accept'     => 'application/json',
						'User-Agent' => 'Oriole-One-Master-Tools/' . OOMT_VERSION,
					),
				)
			);

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( $code >= 300 && $code < 400 ) {
				$location = wp_remote_retrieve_header( $response, 'location' );
				if ( ! is_string( $location ) || '' === $location || 2 === $redirects ) {
					return new WP_Error( 'oomt_provider_redirect', __( 'The remote lookup service returned an invalid response.', 'oriole-one-master-tools' ) );
				}
				if ( 0 === strpos( $location, '/' ) && 0 !== strpos( $location, '//' ) ) {
					$location = 'https://' . $host . $location;
				}
				$url = $location;
				continue;
			}

			$body = wp_remote_retrieve_body( $response );
			if ( 200 !== $code || ! is_string( $body ) || '' === $body || strlen( $body ) > 262144 ) {
				return new WP_Error( 'oomt_provider_response', __( 'The remote lookup service returned an invalid response.', 'oriole-one-master-tools' ) );
			}

			$decoded = json_decode( $body, true );
			if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) || array_values( $decoded ) === $decoded ) {
				return new WP_Error( 'oomt_provider_json', __( 'The remote lookup service returned an invalid response.', 'oriole-one-master-tools' ) );
			}

			return $decoded;
		}

		return new WP_Error( 'oomt_provider_failed', __( 'The remote lookup service returned an invalid response.', 'oriole-one-master-tools' ) );
	}

	/**
	 * Sanitize a boolean-like field.
	 *
	 * @param mixed $value Raw input.
	 * @return bool
	 */
	public function sanitize_bool( $value ) {
		return ! empty( $value ) && '0' !== (string) $value && 'false' !== strtolower( (string) $value );
	}

	/**
	 * Validate the requested tool.
	 *
	 * @param string $tool Tool key.
	 * @return string|WP_Error
	 */
	public function validate_requested_tool( $tool ) {
		// hash and dns use dedicated handlers; only the legacy oomt_action router needs this list.
		$allowed = array( 'morse', 'cleaner' );

		if ( ! in_array( $tool, $allowed, true ) ) {
			return new WP_Error( 'oomt_invalid_tool', __( 'Invalid tool request.', 'oriole-one-master-tools' ) );
		}

		return $tool;
	}

	/**
	 * Validate IPv4 and CIDR input.
	 *
	 * @param string $ip   IPv4 address.
	 * @param mixed  $cidr CIDR value.
	 * @return array|WP_Error
	 */
	public function validate_ip_and_cidr( $ip, $cidr ) {
		$ip       = $this->sanitize_text( $ip );
		$raw_cidr = $this->sanitize_text( $cidr );

		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			return new WP_Error( 'oomt_invalid_ip', __( 'Please enter a valid IPv4 address.', 'oriole-one-master-tools' ) );
		}

		if ( '' === $raw_cidr || ! preg_match( '/^(?:[0-9]|[12][0-9]|3[0-2])$/', $raw_cidr ) ) {
			return new WP_Error( 'oomt_invalid_cidr', __( 'CIDR must be between 0 and 32.', 'oriole-one-master-tools' ) );
		}

		$cidr = (int) $raw_cidr;

		return array(
			'ip'   => $ip,
			'cidr' => $cidr,
		);
	}

	/**
	 * Check whether an IP address matches any configured trusted-proxy range.
	 *
	 * @param string $ip      Candidate IP address.
	 * @param array  $trusted Trusted exact IP addresses or CIDR ranges.
	 * @return bool
	 */
	public function is_trusted_proxy( $ip, $trusted ) {
		foreach ( $trusted as $range ) {
			if ( is_string( $range ) && $this->ip_matches_cidr( $ip, trim( $range ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Resolve the client IP address using direct peer or trusted-proxy forwarding.
	 *
	 * Forwarding headers are ignored unless REMOTE_ADDR matches an entry returned
	 * by the `oomt_trusted_proxy_addresses` filter.
	 *
	 * @param bool $require_public Whether only globally routable public IPs are accepted.
	 * @return string Validated IP address, or empty string on failure.
	 */
	public function resolve_client_ip( $require_public = false ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The complete value is unslashed, then exact IP-validated before use.
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? trim( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( false === filter_var( $remote, FILTER_VALIDATE_IP ) ) {
			return '';
		}

		/**
		 * Filter exact addresses or CIDRs that are trusted to supply X-Forwarded-For.
		 *
		 * @param array $trusted_proxy_addresses Trusted proxy addresses/ranges. Default empty.
		 */
		$trusted = apply_filters( 'oomt_trusted_proxy_addresses', array() );
		$trusted = is_array( $trusted ) ? $trusted : array();
		if ( ! $this->is_trusted_proxy( $remote, $trusted ) ) {
			if ( $require_public && ! $this->is_public_ip( $remote ) ) {
				return '';
			}

			return $remote;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The complete header is length/control-character checked and every token must exactly validate as an IP.
		$header = isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) && is_string( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ? wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) : '';
		if ( '' === $header || strlen( $header ) > 4096 || preg_match( '/[\x00-\x1F\x7F]/', $header ) ) {
			return '';
		}

		$chain   = array_map( 'trim', explode( ',', $header ) );
		$chain[] = $remote;
		for ( $index = count( $chain ) - 1; $index >= 0; $index-- ) {
			$candidate = $chain[ $index ];
			if ( false === filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				return '';
			}
			if ( $this->is_trusted_proxy( $candidate, $trusted ) ) {
				continue;
			}

			if ( $require_public && ! $this->is_public_ip( $candidate ) ) {
				return '';
			}

			return $candidate;
		}

		return '';
	}

	/**
	 * Normalize one remote provider scalar value without retaining oversized data.
	 *
	 * @param mixed  $value    Provider value.
	 * @param string $fallback Missing-value fallback.
	 * @return string|null
	 */
	public function bounded_provider_value( $value, $fallback ) {
		if ( null === $value ) {
			return $fallback;
		}

		if ( ! is_scalar( $value ) ) {
			return null;
		}

		$value = (string) $value;
		if ( strlen( $value ) > 4096 ) {
			return null;
		}

		if ( '' === trim( $value ) ) {
			return $fallback;
		}

		return $value;
	}

	/**
	 * Query the allowlisted geo/ISP provider chain for a validated public IP.
	 *
	 * @param string $ip                       Globally routable IPv4 or IPv6 address.
	 * @param bool   $unavailable_for_location Whether missing region/city fall back to "Unavailable" instead of empty string.
	 * @return array|WP_Error
	 */
	public function fetch_ip_metadata( $ip, $unavailable_for_location = true ) {
		$timeout   = $this->get_ip_http_timeout();
		$providers = array(
			'https://ipwho.is/' . rawurlencode( $ip ),
			'https://ipapi.co/' . rawurlencode( $ip ) . '/json/',
		);

		foreach ( $providers as $url ) {
			$decoded = $this->request_provider_json( $url, array( 'ipwho.is', 'ipapi.co' ), $timeout );

			if ( is_wp_error( $decoded ) ) {
				continue;
			}

			$normalized = $this->normalize_ip_provider_response( $decoded, $ip, $unavailable_for_location );

			if ( is_array( $normalized ) ) {
				return $normalized;
			}
		}

		return new WP_Error( 'oomt_ip_provider_failed', __( 'Unable to fetch IP details right now. Please try again shortly.', 'oriole-one-master-tools' ) );
	}

	/**
	 * Normalize known IP provider JSON payloads into a consistent bounded shape.
	 *
	 * @param array  $payload                  Decoded provider payload.
	 * @param string $fallback_ip              Requested IP fallback.
	 * @param bool   $unavailable_for_location Whether missing region/city fall back to "Unavailable".
	 * @return array|null
	 */
	private function normalize_ip_provider_response( $payload, $fallback_ip, $unavailable_for_location ) {
		$unavailable       = __( 'Unavailable', 'oriole-one-master-tools' );
		$location_fallback = $unavailable_for_location ? $unavailable : '';

		if ( array_key_exists( 'success', $payload ) ) {
			if ( ! is_bool( $payload['success'] ) || false === $payload['success'] ) {
				return null;
			}

			if ( ( isset( $payload['connection'] ) && ! is_array( $payload['connection'] ) ) || ( isset( $payload['timezone'] ) && ! is_array( $payload['timezone'] ) ) ) {
				return null;
			}

			$connection = isset( $payload['connection'] ) ? $payload['connection'] : array();
			$timezone   = isset( $payload['timezone'] ) ? $payload['timezone'] : array();
			$values     = array(
				'ip'        => $this->bounded_provider_value( isset( $payload['ip'] ) ? $payload['ip'] : null, $fallback_ip ),
				'country'   => $this->bounded_provider_value( isset( $payload['country'] ) ? $payload['country'] : null, $unavailable ),
				'region'    => $this->bounded_provider_value( isset( $payload['region'] ) ? $payload['region'] : null, $location_fallback ),
				'city'      => $this->bounded_provider_value( isset( $payload['city'] ) ? $payload['city'] : null, $location_fallback ),
				'isp'       => $this->bounded_provider_value( isset( $connection['isp'] ) ? $connection['isp'] : null, $unavailable ),
				'asn'       => $this->bounded_provider_value( isset( $connection['asn'] ) ? $connection['asn'] : null, $unavailable ),
				'timezone'  => $this->bounded_provider_value( isset( $timezone['id'] ) ? $timezone['id'] : null, $unavailable ),
				'latitude'  => $this->bounded_provider_value( isset( $payload['latitude'] ) ? $payload['latitude'] : null, '' ),
				'longitude' => $this->bounded_provider_value( isset( $payload['longitude'] ) ? $payload['longitude'] : null, '' ),
			);

			return in_array( null, $values, true ) ? null : $values;
		}

		if ( isset( $payload['error'] ) && $payload['error'] ) {
			return null;
		}

		if ( isset( $payload['ip'] ) || isset( $payload['country_name'] ) ) {
			$isp_source = isset( $payload['org'] ) && '' !== trim( (string) $payload['org'] )
				? $payload['org']
				: ( ! $unavailable_for_location && isset( $payload['asn'] ) ? $payload['asn'] : null );
			$values     = array(
				'ip'        => $this->bounded_provider_value( isset( $payload['ip'] ) ? $payload['ip'] : null, $fallback_ip ),
				'country'   => $this->bounded_provider_value( isset( $payload['country_name'] ) ? $payload['country_name'] : ( isset( $payload['country'] ) ? $payload['country'] : null ), $unavailable ),
				'region'    => $this->bounded_provider_value( isset( $payload['region'] ) ? $payload['region'] : null, $location_fallback ),
				'city'      => $this->bounded_provider_value( isset( $payload['city'] ) ? $payload['city'] : null, $location_fallback ),
				'isp'       => $this->bounded_provider_value( $isp_source, $unavailable ),
				'asn'       => $this->bounded_provider_value( isset( $payload['asn'] ) ? $payload['asn'] : null, $unavailable ),
				'timezone'  => $this->bounded_provider_value( isset( $payload['timezone'] ) ? $payload['timezone'] : null, $unavailable ),
				'latitude'  => $this->bounded_provider_value( isset( $payload['latitude'] ) ? $payload['latitude'] : null, '' ),
				'longitude' => $this->bounded_provider_value( isset( $payload['longitude'] ) ? $payload['longitude'] : null, '' ),
			);

			return in_array( null, $values, true ) ? null : $values;
		}

		return null;
	}

	/**
	 * Get the clamped remote HTTP timeout for IP lookup providers.
	 *
	 * @return int
	 */
	public function get_ip_http_timeout() {
		$timeout = class_exists( 'OOMT_Options' ) ? (int) OOMT_Options::get_setting( 'ip_tools_http_timeout', 8 ) : 8;
		return max( 3, min( 10, $timeout ) );
	}

	/**
	 * Send strict no-store cache headers for sensitive AJAX responses.
	 *
	 * @return void
	 */
	public function send_no_store_headers() {
		if ( ! headers_sent() ) {
			header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
			header( 'Pragma: no-cache' );
		}
	}

	/**
	 * Enforce a per-IP request rate limit using WordPress transients.
	 *
	 * Sends a JSON 429 error and exits immediately if the caller has exceeded
	 * `$max` requests within the `$window`-second fixed window.
	 *
	 * @param string $action  Short identifier for the action being rate-limited (e.g. 'dns').
	 * @param int    $max     Maximum allowed requests per window. Default 30.
	 * @param int    $window  Window length in seconds. Default 60.
	 * @return void
	 */
	public function check_rate_limit( $action, $max = 30, $window = 60 ) {
		$ip = $this->resolve_client_ip( false );
		if ( '' === $ip ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Used only as HMAC input; sanitizing would create identifier collisions and the raw value is neither stored nor returned.
			$ip = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? wp_unslash( $_SERVER['REMOTE_ADDR'] ) : 'unknown';
		}

		$identifier = hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
		$key        = 'oomt_rate_' . sanitize_key( $action ) . '_' . $identifier;
		$stored     = get_transient( $key );
		$count      = is_numeric( $stored ) ? (int) $stored : 0;

		if ( $count >= $max ) {
			wp_send_json_error(
				array( 'message' => __( 'Too many requests. Please wait a moment and try again.', 'oriole-one-master-tools' ) ),
				429
			);
		}

		$ttl = (int) $window;
		if ( $count > 0 ) {
			if ( wp_using_ext_object_cache() ) {
				$expires = (int) get_transient( $key . '_exp' );
				if ( $expires > time() ) {
					$ttl = max( 1, $expires - time() );
				}
			} else {
				$timeout = (int) get_option( '_transient_timeout_' . $key, 0 );
				if ( $timeout > time() ) {
					$ttl = max( 1, $timeout - time() );
				}
			}
		} elseif ( wp_using_ext_object_cache() ) {
			set_transient( $key . '_exp', time() + $ttl, $ttl );
		}

		set_transient( $key, $count + 1, $ttl );
	}

	/**
	 * Check privileged capability where needed.
	 *
	 * @return bool
	 */
	public function user_can_manage() {
		return current_user_can( 'manage_options' );
	}
}
