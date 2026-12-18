<?php
/**
 * Public IP detection module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public IP module class.
 */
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
				'public_ipv4' => '' !== $ipv4 ? $ipv4 : __( 'Unavailable', 'oriole-one-master-tools' ),
				'public_ipv6' => '' !== $ipv6 ? $ipv6 : __( 'Unavailable', 'oriole-one-master-tools' ),
				'isp'         => $details['isp'],
				'country'     => $details['country'],
				'region_city' => $region_city,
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
		$resolved = $this->security->resolve_client_ip( true );
		return '' !== $resolved ? array( $resolved ) : array();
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
		$timeout   = $this->security->get_ip_http_timeout();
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
				'ip'      => $this->security->bounded_provider_value( isset( $payload['ip'] ) ? $payload['ip'] : null, $fallback_ip ),
				'country' => $this->security->bounded_provider_value( isset( $payload['country'] ) ? $payload['country'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'region'  => $this->security->bounded_provider_value( isset( $payload['region'] ) ? $payload['region'] : null, '' ),
				'city'    => $this->security->bounded_provider_value( isset( $payload['city'] ) ? $payload['city'] : null, '' ),
				'isp'     => $this->security->bounded_provider_value( isset( $connection['isp'] ) ? $connection['isp'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
			);

			return in_array( null, $values, true ) ? null : $values;
		}

		if ( isset( $payload['error'] ) && $payload['error'] ) {
			return null;
		}

		if ( isset( $payload['ip'] ) || isset( $payload['country_name'] ) ) {
			$values = array(
				'ip'      => $this->security->bounded_provider_value( isset( $payload['ip'] ) ? $payload['ip'] : null, $fallback_ip ),
				'country' => $this->security->bounded_provider_value( isset( $payload['country_name'] ) ? $payload['country_name'] : ( isset( $payload['country'] ) ? $payload['country'] : null ), __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'region'  => $this->security->bounded_provider_value( isset( $payload['region'] ) ? $payload['region'] : null, '' ),
				'city'    => $this->security->bounded_provider_value( isset( $payload['city'] ) ? $payload['city'] : null, '' ),
				'isp'     => $this->security->bounded_provider_value( isset( $payload['org'] ) ? $payload['org'] : ( isset( $payload['asn'] ) ? $payload['asn'] : null ), __( 'Unavailable', 'oriole-one-master-tools' ) ),
			);

			return in_array( null, $values, true ) ? null : $values;
		}

		return null;
	}
}
