<?php
/**
 * DNS lookup module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * DNS lookup module class.
 */
class OOMT_DNS_Module extends OOMT_Module_Base {

	/**
	 * Module settings key prefix.
	 *
	 * @return string
	 */
	protected function get_module_key(): string {
		return 'dns';
	}

	/**
	 * Shortcode tag registered for this module.
	 *
	 * @return string
	 */
	protected function get_shortcode_tag(): string {
		return 'oomt_dns';
	}

	/**
	 * Message shown when the module is disabled.
	 *
	 * @return string
	 */
	protected function get_disabled_message(): string {
		return __( 'The DNS tool is currently disabled.', 'oriole-one-master-tools' );
	}

	/**
	 * Render the module panel.
	 *
	 * @param bool $embedded Whether shown in combined UI.
	 * @return string
	 */
	public function render_panel( $embedded = false ) {
		if ( ! $this->is_enabled() ) {
			return '<p>' . esc_html( $this->get_disabled_message() ) . '</p>';
		}

		$this->assets->enqueue_assets();
		$instance_id         = wp_unique_id( 'oomt-dns-' );
		$embedded            = (bool) $embedded;
		$default_record_type = class_exists( 'OOMT_Options' ) ? OOMT_Options::get_setting( 'dns_default_type', 'A' ) : 'A';
		$theme_class         = class_exists( 'OOMT_Options' ) && OOMT_Options::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

		ob_start();
		include OOMT_PATH . 'includes/modules/dns/view.php';
		return ob_get_clean();
	}

	/**
	 * Perform a safe DNS lookup.
	 *
	 * @param string $domain      Domain name.
	 * @param string $record_type DNS record type.
	 * @return array|WP_Error
	 */
	public function lookup( $domain, $record_type ) {
		if ( ! $this->is_enabled() ) {
			return new WP_Error( 'oomt_dns_disabled', __( 'The DNS tool is currently disabled.', 'oriole-one-master-tools' ) );
		}

		$allowed = array(
			'A'     => defined( 'DNS_A' ) ? DNS_A : 1,
			'AAAA'  => defined( 'DNS_AAAA' ) ? DNS_AAAA : 134217728,
			'MX'    => defined( 'DNS_MX' ) ? DNS_MX : 16384,
			'TXT'   => defined( 'DNS_TXT' ) ? DNS_TXT : 32768,
			'CNAME' => defined( 'DNS_CNAME' ) ? DNS_CNAME : 16,
			'NS'    => defined( 'DNS_NS' ) ? DNS_NS : 2,
			'SOA'   => defined( 'DNS_SOA' ) ? DNS_SOA : 6,
			'CAA'   => defined( 'DNS_CAA' ) ? DNS_CAA : 8192,
		);

		if ( ! is_scalar( $record_type ) ) {
			return new WP_Error( 'oomt_invalid_record_type', __( 'Please choose a valid DNS record type.', 'oriole-one-master-tools' ) );
		}

		$record_type = strtoupper( trim( (string) $record_type ) );

		if ( ! is_string( $domain ) ) {
			return new WP_Error( 'oomt_invalid_domain', __( 'Please enter a valid domain name.', 'oriole-one-master-tools' ) );
		}

		$domain = trim( $domain );

		if ( '' === $domain ) {
			return new WP_Error( 'oomt_empty_domain', __( 'Please enter a domain name.', 'oriole-one-master-tools' ) );
		}

		if ( strlen( $domain ) > 254 || preg_match( '/[\x00-\x20\x7F]/', $domain ) || preg_match( '~[/:?@#\[\]]~', $domain ) ) {
			return new WP_Error( 'oomt_invalid_domain', __( 'Please enter a valid domain name.', 'oriole-one-master-tools' ) );
		}

		$domain = rtrim( $domain, '.' );
		if ( preg_match( '/[^\x00-\x7F]/', $domain ) ) {
			if ( ! function_exists( 'idn_to_ascii' ) ) {
				return new WP_Error( 'oomt_idn_unsupported', __( 'Internationalized domain names are not supported on this server.', 'oriole-one-master-tools' ) );
			}

			$variant = defined( 'INTL_IDNA_VARIANT_UTS46' ) ? INTL_IDNA_VARIANT_UTS46 : 1;
			$flags   = defined( 'IDNA_DEFAULT' ) ? IDNA_DEFAULT : 0;
			$ascii   = idn_to_ascii( $domain, $flags, $variant );
			if ( false === $ascii ) {
				return new WP_Error( 'oomt_invalid_domain', __( 'Please enter a valid domain name.', 'oriole-one-master-tools' ) );
			}
			$domain = strtolower( $ascii );
		} else {
			$domain = strtolower( $domain );
		}

		if ( strlen( $domain ) > 253 || false !== strpos( $domain, '..' ) ) {
			return new WP_Error( 'oomt_invalid_domain', __( 'Please enter a valid domain name.', 'oriole-one-master-tools' ) );
		}

		foreach ( explode( '.', $domain ) as $label ) {
			if ( '' === $label || strlen( $label ) > 63 || ! preg_match( '/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $label ) ) {
				return new WP_Error( 'oomt_invalid_domain', __( 'Please enter a valid domain name.', 'oriole-one-master-tools' ) );
			}
		}

		if ( false === filter_var( $domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) ) {
			return new WP_Error( 'oomt_invalid_domain', __( 'Please enter a valid domain name.', 'oriole-one-master-tools' ) );
		}

		// Block single-label hostnames (e.g. 'localhost', 'intranet') — no dot means no public TLD.
		if ( false === strpos( $domain, '.' ) ) {
			return new WP_Error( 'oomt_invalid_domain', __( 'Please enter a full domain name (e.g. example.com).', 'oriole-one-master-tools' ) );
		}

		$blocked_suffixes = array(
			'.local',
			'.localhost',
			'.invalid',
			'.test',
			'.onion',
			'.internal',
			'.arpa',
			'.lan',
			'.home',
			'.corp',
		);

		foreach ( $blocked_suffixes as $suffix ) {
			if ( substr( $domain, -strlen( $suffix ) ) === $suffix ) {
				return new WP_Error( 'oomt_invalid_domain', __( 'Please enter a public DNS domain name.', 'oriole-one-master-tools' ) );
			}
		}

		// Block IP addresses submitted as domain names to prevent DNS-layer SSRF.
		if ( filter_var( $domain, FILTER_VALIDATE_IP ) ) {
			return new WP_Error( 'oomt_invalid_domain', __( 'IP addresses are not accepted. Please enter a domain name.', 'oriole-one-master-tools' ) );
		}

		if ( ! isset( $allowed[ $record_type ] ) ) {
			return new WP_Error( 'oomt_invalid_record_type', __( 'Please choose a valid DNS record type.', 'oriole-one-master-tools' ) );
		}

		if ( ! function_exists( 'dns_get_record' ) ) {
			return new WP_Error( 'oomt_dns_unavailable', __( 'DNS lookups are not available on this server.', 'oriole-one-master-tools' ) );
		}

		$records = @dns_get_record( $domain, $allowed[ $record_type ] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		if ( empty( $records ) || ! is_array( $records ) ) {
			return array(
				'result' => __( 'No records were found for this domain and type.', 'oriole-one-master-tools' ),
				// Keep the DNS response focused on the lookup result only.
				'html'   => '<p>' . esc_html__( 'No matching DNS records were returned.', 'oriole-one-master-tools' ) . '</p>',
			);
		}

		$lines = array();
		$html  = '<div class="oomt-dns-results"><ul>';

		foreach ( $records as $record ) {
			$line     = $this->format_record_line( $record_type, $record );
			$ttl_text = isset( $record['ttl'] ) && is_numeric( $record['ttl'] )
				/* translators: %d: DNS record TTL in seconds. */
				? sprintf( __( 'TTL %ds', 'oriole-one-master-tools' ), (int) $record['ttl'] )
				: '';

			$lines[] = '' !== $ttl_text ? $line . ' (' . $ttl_text . ')' : $line;
			$html   .= '<li><span class="oomt-dns-value">' . esc_html( $line ) . '</span>';
			if ( '' !== $ttl_text ) {
				$html .= ' <span class="oomt-dns-ttl">' . esc_html( $ttl_text ) . '</span>';
			}
			$html .= '</li>';
		}

		$html .= '</ul></div>';

		return array(
			'result' => implode( "\n", $lines ),
			'html'   => wp_kses_post( $html ),
		);
	}

	/**
	 * Format one DNS record line.
	 *
	 * @param string $record_type Record type.
	 * @param array  $record      Raw record.
	 * @return string
	 */
	private function format_record_line( $record_type, $record ) {
		switch ( $record_type ) {
			case 'A':
			case 'AAAA':
				return isset( $record['ip'] ) ? (string) $record['ip'] : ( isset( $record['ipv6'] ) ? (string) $record['ipv6'] : __( 'Unknown address', 'oriole-one-master-tools' ) );
			case 'MX':
				$target = isset( $record['target'] ) ? (string) $record['target'] : '';
				$pri    = isset( $record['pri'] ) ? (string) $record['pri'] : '';
				if ( '' !== $pri ) {
					/* translators: %1$s: mail exchange host, %2$s: MX priority number. */
					return trim( sprintf( __( '%1$s (priority %2$s)', 'oriole-one-master-tools' ), $target, $pri ) );
				}
				return trim( $target );
			case 'TXT':
				return isset( $record['txt'] ) ? (string) $record['txt'] : __( 'TXT record found', 'oriole-one-master-tools' );
			case 'CNAME':
				return isset( $record['target'] ) ? (string) $record['target'] : __( 'Alias record found', 'oriole-one-master-tools' );
			case 'NS':
				return isset( $record['target'] ) ? (string) $record['target'] : __( 'Nameserver record found', 'oriole-one-master-tools' );
			case 'SOA':
				$mname  = isset( $record['mname'] ) ? (string) $record['mname'] : '';
				$rname  = isset( $record['rname'] ) ? (string) $record['rname'] : '';
				$serial = isset( $record['serial'] ) ? (string) $record['serial'] : '';
				$parts  = array_filter(
					array(
						$mname,
						$rname,
						/* translators: %s: SOA serial number. */
						'' !== $serial ? sprintf( __( 'serial %s', 'oriole-one-master-tools' ), $serial ) : '',
					)
				);
				return ! empty( $parts ) ? implode( ' | ', $parts ) : __( 'SOA record found', 'oriole-one-master-tools' );
			case 'CAA':
				$flags = isset( $record['flags'] ) ? (string) $record['flags'] : '0';
				$tag   = isset( $record['tag'] ) ? (string) $record['tag'] : '';
				$value = isset( $record['value'] ) ? (string) $record['value'] : '';
				$line  = trim( $flags . ' ' . $tag . ' ' . $value );
				return '' !== $line ? $line : __( 'CAA record found', 'oriole-one-master-tools' );
			default:
				return __( 'Record found', 'oriole-one-master-tools' );
		}
	}
}
