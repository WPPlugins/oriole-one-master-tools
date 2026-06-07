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

		$ip = trim( $this->security->sanitize_text( $ip ) );

		if ( '' === $ip ) {
			return new WP_Error( 'oomt_ip_lookup_empty', __( 'Please enter an IP address.', 'oriole-one-master-tools' ) );
		}

		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return new WP_Error( 'oomt_ip_lookup_invalid', __( 'Please enter a valid IPv4 or IPv6 address.', 'oriole-one-master-tools' ) );
		}

		$cache_key = 'oomt_ip_lookup_' . md5( $ip );
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) ) {
			return $cached;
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

		set_transient( $cache_key, $response, $this->get_cache_ttl() );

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
			if ( false === $payload['success'] ) {
				return null;
			}

			return array(
				'ip'        => isset( $payload['ip'] ) ? (string) $payload['ip'] : $fallback_ip,
				'country'   => isset( $payload['country'] ) ? (string) $payload['country'] : __( 'Unavailable', 'oriole-one-master-tools' ),
				'region'    => isset( $payload['region'] ) ? (string) $payload['region'] : __( 'Unavailable', 'oriole-one-master-tools' ),
				'city'      => isset( $payload['city'] ) ? (string) $payload['city'] : __( 'Unavailable', 'oriole-one-master-tools' ),
				'isp'       => isset( $payload['connection']['isp'] ) ? (string) $payload['connection']['isp'] : __( 'Unavailable', 'oriole-one-master-tools' ),
				'asn'       => isset( $payload['connection']['asn'] ) ? (string) $payload['connection']['asn'] : __( 'Unavailable', 'oriole-one-master-tools' ),
				'timezone'  => isset( $payload['timezone']['id'] ) ? (string) $payload['timezone']['id'] : __( 'Unavailable', 'oriole-one-master-tools' ),
				'latitude'  => isset( $payload['latitude'] ) ? (string) $payload['latitude'] : '',
				'longitude' => isset( $payload['longitude'] ) ? (string) $payload['longitude'] : '',
			);
		}

		if ( isset( $payload['error'] ) && $payload['error'] ) {
			return null;
		}

		if ( isset( $payload['ip'] ) || isset( $payload['country_name'] ) ) {
			$country = isset( $payload['country_name'] ) ? (string) $payload['country_name'] : ( isset( $payload['country'] ) ? (string) $payload['country'] : __( 'Unavailable', 'oriole-one-master-tools' ) );
			$isp     = isset( $payload['org'] ) ? (string) $payload['org'] : __( 'Unavailable', 'oriole-one-master-tools' );
			$asn     = isset( $payload['asn'] ) ? (string) $payload['asn'] : __( 'Unavailable', 'oriole-one-master-tools' );

			return array(
				'ip'        => isset( $payload['ip'] ) ? (string) $payload['ip'] : $fallback_ip,
				'country'   => $country,
				'region'    => isset( $payload['region'] ) ? (string) $payload['region'] : __( 'Unavailable', 'oriole-one-master-tools' ),
				'city'      => isset( $payload['city'] ) ? (string) $payload['city'] : __( 'Unavailable', 'oriole-one-master-tools' ),
				'isp'       => $isp,
				'asn'       => $asn,
				'timezone'  => isset( $payload['timezone'] ) ? (string) $payload['timezone'] : __( 'Unavailable', 'oriole-one-master-tools' ),
				'latitude'  => isset( $payload['latitude'] ) ? (string) $payload['latitude'] : '',
				'longitude' => isset( $payload['longitude'] ) ? (string) $payload['longitude'] : '',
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
