<?php
/**
 * Public IP detection module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Public_IP_Module extends OOMT_Module_Base {

	/**
	 * Module settings key prefix.
	 *
	 * @return string
	 */
	protected function get_module_key(): string {
		return 'public_ip';
	}

	/**
	 * Shortcode tag registered for this module.
	 *
	 * @return string
	 */
	protected function get_shortcode_tag(): string {
		return 'oomt_public_ip';
	}

	/**
	 * Message shown when the module is disabled.
	 *
	 * @return string
	 */
	protected function get_disabled_message(): string {
		return __( 'The public IP tool is currently disabled.', 'oriole-one-master-tools' );
	}

	/**
	 * Register module shortcodes.
	 *
	 * @return void
	 */
	public function register_shortcodes() {
		add_shortcode( 'oomt_public_ip', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Determine whether the module is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return ! class_exists( 'OOMT_Admin_Settings' ) || (bool) OOMT_Admin_Settings::get_setting( 'public_ip_enabled', 1 );
	}

	/**
	 * Render shortcode output.
	 *
	 * @return string
	 */
	public function render_shortcode() {
		if ( ! $this->is_enabled() ) {
			return '<p>' . esc_html( $this->get_disabled_message() ) . '</p>';
		}

		return $this->render_panel( false );
	}

	/**
	 * Render module panel.
	 *
	 * @param bool $embedded Whether shown in combined UI.
	 * @return string
	 */
	public function render_panel( $embedded = false ) {
		if ( ! $this->is_enabled() ) {
			return '<p>' . esc_html( $this->get_disabled_message() ) . '</p>';
		}

		$this->assets->enqueue_assets();
		$instance_id = wp_unique_id( 'oomt-public-ip-' );
		$embedded    = (bool) $embedded;
		$theme_class = class_exists( 'OOMT_Admin_Settings' ) && OOMT_Admin_Settings::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

		ob_start();
		include OOMT_PATH . 'includes/modules/public-ip/view.php';
		return ob_get_clean();
	}

	/**
	 * Lookup request IP metadata with fallback providers.
	 *
	 * @return array|WP_Error
	 */
	public function lookup_current_ip() {
		if ( ! $this->is_enabled() ) {
			return new WP_Error( 'oomt_public_ip_disabled', __( 'The public IP tool is currently disabled.', 'oriole-one-master-tools' ) );
		}

		$candidates = $this->get_request_ip_candidates();

		if ( empty( $candidates ) ) {
			return new WP_Error( 'oomt_public_ip_missing', __( 'Unable to detect a valid public IP from this request.', 'oriole-one-master-tools' ) );
		}

		$lookup_ip = $this->select_lookup_ip( $candidates );

		if ( '' === $lookup_ip ) {
			return new WP_Error( 'oomt_public_ip_invalid', __( 'A valid IP address could not be determined.', 'oriole-one-master-tools' ) );
		}

		$details = $this->lookup_ip_details( $lookup_ip );

		if ( is_wp_error( $details ) ) {
			$details = $this->build_fallback_details( $lookup_ip );
		}

		$ipv4 = $this->find_ip_by_version( $candidates, FILTER_FLAG_IPV4 );
		$ipv6 = $this->find_ip_by_version( $candidates, FILTER_FLAG_IPV6 );

		if ( '' === $ipv4 && filter_var( $lookup_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$ipv4 = $lookup_ip;
		}

		if ( '' === $ipv6 && filter_var( $lookup_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$ipv6 = $lookup_ip;
		}

		$region_city = trim( implode( ', ', array_filter( array( $details['region'], $details['city'] ) ) ) );

		if ( '' === $region_city ) {
			$region_city = __( 'Unavailable', 'oriole-one-master-tools' );
		}

		$response = array(
			'result' => implode(
				"\n",
				array(
					/* translators: %s is the detected public IPv4 address or Unavailable. */
					sprintf( __( 'Public IPv4: %s', 'oriole-one-master-tools' ), '' !== $ipv4 ? $ipv4 : __( 'Unavailable', 'oriole-one-master-tools' ) ),
					/* translators: %s is the detected public IPv6 address or Unavailable. */
					sprintf( __( 'Public IPv6: %s', 'oriole-one-master-tools' ), '' !== $ipv6 ? $ipv6 : __( 'Unavailable', 'oriole-one-master-tools' ) ),
					/* translators: %s is the internet service provider name. */
					sprintf( __( 'ISP: %s', 'oriole-one-master-tools' ), $details['isp'] ),
					/* translators: %s is the detected country name. */
					sprintf( __( 'Country: %s', 'oriole-one-master-tools' ), $details['country'] ),
					/* translators: %s is the detected region and city. */
					sprintf( __( 'Region / City: %s', 'oriole-one-master-tools' ), $region_city ),
				)
			),
			'data'   => array(
				'public_ipv4'  => '' !== $ipv4 ? $ipv4 : __( 'Unavailable', 'oriole-one-master-tools' ),
				'public_ipv6'  => '' !== $ipv6 ? $ipv6 : __( 'Unavailable', 'oriole-one-master-tools' ),
				'isp'          => $details['isp'],
				'country'      => $details['country'],
				'region_city'  => $region_city,
			),
		);

		return $response;
	}

	/**
	 * Build a safe fallback payload when geo providers are unreachable.
	 *
	 * @param string $ip Best-effort detected public IP.
	 * @return array
	 */
	private function build_fallback_details( $ip ) {
		return array(
			'ip'      => $ip,
			'country' => __( 'Unavailable', 'oriole-one-master-tools' ),
			'region'  => '',
			'city'    => '',
			'isp'     => __( 'Unavailable', 'oriole-one-master-tools' ),
		);
	}

	/**
	 * Collect the direct address or a trusted-proxy forwarding chain.
	 *
	 * @return array
	 */
	private function get_request_ip_candidates() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The complete value is unslashed, then exact IP-validated before use.
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? trim( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( false === filter_var( $remote, FILTER_VALIDATE_IP ) ) {
			return array();
		}

		/**
		 * Filter exact addresses or CIDRs that are trusted to supply X-Forwarded-For.
		 *
		 * @param array $trusted_proxy_addresses Trusted proxy addresses/ranges. Default empty.
		 */
		$trusted = apply_filters( 'oomt_trusted_proxy_addresses', array() );
		$trusted = is_array( $trusted ) ? $trusted : array();
		if ( ! $this->is_trusted_proxy( $remote, $trusted ) ) {
			return $this->security->is_public_ip( $remote ) ? array( $remote ) : array();
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The complete header is length/control-character checked and every token must exactly validate as an IP.
		$header = isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) && is_string( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ? wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) : '';
		if ( '' === $header || strlen( $header ) > 4096 || preg_match( '/[\x00-\x1F\x7F]/', $header ) ) {
			return array();
		}

		$chain = array_map( 'trim', explode( ',', $header ) );
		$chain[] = $remote;
		for ( $index = count( $chain ) - 1; $index >= 0; $index-- ) {
			$candidate = $chain[ $index ];
			if ( false === filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				return array();
			}
			if ( $this->is_trusted_proxy( $candidate, $trusted ) ) {
				continue;
			}

			return $this->security->is_public_ip( $candidate ) ? array( $candidate ) : array();
		}

		return array();
	}

	/**
	 * Check one address against the configured trusted-proxy ranges.
	 *
	 * @param string $ip      Address.
	 * @param array  $trusted Exact addresses or CIDRs.
	 * @return bool
	 */
	private function is_trusted_proxy( $ip, $trusted ) {
		foreach ( $trusted as $range ) {
			if ( is_string( $range ) && $this->security->ip_matches_cidr( $ip, trim( $range ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Pick one IP for provider lookup, preferring public ranges.
	 *
	 * @param array $candidates Candidate IP addresses.
	 * @return string
	 */
	private function select_lookup_ip( $candidates ) {
		foreach ( $candidates as $ip ) {
			if ( $this->security->is_public_ip( $ip ) ) {
				return $ip;
			}
		}

		return '';
	}

	/**
	 * Find first IP by version.
	 *
	 * @param array $candidates Candidate IP addresses.
	 * @param int   $version_flag IPv4 or IPv6 validation flag.
	 * @return string
	 */
	private function find_ip_by_version( $candidates, $version_flag ) {
		foreach ( $candidates as $ip ) {
			if ( filter_var( $ip, FILTER_VALIDATE_IP, $version_flag ) ) {
				return (string) $ip;
			}
		}

		return '';
	}

	/**
	 * Query geo/ISP provider chain.
	 *
	 * @param string $ip Public IP address.
	 * @return array|WP_Error
	 */
	private function lookup_ip_details( $ip ) {
		$timeout   = $this->get_http_timeout();
		$providers = array(
			'https://ipwho.is/' . rawurlencode( $ip ),
			'https://ipapi.co/' . rawurlencode( $ip ) . '/json/',
		);

		foreach ( $providers as $url ) {
			$decoded = $this->security->request_provider_json( $url, array( 'ipwho.is', 'ipapi.co' ), $timeout );

			if ( is_wp_error( $decoded ) ) {
				continue;
			}

			$normalized = $this->normalize_provider_response( $decoded, $ip );

			if ( is_array( $normalized ) ) {
				return $normalized;
			}
		}

		return new WP_Error( 'oomt_public_ip_provider_failed', __( 'Unable to fetch IP details right now. Please try again shortly.', 'oriole-one-master-tools' ) );
	}

	/**
	 * Normalize known provider payloads.
	 *
	 * @param array  $payload Provider payload.
	 * @param string $fallback_ip Fallback IP.
	 * @return array|null
	 */
	private function normalize_provider_response( $payload, $fallback_ip ) {
		if ( array_key_exists( 'success', $payload ) ) {
			if ( ! is_bool( $payload['success'] ) || false === $payload['success'] ) {
				return null;
			}

			if ( isset( $payload['connection'] ) && ! is_array( $payload['connection'] ) ) {
				return null;
			}

			$connection = isset( $payload['connection'] ) ? $payload['connection'] : array();
			$values     = array(
				'ip'      => $this->bounded_provider_value( isset( $payload['ip'] ) ? $payload['ip'] : null, $fallback_ip ),
				'country' => $this->bounded_provider_value( isset( $payload['country'] ) ? $payload['country'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'region'  => $this->bounded_provider_value( isset( $payload['region'] ) ? $payload['region'] : null, '' ),
				'city'    => $this->bounded_provider_value( isset( $payload['city'] ) ? $payload['city'] : null, '' ),
				'isp'     => $this->bounded_provider_value( isset( $connection['isp'] ) ? $connection['isp'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
			);

			return in_array( null, $values, true ) ? null : $values;
		}

		if ( isset( $payload['error'] ) && $payload['error'] ) {
			return null;
		}

		if ( isset( $payload['ip'] ) || isset( $payload['country_name'] ) ) {
			$values = array(
				'ip'      => $this->bounded_provider_value( isset( $payload['ip'] ) ? $payload['ip'] : null, $fallback_ip ),
				'country' => $this->bounded_provider_value( isset( $payload['country_name'] ) ? $payload['country_name'] : ( isset( $payload['country'] ) ? $payload['country'] : null ), __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'region'  => $this->bounded_provider_value( isset( $payload['region'] ) ? $payload['region'] : null, '' ),
				'city'    => $this->bounded_provider_value( isset( $payload['city'] ) ? $payload['city'] : null, '' ),
				'isp'     => $this->bounded_provider_value( isset( $payload['org'] ) ? $payload['org'] : ( isset( $payload['asn'] ) ? $payload['asn'] : null ), __( 'Unavailable', 'oriole-one-master-tools' ) ),
			);

			return in_array( null, $values, true ) ? null : $values;
		}

		return null;
	}

	/**
	 * Normalize one provider field without retaining oversized data.
	 *
	 * @param mixed  $value   Provider value.
	 * @param string $fallback Missing-value fallback.
	 * @return string|null
	 */
	private function bounded_provider_value( $value, $fallback ) {
		if ( null === $value ) {
			return $fallback;
		}

		if ( ! is_scalar( $value ) ) {
			return null;
		}

		$value = (string) $value;
		return strlen( $value ) <= 4096 ? $value : null;
	}

	/**
	 * Get remote request timeout.
	 *
	 * @return int
	 */
	private function get_http_timeout() {
		$timeout = class_exists( 'OOMT_Admin_Settings' ) ? (int) OOMT_Admin_Settings::get_setting( 'ip_tools_http_timeout', 8 ) : 8;
		return max( 3, min( 10, $timeout ) );
	}
}
