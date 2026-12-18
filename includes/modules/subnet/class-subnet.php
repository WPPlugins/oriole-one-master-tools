<?php
/**
 * Subnet module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subnet calculator module class.
 */
class OOMT_Subnet_Module extends OOMT_Module_Base {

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
		$default_explanation = class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'subnet_show_binary', 1 ) : true;
		$show_advanced       = class_exists( 'OOMT_Options' ) ? (bool) OOMT_Options::get_setting( 'subnet_show_advanced', 0 ) : false;
		$theme_class         = class_exists( 'OOMT_Options' ) && OOMT_Options::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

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

		$cidr             = (int) $validated['cidr'];
		$ip_octets        = $this->ip_to_octets( $validated['ip'] );
		$mask_octets      = $this->mask_to_octets( $cidr );
		$network_octets   = $this->apply_network_mask( $ip_octets, $mask_octets );
		$broadcast_octets = $this->broadcast_octets( $network_octets, $mask_octets );

		$network_ip   = $this->octets_to_ip( $network_octets );
		$broadcast_ip = $this->octets_to_ip( $broadcast_octets );
		$mask_ip      = $this->octets_to_ip( $mask_octets );
		$total_ips     = $this->total_address_count( $cidr );
		$usable_hosts  = $this->calculate_usable_hosts( $cidr, $total_ips );
		$range         = $this->calculate_range( $network_octets, $broadcast_octets, $cidr );
		$cidr_notation = $network_ip . '/' . $cidr;
		$ip_scope      = $this->classify_ipv4_scope( $validated['ip'] );
		/* translators: %d: Total usable host count. */
		$total_hosts_format = preg_replace( '/%(?:\d+\$)?d/', '%s', __( 'Total Hosts: %d', 'oriole-one-master-tools' ), 1 );
		$summary_lines      = array(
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
			sprintf( $total_hosts_format, $usable_hosts ),
			/* translators: %s: IPv4 address scope classification (e.g. Private (RFC 1918) or Public). */
			sprintf( __( 'Address Scope: %s', 'oriole-one-master-tools' ), $ip_scope ),
		);
		$summary            = implode( "\n", $summary_lines );

		$html  = '<div class="oomt-subnet-summary">';
		$html .= '<div class="oomt-subnet-badges">';
		$html .= '<span class="oomt-scope-badge">' . esc_html( $cidr_notation ) . '</span>';
		$html .= '<span class="oomt-scope-badge is-scope">' . esc_html( $ip_scope ) . '</span>';
		$html .= '</div>';
		$html .= '<p>' . esc_html__( 'Subnet calculation completed successfully. Copy any field below for quick reuse.', 'oriole-one-master-tools' ) . '</p>';
		$html .= '</div>';

		if ( $advanced ) {
			$html .= $this->render_advanced_details( $cidr, $mask_octets, $total_ips );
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
				'cidr_notation'   => $cidr_notation,
				'ip_scope'        => $ip_scope,
			),
			'html'   => wp_kses_post( $html ),
		);
	}

	/**
	 * Classify an IPv4 address scope (Private, Public, Loopback, CGNAT, etc.).
	 *
	 * @param string $ip Validated IPv4 address.
	 * @return string
	 */
	private function classify_ipv4_scope( $ip ) {
		if ( ! method_exists( $this->security, 'ip_matches_cidr' ) ) {
			return __( 'IPv4', 'oriole-one-master-tools' );
		}

		$ranges = array(
			'10.0.0.0/8'      => __( 'Private (RFC 1918)', 'oriole-one-master-tools' ),
			'172.16.0.0/12'   => __( 'Private (RFC 1918)', 'oriole-one-master-tools' ),
			'192.168.0.0/16'  => __( 'Private (RFC 1918)', 'oriole-one-master-tools' ),
			'100.64.0.0/10'   => __( 'Shared / CGNAT (RFC 6598)', 'oriole-one-master-tools' ),
			'127.0.0.0/8'     => __( 'Loopback', 'oriole-one-master-tools' ),
			'169.254.0.0/16'  => __( 'Link-Local', 'oriole-one-master-tools' ),
			'224.0.0.0/4'     => __( 'Multicast', 'oriole-one-master-tools' ),
			'192.0.2.0/24'    => __( 'Documentation (TEST-NET-1)', 'oriole-one-master-tools' ),
			'198.51.100.0/24' => __( 'Documentation (TEST-NET-2)', 'oriole-one-master-tools' ),
			'203.0.113.0/24'  => __( 'Documentation (TEST-NET-3)', 'oriole-one-master-tools' ),
			'0.0.0.0/8'       => __( 'This Network (Reserved)', 'oriole-one-master-tools' ),
			'192.0.0.0/24'    => __( 'IETF Protocol Assignments', 'oriole-one-master-tools' ),
			'198.18.0.0/15'   => __( 'Benchmarking (RFC 2544)', 'oriole-one-master-tools' ),
			'240.0.0.0/4'     => __( 'Reserved', 'oriole-one-master-tools' ),
		);

		foreach ( $ranges as $cidr => $label ) {
			if ( $this->security->ip_matches_cidr( $ip, $cidr ) ) {
				return $label;
			}
		}

		return __( 'Public (Globally Routable)', 'oriole-one-master-tools' );
	}

	/**
	 * Calculate usable host counts.
	 *
	 * @param int        $cidr     CIDR value.
	 * @param int|string $total_ip Total addresses.
	 * @return int|string
	 */
	private function calculate_usable_hosts( $cidr, $total_ip ) {
		if ( 32 === (int) $cidr ) {
			return 1;
		}

		if ( 31 === (int) $cidr ) {
			return 2;
		}

		if ( 0 === (int) $cidr ) {
			return '4294967294';
		}
		if ( 1 === (int) $cidr ) {
			return 2147483646;
		}

		return max( (int) $total_ip - 2, 0 );
	}
	/**
	 * Calculate usable IP range.
	 *
	 * @param array $network   Network octets.
	 * @param array $broadcast Broadcast octets.
	 * @param int   $cidr      CIDR value.
	 * @return array
	 */
	private function calculate_range( $network, $broadcast, $cidr ) {

		if ( 32 === (int) $cidr ) {
			$single = $this->octets_to_ip( $network );
			return array(
				'start' => $single,
				'end'   => $single,
			);
		}

		if ( 31 === (int) $cidr ) {
			return array(
				'start' => $this->octets_to_ip( $network ),
				'end'   => $this->octets_to_ip( $broadcast ),
			);
		}

		return array(
			'start' => $this->octets_to_ip( $this->increment_octets( $network ) ),
			'end'   => $this->octets_to_ip( $this->decrement_octets( $broadcast ) ),
		);
	}
	/**
	 * Render additional subnet details.
	 *
	 * @param int        $cidr      CIDR bits.
	 * @param array      $mask      Mask octets.
	 * @param int|string $total_ips Total IP count.
	 * @return string
	 */
	private function render_advanced_details( $cidr, $mask, $total_ips ) {
		$host_bits       = 32 - (int) $cidr;
		$wildcard_octets = array_map(
			function ( $octet ) {

				return 255 - $octet;
			},
			$mask
		);
		$wildcard_mask   = $this->octets_to_ip( $wildcard_octets );
		$html            = '<div class="oomt-explanation">';
		$html           .= '<h4>' . esc_html__( 'Advanced details', 'oriole-one-master-tools' ) . '</h4>';
		$html           .= '<ul>';
		$html           .= '<li><strong>' . esc_html__( 'Network bits:', 'oriole-one-master-tools' ) . '</strong> ' . esc_html( (string) $cidr ) . '</li>';
		$html           .= '<li><strong>' . esc_html__( 'Host bits:', 'oriole-one-master-tools' ) . '</strong> ' . esc_html( (string) $host_bits ) . '</li>';
		$html           .= '<li><strong>' . esc_html__( 'Total addresses:', 'oriole-one-master-tools' ) . '</strong> ' . esc_html( (string) $total_ips ) . '</li>';
		$html           .= '<li><strong>' . esc_html__( 'Wildcard mask:', 'oriole-one-master-tools' ) . '</strong> ' . esc_html( $wildcard_mask ) . '</li>';
		$html           .= '</ul>';
		$html           .= '</div>';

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
		$html            .= '<p>' . esc_html( $cidr_explanation ) . '</p>';
		$html            .= '<div class="oomt-binary-grid">';
		$html            .= '<div><strong>' . esc_html__( 'IP', 'oriole-one-master-tools' ) . '</strong><span>' . esc_html( $this->ip_to_binary( $ip ) ) . '</span></div>';
		$html            .= '<div><strong>' . esc_html__( 'Mask', 'oriole-one-master-tools' ) . '</strong><span>' . esc_html( $this->ip_to_binary( $mask_ip ) ) . '</span></div>';
		$html            .= '<div><strong>' . esc_html__( 'Network', 'oriole-one-master-tools' ) . '</strong><span>' . esc_html( $this->ip_to_binary( $network_ip ) ) . '</span></div>';
		$html            .= '<div><strong>' . esc_html__( 'Broadcast', 'oriole-one-master-tools' ) . '</strong><span>' . esc_html( $this->ip_to_binary( $broadcast_ip ) ) . '</span></div>';
		$html            .= '</div>';
		$html            .= '</div>';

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
	 * Convert a validated IPv4 address to four small integers.
	 *
	 * @param string $ip IPv4 address.
	 * @return array
	 */
	private function ip_to_octets( $ip ) {

		return array_map( 'intval', explode( '.', $ip ) );
	}

	/**
	 * Convert four IPv4 octets to dotted notation.
	 *
	 * @param array $octets IPv4 octets.
	 * @return string
	 */
	private function octets_to_ip( $octets ) {

		return implode( '.', array_map( 'strval', $octets ) );
	}

	/**
	 * Build an IPv4 mask without native unsigned 32-bit integers.
	 *
	 * @param int $cidr Prefix length.
	 * @return array
	 */
	private function mask_to_octets( $cidr ) {

		$mask = array();

		for ( $index = 0; $index < 4; $index++ ) {
			$bits   = max( 0, min( 8, (int) $cidr - ( $index * 8 ) ) );
			$mask[] = 0 === $bits ? 0 : ( ( 255 << ( 8 - $bits ) ) & 255 );
		}

		return $mask;
	}

	/**
	 * Apply a subnet mask one byte at a time.
	 *
	 * @param array $ip   IPv4 octets.
	 * @param array $mask Mask octets.
	 * @return array
	 */
	private function apply_network_mask( $ip, $mask ) {

		$network = array();

		for ( $index = 0; $index < 4; $index++ ) {
			$network[] = $ip[ $index ] & $mask[ $index ];
		}

		return $network;
	}

	/**
	 * Calculate broadcast octets from network and mask octets.
	 *
	 * @param array $network Network octets.
	 * @param array $mask    Mask octets.
	 * @return array
	 */
	private function broadcast_octets( $network, $mask ) {

		$broadcast = array();

		for ( $index = 0; $index < 4; $index++ ) {
			$broadcast[] = $network[ $index ] | ( 255 ^ $mask[ $index ] );
		}

		return $broadcast;
	}

	/**
	 * Increment an IPv4 address represented as octets.
	 *
	 * @param array $octets IPv4 octets.
	 * @return array
	 */
	private function increment_octets( $octets ) {

		for ( $index = 3; $index >= 0; $index-- ) {
			if ( $octets[ $index ] < 255 ) {
				++$octets[ $index ];
				break;
			}
			$octets[ $index ] = 0;
		}

		return $octets;
	}

	/**
	 * Decrement an IPv4 address represented as octets.
	 *
	 * @param array $octets IPv4 octets.
	 * @return array
	 */
	private function decrement_octets( $octets ) {

		for ( $index = 3; $index >= 0; $index-- ) {
			if ( $octets[ $index ] > 0 ) {
				--$octets[ $index ];
				break;
			}
			$octets[ $index ] = 255;
		}

		return $octets;
	}

	/**
	 * Return the exact address count for a CIDR prefix.
	 *
	 * @param int $cidr Prefix length.
	 * @return string
	 */
	private function total_address_count( $cidr ) {

		$counts = array(
			'4294967296',
			'2147483648',
			'1073741824',
			'536870912',
			'268435456',
			'134217728',
			'67108864',
			'33554432',
			'16777216',
			'8388608',
			'4194304',
			'2097152',
			'1048576',
			'524288',
			'262144',
			'131072',
			'65536',
			'32768',
			'16384',
			'8192',
			'4096',
			'2048',
			'1024',
			'512',
			'256',
			'128',
			'64',
			'32',
			'16',
			'8',
			'4',
			'2',
			'1',
		);

		return $counts[ (int) $cidr ];
	}

	/**
	 * Derive a child network by inserting the child index into prefix bits.
	 *
	 * @param array $base_network Base network octets.
	 * @param int   $parent_cidr  Parent prefix length.
	 * @param int   $child_cidr   Child prefix length.
	 * @param int   $index        Zero-based child index.
	 * @return array
	 */
	private function child_network_octets( $base_network, $parent_cidr, $child_cidr, $index ) {

		$binary = '';
		foreach ( $base_network as $octet ) {
			$binary .= str_pad( decbin( $octet ), 8, '0', STR_PAD_LEFT );
		}

		$child_bits = (int) $child_cidr - (int) $parent_cidr;
		$binary     = substr( $binary, 0, (int) $parent_cidr )
		. str_pad( decbin( $index ), $child_bits, '0', STR_PAD_LEFT )
			. str_repeat( '0', 32 - (int) $child_cidr );

		return array(
			bindec( substr( $binary, 0, 8 ) ),
			bindec( substr( $binary, 8, 8 ) ),
			bindec( substr( $binary, 16, 8 ) ),
			bindec( substr( $binary, 24, 8 ) ),
		);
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

		$network_cidr = sanitize_text_field( (string) $network_cidr );

		if ( ! preg_match( '/^\d{1,3}(?:\.\d{1,3}){3}\/(?:[0-9]|[12][0-9]|3[0-2])$/', $network_cidr ) ) {
			return new WP_Error( 'oomt_invalid_cidr_notation', __( 'Please enter the network in CIDR notation, e.g. 192.168.1.0/24.', 'oriole-one-master-tools' ) );
		}

		$parts     = explode( '/', trim( $network_cidr ) );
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
		$base_mask            = $this->mask_to_octets( $validated['cidr'] );
		$base_network         = $this->apply_network_mask( $this->ip_to_octets( $validated['ip'] ), $base_mask );
		$new_mask             = $this->mask_to_octets( $new_cidr );
		$subnet_size          = $this->total_address_count( $new_cidr );
		$usable               = $this->calculate_usable_hosts( $new_cidr, $subnet_size );
		$new_mask_ip          = $this->octets_to_ip( $new_mask );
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
		$html                .= '<div class="oomt-divide-results-header">';
		$html                .= '<h3>' . esc_html__( 'Subnet Split Results', 'oriole-one-master-tools' ) . '</h3>';
		$html                .= '<div class="oomt-divide-export-actions">';
		$html                .= '<button type="button" class="oomt-copy-btn oomt-diff-copy-btn" data-oomt-csv-copy="1">' . esc_html__( 'Copy CSV', 'oriole-one-master-tools' ) . '</button>';
		$html                .= '<button type="button" class="oomt-theme-toggle oomt-diff-copy-btn" data-oomt-csv-download="1">' . esc_html__( 'Download CSV', 'oriole-one-master-tools' ) . '</button>';
		$html                .= '</div></div>';
		$html                .= '<p>' . esc_html( $subnet_count_message ) . '</p>';
		$col_index     = __( '#', 'oriole-one-master-tools' );
		$col_network   = __( 'Network (CIDR)', 'oriole-one-master-tools' );
		$col_first     = __( 'First Usable IP', 'oriole-one-master-tools' );
		$col_last      = __( 'Last Usable IP', 'oriole-one-master-tools' );
		$col_broadcast = __( 'Broadcast IP', 'oriole-one-master-tools' );
		$col_hosts     = __( 'Usable Hosts', 'oriole-one-master-tools' );

		$html                .= '<div class="oomt-table-scroll"><table class="oomt-divide-table"><thead><tr>';
		$html                .= '<th scope="col">' . esc_html( $col_index ) . '</th>';
		$html                .= '<th scope="col">' . esc_html( $col_network ) . '</th>';
		$html                .= '<th scope="col">' . esc_html( $col_first ) . '</th>';
		$html                .= '<th scope="col">' . esc_html( $col_last ) . '</th>';
		$html                .= '<th scope="col">' . esc_html( $col_broadcast ) . '</th>';
		$html                .= '<th scope="col">' . esc_html( $col_hosts ) . '</th>';
		$html                .= '</tr></thead><tbody>';

		$summary_lines = array(
			__( 'New Subnet Mask:', 'oriole-one-master-tools' ) . ' ' . $new_mask_ip . ' (/' . $new_cidr . ')',
			__( 'Hosts Per Subnet:', 'oriole-one-master-tools' ) . ' ' . $usable,
		);

		for ( $i = 0; $i < $actual_count; $i++ ) {
			$net_octets   = $this->child_network_octets( $base_network, $validated['cidr'], $new_cidr, $i );
			$bcast_octets = $this->broadcast_octets( $net_octets, $new_mask );
			$range        = $this->calculate_range( $net_octets, $bcast_octets, $new_cidr );
			$net_str      = $this->octets_to_ip( $net_octets );
			$bcast_str    = $this->octets_to_ip( $bcast_octets );
			$subnets[]    = array(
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
			$html .= '<td data-label="' . esc_attr( $col_index ) . '">' . esc_html( (string) ( $i + 1 ) ) . '</td>';
			$html .= '<td data-label="' . esc_attr( $col_network ) . '"><code>' . esc_html( $net_str . '/' . $new_cidr ) . '</code></td>';
			$html .= '<td data-label="' . esc_attr( $col_first ) . '">' . esc_html( $range['start'] ) . '</td>';
			$html .= '<td data-label="' . esc_attr( $col_last ) . '">' . esc_html( $range['end'] ) . '</td>';
			$html .= '<td data-label="' . esc_attr( $col_broadcast ) . '">' . esc_html( $bcast_str ) . '</td>';
			$html .= '<td data-label="' . esc_attr( $col_hosts ) . '">' . esc_html( (string) $usable ) . '</td>';
			$html .= '</tr>';
		}

		$html .= '</tbody></table></div></div>';

		$allowed_html                     = wp_kses_allowed_html( 'post' );
		$allowed_html['td']['data-label'] = true;
		$allowed_html['button']           = array(
			'type'                   => true,
			'class'                  => true,
			'data-oomt-csv-copy'     => true,
			'data-oomt-csv-download' => true,
		);

		return array(
			'result'  => implode( "\n", $summary_lines ),
			'html'    => wp_kses( $html, $allowed_html ),
			'subnets' => $subnets,
			'data'    => array(
				'new_subnet_mask'    => $new_mask_ip . ' (/' . $new_cidr . ')',
				'hosts_per_subnet'   => (string) $usable,
				'address_block_size' => (string) $addresses_per_subnet,
			),
		);
	}
}
