<?php
/**
 * IP lookup module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_IP_Lookup_Module extends OOMT_Module_Base {

	/**
	 * Module settings key prefix.
	 *
	 * @return string
	 */
	protected function get_module_key(): string {
		return 'ip_lookup';
	}

	/**
	 * Shortcode tag registered for this module.
	 *
	 * @return string
	 */
	protected function get_shortcode_tag(): string {
		return 'oomt_ip_lookup';
	}

	/**
	 * Message shown when the module is disabled.
	 *
	 * @return string
	 */
	protected function get_disabled_message(): string {
		return __( 'The IP lookup tool is currently disabled.', 'oriole-one-master-tools' );
	}

	/**
	 * Register module shortcodes.
	 *
	 * @return void
	 */
	public function register_shortcodes() {
		add_shortcode( 'oomt_ip_lookup', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Determine whether the module is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return ! class_exists( 'OOMT_Admin_Settings' ) || (bool) OOMT_Admin_Settings::get_setting( 'ip_lookup_enabled', 1 );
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
		$instance_id = wp_unique_id( 'oomt-ip-lookup-' );
		$embedded    = (bool) $embedded;
		$theme_class = class_exists( 'OOMT_Admin_Settings' ) && OOMT_Admin_Settings::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

		ob_start();
		include OOMT_PATH . 'includes/modules/ip-lookup/view.php';
		return ob_get_clean();
	}

	/**
	 * Lookup geo and ISP metadata for a supplied IP.
	 *
	 * @param string $ip Raw IPv4/IPv6 input.
	 * @return array|WP_Error
	 */
	public function lookup_ip( $ip ) {
		if ( ! $this->is_enabled() ) {
			return new WP_Error( 'oomt_ip_lookup_disabled', __( 'The IP lookup tool is currently disabled.', 'oriole-one-master-tools' ) );
		}

		if ( ! is_string( $ip ) ) {
			return new WP_Error( 'oomt_ip_lookup_invalid', __( 'Please enter a valid IPv4 or IPv6 address.', 'oriole-one-master-tools' ) );
		}

		$ip = trim( $this->security->sanitize_text( $ip ) );

		if ( '' === $ip ) {
			return new WP_Error( 'oomt_ip_lookup_empty', __( 'Please enter an IP address.', 'oriole-one-master-tools' ) );
		}

		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return new WP_Error( 'oomt_ip_lookup_invalid', __( 'Please enter a valid IPv4 or IPv6 address.', 'oriole-one-master-tools' ) );
		}

		if ( ! $this->security->is_public_ip( $ip ) ) {
			return new WP_Error( 'oomt_ip_lookup_non_public', __( 'Please enter a globally routable public IP address.', 'oriole-one-master-tools' ) );
		}

		$details = $this->lookup_ip_details( $ip );

		if ( is_wp_error( $details ) ) {
			return $details;
		}

		$coordinates = '';
		if ( '' !== $details['latitude'] || '' !== $details['longitude'] ) {
			$coordinates = trim( $details['latitude'] . ', ' . $details['longitude'], ', ' );
		}

		if ( '' === $coordinates ) {
			$coordinates = __( 'Unavailable', 'oriole-one-master-tools' );
		}

		$response = array(
			'result' => implode(
				"\n",
				array(
					/* translators: %s is the requested IP address. */
					sprintf( __( 'IP: %s', 'oriole-one-master-tools' ), $details['ip'] ),
					/* translators: %s is the detected country name. */
					sprintf( __( 'Country: %s', 'oriole-one-master-tools' ), $details['country'] ),
					/* translators: %s is the detected region/state name. */
					sprintf( __( 'Region: %s', 'oriole-one-master-tools' ), $details['region'] ),
					/* translators: %s is the detected city name. */
					sprintf( __( 'City: %s', 'oriole-one-master-tools' ), $details['city'] ),
					/* translators: %s is the internet service provider name. */
					sprintf( __( 'ISP: %s', 'oriole-one-master-tools' ), $details['isp'] ),
					/* translators: %s is the autonomous system number. */
					sprintf( __( 'ASN: %s', 'oriole-one-master-tools' ), $details['asn'] ),
					/* translators: %s is the timezone identifier. */
					sprintf( __( 'Timezone: %s', 'oriole-one-master-tools' ), $details['timezone'] ),
					/* translators: %s is latitude and longitude coordinates. */
					sprintf( __( 'Coordinates: %s', 'oriole-one-master-tools' ), $coordinates ),
				)
			),
			'data'   => array(
				'country'     => $details['country'],
				'region'      => $details['region'],
				'city'        => $details['city'],
				'isp'         => $details['isp'],
				'asn'         => $details['asn'],
				'timezone'    => $details['timezone'],
				'coordinates' => $coordinates,
			),
		);

		return $response;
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

		return new WP_Error( 'oomt_ip_lookup_provider_failed', __( 'Unable to fetch IP lookup details right now. Please try again shortly.', 'oriole-one-master-tools' ) );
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

			if ( ( isset( $payload['connection'] ) && ! is_array( $payload['connection'] ) ) || ( isset( $payload['timezone'] ) && ! is_array( $payload['timezone'] ) ) ) {
				return null;
			}

			$connection = isset( $payload['connection'] ) ? $payload['connection'] : array();
			$timezone   = isset( $payload['timezone'] ) ? $payload['timezone'] : array();
			$values     = array(
				'ip'        => $this->bounded_provider_value( isset( $payload['ip'] ) ? $payload['ip'] : null, $fallback_ip ),
				'country'   => $this->bounded_provider_value( isset( $payload['country'] ) ? $payload['country'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'region'    => $this->bounded_provider_value( isset( $payload['region'] ) ? $payload['region'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'city'      => $this->bounded_provider_value( isset( $payload['city'] ) ? $payload['city'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'isp'       => $this->bounded_provider_value( isset( $connection['isp'] ) ? $connection['isp'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'asn'       => $this->bounded_provider_value( isset( $connection['asn'] ) ? $connection['asn'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'timezone'  => $this->bounded_provider_value( isset( $timezone['id'] ) ? $timezone['id'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'latitude'  => $this->bounded_provider_value( isset( $payload['latitude'] ) ? $payload['latitude'] : null, '' ),
				'longitude' => $this->bounded_provider_value( isset( $payload['longitude'] ) ? $payload['longitude'] : null, '' ),
			);

			return in_array( null, $values, true ) ? null : $values;
		}

		if ( isset( $payload['error'] ) && $payload['error'] ) {
			return null;
		}

		if ( isset( $payload['ip'] ) || isset( $payload['country_name'] ) ) {
			$values = array(
				'ip'        => $this->bounded_provider_value( isset( $payload['ip'] ) ? $payload['ip'] : null, $fallback_ip ),
				'country'   => $this->bounded_provider_value( isset( $payload['country_name'] ) ? $payload['country_name'] : ( isset( $payload['country'] ) ? $payload['country'] : null ), __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'region'    => $this->bounded_provider_value( isset( $payload['region'] ) ? $payload['region'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'city'      => $this->bounded_provider_value( isset( $payload['city'] ) ? $payload['city'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'isp'       => $this->bounded_provider_value( isset( $payload['org'] ) ? $payload['org'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'asn'       => $this->bounded_provider_value( isset( $payload['asn'] ) ? $payload['asn'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'timezone'  => $this->bounded_provider_value( isset( $payload['timezone'] ) ? $payload['timezone'] : null, __( 'Unavailable', 'oriole-one-master-tools' ) ),
				'latitude'  => $this->bounded_provider_value( isset( $payload['latitude'] ) ? $payload['latitude'] : null, '' ),
				'longitude' => $this->bounded_provider_value( isset( $payload['longitude'] ) ? $payload['longitude'] : null, '' ),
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
