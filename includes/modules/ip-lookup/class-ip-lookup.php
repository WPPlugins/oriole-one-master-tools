<?php
/**
 * IP lookup module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * IP lookup module class.
 */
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
		$theme_class = class_exists( 'OOMT_Options' ) && OOMT_Options::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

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
		$map_html    = '';
		if ( '' !== $details['latitude'] || '' !== $details['longitude'] ) {
			$coordinates = trim( $details['latitude'] . ', ' . $details['longitude'], ', ' );
		}

		if (
			is_numeric( $details['latitude'] )
			&& is_numeric( $details['longitude'] )
		) {
			$lat = (float) $details['latitude'];
			$lon = (float) $details['longitude'];
			if ( is_finite( $lat ) && is_finite( $lon ) && $lat >= -90.0 && $lat <= 90.0 && $lon >= -180.0 && $lon <= 180.0 ) {
				$lat_str  = number_format( $lat, 5, '.', '' );
				$lon_str  = number_format( $lon, 5, '.', '' );
				$map_url  = 'https://www.openstreetmap.org/?mlat=' . rawurlencode( $lat_str ) . '&mlon=' . rawurlencode( $lon_str ) . '#map=11/' . rawurlencode( $lat_str ) . '/' . rawurlencode( $lon_str );
				$map_html = '<div class="oomt-ip-map-link"><a href="' . esc_url( $map_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View approximate location on OpenStreetMap', 'oriole-one-master-tools' ) . '</a></div>';
			}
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
			'html'   => '' !== $map_html ? wp_kses_post( $map_html ) : '',
		);

		return $response;
	}

	/**
	 * Query geo/ISP provider chain via the shared security helper.
	 *
	 * @param string $ip Public IP address.
	 * @return array|WP_Error
	 */
	private function lookup_ip_details( $ip ) {
		$result = $this->security->fetch_ip_metadata( $ip, true );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'oomt_ip_lookup_provider_failed', __( 'Unable to fetch IP lookup details right now. Please try again shortly.', 'oriole-one-master-tools' ) );
		}

		return $result;
	}
}
