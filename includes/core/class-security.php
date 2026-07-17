<?php
/**
 * Security helpers.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
			? array( '::/128', '::1/128', '100::/64', '2001:db8::/32', '2001:10::/28', '2001:20::/28', '3fff::/20', 'fc00::/7', 'fe80::/10', 'ff00::/8' )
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
			if ( ! is_array( $parts ) || 'https' !== strtolower( isset( $parts['scheme'] ) ? $parts['scheme'] : '' ) || ! in_array( $host, $allowed_hosts, true ) ) {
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
				if ( 0 === strpos( $location, '/' ) ) {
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
	 * Enforce a per-IP request rate limit using WordPress transients.
	 *
	 * Sends a JSON 429 error and exits immediately if the caller has exceeded
	 * `$max` requests within the `$window`-second sliding window.
	 *
	 * @param string $action  Short identifier for the action being rate-limited (e.g. 'dns').
	 * @param int    $max     Maximum allowed requests per window. Default 30.
	 * @param int    $window  Window length in seconds. Default 60.
	 * @return void
	 */
	public function check_rate_limit( $action, $max = 30, $window = 60 ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Used only as HMAC input; sanitizing would create identifier collisions and the raw value is neither stored nor returned.
		$ip         = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? wp_unslash( $_SERVER['REMOTE_ADDR'] ) : 'unknown';
		$identifier = hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
		$key        = 'oomt_rate_' . sanitize_key( $action ) . '_' . $identifier;

		$count = (int) get_transient( $key );

		if ( $count >= $max ) {
			wp_send_json_error(
				array( 'message' => __( 'Too many requests. Please wait a moment and try again.', 'oriole-one-master-tools' ) ),
				429
			);
		}

		set_transient( $key, $count + 1, $window );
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
