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
		return sanitize_text_field( wp_unslash( (string) $value ) );
	}

	/**
	 * Sanitize a multi-line textarea field.
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	public function sanitize_textarea( $value ) {
		return sanitize_textarea_field( wp_unslash( (string) $value ) );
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
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key = 'oomt_rate_' . sanitize_key( $action ) . '_' . md5( $ip );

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
