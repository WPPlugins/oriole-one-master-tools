<?php
/**
 * Subnet module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Subnet_Module extends OOMT_Module_Base {

	/**
	 * Constructor.
	 *
	 * @param OOMT_Assets   $assets   Assets instance.
	 * @param OOMT_Security $security Security instance.
	 */
	public function __construct( $assets, $security ) {
		$this->assets   = $assets;
		$this->security = $security;
	}

	/**
	 * Module settings key prefix.
	 *
	 * @return string
	 */
	protected function get_module_key(): string {
		return 'subnet';
	}

	/**
	 * Shortcode tag registered for this module.
	 *
	 * @return string
	 */
	protected function get_shortcode_tag(): string {
		return 'oomt_subnet';
	}

	/**
	 * Message shown when the module is disabled.
	 *
	 * @return string
	 */
	protected function get_disabled_message(): string {
		return __( 'The subnet calculator is currently disabled.', 'oriole-one-master-tools' );
	}

	/**
	 * Determine whether the module is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return ! class_exists( 'OOMT_Admin_Settings' ) || (bool) OOMT_Admin_Settings::get_setting( 'subnet_enabled', 1 );
	}

	/**
	 * Register module shortcodes.
	 *
	 * @return void
	 */
	public function register_shortcodes() {
		add_shortcode( 'oomt_subnet', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Render the standalone shortcode.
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
		$instance_id         = wp_unique_id( 'oomt-subnet-' );
		$embedded            = (bool) $embedded;
		$default_explanation = class_exists( 'OOMT_Admin_Settings' ) ? (bool) OOMT_Admin_Settings::get_setting( 'subnet_show_binary', 1 ) : true;
		$show_advanced       = class_exists( 'OOMT_Admin_Settings' ) ? (bool) OOMT_Admin_Settings::get_setting( 'subnet_show_advanced', 0 ) : false;
		$theme_class         = class_exists( 'OOMT_Admin_Settings' ) && OOMT_Admin_Settings::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

		ob_start();
		include OOMT_PATH . 'includes/modules/subnet/view.php';
		return ob_get_clean();
	}

	/**
	 * Calculate subnet details.
	 *
	 * @param string $ip       IPv4 address.
	 * @param int    $cidr     CIDR value.
	 * @param bool   $explain  Whether to include explanation.
	 * @param bool   $advanced Whether to include advanced details.
	 * @return array|WP_Error
	 */
	public function calculate( $ip, $cidr, $explain = false, $advanced = false ) {
		if ( ! $this->is_enabled() ) {
			return new WP_Error( 'oomt_subnet_disabled', __( 'The subnet calculator is currently disabled.', 'oriole-one-master-tools' ) );
		}

		$validated = $this->security->validate_ip_and_cidr( $ip, $cidr );

		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$ip_long = ip2long( $validated['ip'] );

		if ( false === $ip_long ) {
			return new WP_Error( 'oomt_ip_parse_error', __( 'Unable to parse the IP address.', 'oriole-one-master-tools' ) );
		}

		$cidr      = (int) $validated['cidr'];
		$mask      = 0 === $cidr ? 0 : ( ( -1 << ( 32 - $cidr ) ) & 0xFFFFFFFF );
		$network   = $ip_long & $mask;
		$broadcast = $network | ( ~ $mask & 0xFFFFFFFF );

		$network_ip   = long2ip( $network );
		$broadcast_ip = long2ip( $broadcast );
		$mask_ip      = long2ip( $mask );
		$total_ips    = (int) pow( 2, 32 - $cidr );
		$usable_hosts = $this->calculate_usable_hosts( $cidr, $total_ips );
		$range        = $this->calculate_range( $network, $broadcast, $cidr );

		$summary_lines = array(
			/* translators: %s: Calculated network address. */
			sprintf( __( 'Network Address: %s', 'oriole-one-master-tools' ), $network_ip ),
			/* translators: %s: Calculated broadcast address. */
			sprintf( __( 'Broadcast Address: %s', 'oriole-one-master-tools' ), $broadcast_ip ),
			/* translators: %s: Calculated subnet mask. */
			sprintf( __( 'Subnet Mask: %s', 'oriole-one-master-tools' ), $mask_ip ),
			/* translators: %s: First usable IPv4 address in the range. */
			sprintf( __( 'First Usable IP: %s', 'oriole-one-master-tools' ), $range['start'] ),
			/* translators: %s: Last usable IPv4 address in the range. */
			sprintf( __( 'Last Usable IP: %s', 'oriole-one-master-tools' ), $range['end'] ),
			/* translators: %d: Total usable host count. */
			sprintf( __( 'Total Hosts: %d', 'oriole-one-master-tools' ), $usable_hosts ),
		);
		$summary       = implode( "\n", $summary_lines );

		$html  = '<div class="oomt-subnet-summary">';
		$html .= '<p>' . esc_html__( 'Subnet calculation completed successfully. Copy any field below for quick reuse.', 'oriole-one-master-tools' ) . '</p>';
		$html .= '</div>';

		if ( $advanced ) {
			$html .= $this->render_advanced_details( $cidr, $mask, $total_ips );
		}

		if ( $explain ) {
			$html .= $this->render_binary_explanation( $validated['ip'], $cidr, $mask_ip, $network_ip, $broadcast_ip );
		}

		return array(
			'result' => $summary,
			'data'   => array(
				'network_address' => $network_ip,
				'broadcast'       => $broadcast_ip,
				'subnet_mask'     => $mask_ip,
				'first_usable'    => $range['start'],
				'last_usable'     => $range['end'],
				'total_hosts'     => (string) $usable_hosts,
			),
			'html'   => wp_kses_post( $html ),
		);
	}

	/**
	 * Calculate usable host counts.
	 *
	 * @param int $cidr     CIDR value.
	 * @param int $total_ip Total addresses.
	 * @return int
	 */
	private function calculate_usable_hosts( $cidr, $total_ip ) {
		if ( 32 === (int) $cidr ) {
			return 1;
		}

		if ( 31 === (int) $cidr ) {
			return 2;
		}

		return max( $total_ip - 2, 0 );
	}

	/**
	 * Calculate usable IP range.
	 *
	 * @param int $network   Network value.
	 * @param int $broadcast Broadcast value.
	 * @param int $cidr      CIDR value.
	 * @return array
	 */
	private function calculate_range( $network, $broadcast, $cidr ) {
		if ( 32 === (int) $cidr ) {
			$single = long2ip( $network );
			return array(
				'start' => $single,
				'end'   => $single,
			);
		}

		if ( 31 === (int) $cidr ) {
			return array(
				'start' => long2ip( $network ),
				'end'   => long2ip( $broadcast ),
			);
		}

		return array(
			'start' => long2ip( $network + 1 ),
			'end'   => long2ip( $broadcast - 1 ),
		);
	}

	/**
	 * Render additional subnet details.
	 *
	 * @param int $cidr      CIDR bits.
	 * @param int $mask      Integer mask.
	 * @param int $total_ips Total IP count.
	 * @return string
	 */
	private function render_advanced_details( $cidr, $mask, $total_ips ) {
		$host_bits     = 32 - (int) $cidr;
		$wildcard_mask = long2ip( ~ $mask & 0xFFFFFFFF );

		$html  = '<div class="oomt-explanation">';
		$html .= '<h4>' . esc_html__( 'Advanced details', 'oriole-one-master-tools' ) . '</h4>';
		$html .= '<ul>';
		$html .= '<li><strong>' . esc_html__( 'Network bits:', 'oriole-one-master-tools' ) . '</strong> ' . esc_html( (string) $cidr ) . '</li>';
		$html .= '<li><strong>' . esc_html__( 'Host bits:', 'oriole-one-master-tools' ) . '</strong> ' . esc_html( (string) $host_bits ) . '</li>';
		$html .= '<li><strong>' . esc_html__( 'Total addresses:', 'oriole-one-master-tools' ) . '</strong> ' . esc_html( (string) $total_ips ) . '</li>';
		$html .= '<li><strong>' . esc_html__( 'Wildcard mask:', 'oriole-one-master-tools' ) . '</strong> ' . esc_html( $wildcard_mask ) . '</li>';
		$html .= '</ul>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Render a binary explanation block.
	 *
	 * @param string $ip           Input IP.
	 * @param int    $cidr         CIDR mask.
	 * @param string $mask_ip      Dotted subnet mask.
	 * @param string $network_ip   Network IP.
	 * @param string $broadcast_ip Broadcast IP.
	 * @return string
	 */
	private function render_binary_explanation( $ip, $cidr, $mask_ip, $network_ip, $broadcast_ip ) {
		$host_bits = 32 - (int) $cidr;

		$html  = '<div class="oomt-explanation">';
		$html .= '<h4>' . esc_html__( 'Bit-level explanation', 'oriole-one-master-tools' ) . '</h4>';
		/* translators: %1$d: CIDR network bits, %2$d: remaining host bits. */
		$cidr_explanation = sprintf( __( 'CIDR /%1$d means the first %1$d bits define the network and the remaining %2$d bits are available for hosts.', 'oriole-one-master-tools' ), $cidr, $host_bits );
		$html .= '<p>' . esc_html( $cidr_explanation ) . '</p>';
		$html .= '<div class="oomt-binary-grid">';
		$html .= '<div><strong>' . esc_html__( 'IP', 'oriole-one-master-tools' ) . '</strong><span>' . esc_html( $this->ip_to_binary( $ip ) ) . '</span></div>';
		$html .= '<div><strong>' . esc_html__( 'Mask', 'oriole-one-master-tools' ) . '</strong><span>' . esc_html( $this->ip_to_binary( $mask_ip ) ) . '</span></div>';
		$html .= '<div><strong>' . esc_html__( 'Network', 'oriole-one-master-tools' ) . '</strong><span>' . esc_html( $this->ip_to_binary( $network_ip ) ) . '</span></div>';
		$html .= '<div><strong>' . esc_html__( 'Broadcast', 'oriole-one-master-tools' ) . '</strong><span>' . esc_html( $this->ip_to_binary( $broadcast_ip ) ) . '</span></div>';
		$html .= '</div>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Convert an IPv4 address into padded binary octets.
	 *
	 * @param string $ip IPv4 address.
	 * @return string
	 */
	private function ip_to_binary( $ip ) {
		$octets = explode( '.', $ip );
		$binary = array();

		foreach ( $octets as $octet ) {
			$binary[] = str_pad( decbin( (int) $octet ), 8, '0', STR_PAD_LEFT );
		}

		return implode( '.', $binary );
	}

	/**
	 * Divide a network into N equal subnets.
	 *
	 * Accepts a CIDR notation string (e.g. "192.168.1.0/24") or a raw IP + CIDR
	 * pair and calculates the resulting sub-networks.
	 *
	 * @param string $network_cidr CIDR notation, e.g. "192.168.1.0/24".
	 * @param int    $num_subnets  Number of equal subnets required (2–256).
	 * @return array|WP_Error
	 */
	public function divide( $network_cidr, $num_subnets ) {
		if ( ! $this->is_enabled() ) {
			return new WP_Error( 'oomt_subnet_disabled', __( 'The subnet calculator is currently disabled.', 'oriole-one-master-tools' ) );
		}

		$network_cidr = sanitize_text_field( $network_cidr );

		if ( ! preg_match( '/^\d{1,3}(?:\.\d{1,3}){3}\/(?:[0-9]|[12][0-9]|3[0-2])$/', $network_cidr ) ) {
			return new WP_Error( 'oomt_invalid_cidr_notation', __( 'Please enter the network in CIDR notation, e.g. 192.168.1.0/24.', 'oriole-one-master-tools' ) );
		}

		$parts = explode( '/', trim( $network_cidr ) );
		$validated = $this->security->validate_ip_and_cidr( $parts[0], $parts[1] );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$num_subnets = (int) $num_subnets;
		if ( $num_subnets < 2 || $num_subnets > 256 ) {
			return new WP_Error( 'oomt_invalid_subnet_count', __( 'Number of subnets must be between 2 and 256.', 'oriole-one-master-tools' ) );
		}

		if ( 0 !== ( $num_subnets & ( $num_subnets - 1 ) ) ) {
			return new WP_Error( 'oomt_invalid_subnet_power', __( 'Please enter a subnet count that is a power of two: 2, 4, 8, 16, 32, 64, 128, or 256.', 'oriole-one-master-tools' ) );
		}

		$extra_bits = (int) round( log( $num_subnets, 2 ) );
		$new_cidr   = $validated['cidr'] + $extra_bits;

		if ( $new_cidr > 30 ) {
			return new WP_Error( 'oomt_cidr_overflow', __( 'Not enough host bits in this network to create that many subnets. Try a larger network or fewer subnets.', 'oriole-one-master-tools' ) );
		}

		// Derive the base network address (ignore host bits from incoming IP).
		$base_mask    = 0 === $validated['cidr'] ? 0 : ( ( -1 << ( 32 - $validated['cidr'] ) ) & 0xFFFFFFFF );
		$base_network = ip2long( $validated['ip'] ) & $base_mask;
		$new_mask             = ( -1 << ( 32 - $new_cidr ) ) & 0xFFFFFFFF;
		$subnet_size          = (int) pow( 2, 32 - $new_cidr );
		$usable               = $this->calculate_usable_hosts( $new_cidr, $subnet_size );
		$new_mask_ip          = long2ip( $new_mask );
		$actual_count         = $num_subnets;
		$addresses_per_subnet = $subnet_size;

		$subnets = array();
		$html    = '<div class="oomt-subnet-summary">';
		$html   .= '<p>' . esc_html__( 'Subnet split completed successfully.', 'oriole-one-master-tools' ) . '</p>';
		$html   .= '<ul>';
		$html   .= '<li><strong>' . esc_html__( 'Subnets requested:', 'oriole-one-master-tools' ) . '</strong> ' . esc_html( (string) $actual_count ) . '</li>';
		$html   .= '<li><strong>' . esc_html__( 'New subnet mask:', 'oriole-one-master-tools' ) . '</strong> ' . esc_html( $new_mask_ip . ' (/' . $new_cidr . ')' ) . '</li>';
		$html   .= '<li><strong>' . esc_html__( 'Total addresses per subnet:', 'oriole-one-master-tools' ) . '</strong> ' . esc_html( (string) $addresses_per_subnet ) . '</li>';
		$html   .= '<li><strong>' . esc_html__( 'Usable hosts per subnet:', 'oriole-one-master-tools' ) . '</strong> ' . esc_html( (string) $usable ) . '</li>';
		$html   .= '</ul></div>';
		$html   .= '<div class="oomt-subnet-divide-results">';
		/* translators: %1$d: actual number of subnets created, %2$d: new CIDR mask, %3$d: usable hosts per subnet. */
		$subnet_count_message = sprintf( __( '%1$d subnets created with /%2$d mask. Each subnet supports %3$d usable hosts.', 'oriole-one-master-tools' ), $actual_count, $new_cidr, $usable );
		$html   .= '<h3>' . esc_html__( 'Subnet Split Results', 'oriole-one-master-tools' ) . '</h3>';
		$html   .= '<p>' . esc_html( $subnet_count_message ) . '</p>';
		$html   .= '<table class="oomt-divide-table"><thead><tr>';
		$html   .= '<th scope="col">' . esc_html__( '#', 'oriole-one-master-tools' ) . '</th>';
		$html   .= '<th scope="col">' . esc_html__( 'Network (CIDR)', 'oriole-one-master-tools' ) . '</th>';
		$html   .= '<th scope="col">' . esc_html__( 'First Usable IP', 'oriole-one-master-tools' ) . '</th>';
		$html   .= '<th scope="col">' . esc_html__( 'Last Usable IP', 'oriole-one-master-tools' ) . '</th>';
		$html   .= '<th scope="col">' . esc_html__( 'Broadcast IP', 'oriole-one-master-tools' ) . '</th>';
		$html   .= '<th scope="col">' . esc_html__( 'Usable Hosts', 'oriole-one-master-tools' ) . '</th>';
		$html   .= '</tr></thead><tbody>';

		$summary_lines = array(
			__( 'New Subnet Mask:', 'oriole-one-master-tools' ) . ' ' . $new_mask_ip . ' (/' . $new_cidr . ')',
			__( 'Hosts Per Subnet:', 'oriole-one-master-tools' ) . ' ' . $usable,
		);

		for ( $i = 0; $i < $actual_count; $i++ ) {
			$net_long  = $base_network + ( $i * $subnet_size );
			$bcast     = $net_long | ( ~ $new_mask & 0xFFFFFFFF );
			$range     = $this->calculate_range( $net_long, $bcast, $new_cidr );
			$net_str   = long2ip( $net_long );
			$bcast_str = long2ip( $bcast );

			$subnets[] = array(
				'network'   => $net_str . '/' . $new_cidr,
				'mask'      => $new_mask_ip,
				'first'     => $range['start'],
				'last'      => $range['end'],
				'broadcast' => $bcast_str,
				'hosts'     => $usable,
			);

			$summary_lines[] = __( 'Subnet', 'oriole-one-master-tools' ) . ' ' . ( $i + 1 ) . ': '
				. $net_str . '/' . $new_cidr
				. ' (' . $range['start'] . ' – ' . $range['end'] . ')';

			$html .= '<tr>';
			$html .= '<td>' . esc_html( (string) ( $i + 1 ) ) . '</td>';
			$html .= '<td><code>' . esc_html( $net_str . '/' . $new_cidr ) . '</code></td>';
			$html .= '<td>' . esc_html( $range['start'] ) . '</td>';
			$html .= '<td>' . esc_html( $range['end'] ) . '</td>';
			$html .= '<td>' . esc_html( $bcast_str ) . '</td>';
			$html .= '<td>' . esc_html( (string) $usable ) . '</td>';
			$html .= '</tr>';
		}

		$html .= '</tbody></table></div>';

		return array(
			'result'  => implode( "\n", $summary_lines ),
			'html'    => wp_kses_post( $html ),
			'subnets' => $subnets,
			'data'    => array(
				'new_subnet_mask'   => $new_mask_ip . ' (/' . $new_cidr . ')',
				'hosts_per_subnet'  => (string) $usable,
				'address_block_size' => (string) $addresses_per_subnet,
			),
		);
	}
}
