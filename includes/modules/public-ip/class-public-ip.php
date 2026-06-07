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

		$cache_key = 'oomt_public_ip_' . md5( $lookup_ip );
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) ) {
			return $cached;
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

		set_transient( $cache_key, $response, $this->get_cache_ttl() );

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
	 * Collect candidate IP addresses from common proxy headers.
	 *
	 * @return array
	 */
	private function get_request_ip_candidates() {
		$raw_values = array();
		$headers    = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );

		foreach ( $headers as $key ) {
			if ( empty( $_SERVER[ $key ] ) ) {
				continue;
			}

			$raw_values[] = sanitize_text_field( wp_unslash( (string) $_SERVER[ $key ] ) );
		}

		$candidates = array();

		foreach ( $raw_values as $value ) {
			$parts = explode( ',', $value );

			foreach ( $parts as $part ) {
				$ip = trim( $part );
				if ( '' !== $ip && filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					$candidates[] = $ip;
				}
			}
		}

		return array_values( array_unique( $candidates ) );
	}

	/**
	 * Pick one IP for provider lookup, preferring public ranges.
	 *
	 * @param array $candidates Candidate IP addresses.
	 * @return string
	 */
	private function select_lookup_ip( $candidates ) {
		foreach ( $candidates as $ip ) {
			if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return $ip;
			}
		}

		return isset( $candidates[0] ) ? (string) $candidates[0] : '';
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
			$response = wp_remote_get(
				$url,
				array(
					'timeout'    => $timeout,
					'redirection' => 2,
					'headers'    => array(
						'Accept'     => 'application/json',
						'User-Agent' => 'Oriole-One-Master-Tools/' . OOMT_VERSION,
					),
				)
			);

			if ( is_wp_error( $response ) ) {
				continue;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = wp_remote_retrieve_body( $response );

			if ( 200 !== $code || '' === $body ) {
				continue;
			}

			$decoded = json_decode( $body, true );

			if ( ! is_array( $decoded ) ) {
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
			if ( false === $payload['success'] ) {
				return null;
			}

			return array(
				'ip'      => isset( $payload['ip'] ) ? (string) $payload['ip'] : $fallback_ip,
				'country' => isset( $payload['country'] ) ? (string) $payload['country'] : __( 'Unavailable', 'oriole-one-master-tools' ),
				'region'  => isset( $payload['region'] ) ? (string) $payload['region'] : '',
				'city'    => isset( $payload['city'] ) ? (string) $payload['city'] : '',
				'isp'     => isset( $payload['connection']['isp'] ) ? (string) $payload['connection']['isp'] : __( 'Unavailable', 'oriole-one-master-tools' ),
			);
		}

		if ( isset( $payload['error'] ) && $payload['error'] ) {
			return null;
		}

		if ( isset( $payload['ip'] ) || isset( $payload['country_name'] ) ) {
			$country = isset( $payload['country_name'] ) ? (string) $payload['country_name'] : ( isset( $payload['country'] ) ? (string) $payload['country'] : __( 'Unavailable', 'oriole-one-master-tools' ) );
			$isp     = isset( $payload['org'] ) ? (string) $payload['org'] : ( isset( $payload['asn'] ) ? (string) $payload['asn'] : __( 'Unavailable', 'oriole-one-master-tools' ) );

			return array(
				'ip'      => isset( $payload['ip'] ) ? (string) $payload['ip'] : $fallback_ip,
				'country' => $country,
				'region'  => isset( $payload['region'] ) ? (string) $payload['region'] : '',
				'city'    => isset( $payload['city'] ) ? (string) $payload['city'] : '',
				'isp'     => $isp,
			);
		}

		return null;
	}

	/**
	 * Get transient cache TTL.
	 *
	 * @return int
	 */
	private function get_cache_ttl() {
		$ttl = class_exists( 'OOMT_Admin_Settings' ) ? (int) OOMT_Admin_Settings::get_setting( 'ip_tools_cache_ttl', 600 ) : 600;
		return max( 60, min( 3600, $ttl ) );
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
