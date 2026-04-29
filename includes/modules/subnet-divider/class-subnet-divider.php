<?php
/**
 * Subnet divider module.
 *
 * Provides a standalone shortcode for splitting a network into equal subnets
 * while reusing the existing validated subnet division logic.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Subnet_Divider_Module extends OOMT_Module_Base {

	/**
	 * Parent subnet module used to share calculation logic.
	 *
	 * @var OOMT_Subnet_Module
	 */
	private $subnet_module;

	/**
	 * Constructor.
	 *
	 * @param OOMT_Assets         $assets        Assets manager.
	 * @param OOMT_Security       $security      Security helper.
	 * @param OOMT_Subnet_Module  $subnet_module Existing subnet module.
	 */
	public function __construct( $assets, $security, $subnet_module ) {
		$this->assets        = $assets;
		$this->security      = $security;
		$this->subnet_module = $subnet_module;
	}

	/**
	 * Module settings key prefix.
	 *
	 * Shares the subnet enabled flag for backward compatibility.
	 *
	 * @return string
	 */
	protected function get_module_key(): string {
		return 'subnet';
	}

	/**
	 * Primary shortcode tag.
	 *
	 * Keep a single canonical shortcode for simpler maintenance.
	 *
	 * @return string
	 */
	protected function get_shortcode_tag(): string {
		return 'oomt_subnet_divider';
	}

	/**
	 * Disabled message.
	 *
	 * @return string
	 */
	protected function get_disabled_message(): string {
		return __( 'The subnet divider is currently disabled.', 'oriole-one-master-tools' );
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
	 * Render the standalone divider panel.
	 *
	 * @param bool $embedded Whether shown inside the subnet calculator card.
	 * @return string
	 */
	public function render_panel( $embedded = false ) {
		if ( ! $this->is_enabled() ) {
			return '<p>' . esc_html( $this->get_disabled_message() ) . '</p>';
		}

		$this->assets->enqueue_assets();
		$instance_id = wp_unique_id( 'oomt-subnet-divider-' );
		$embedded    = (bool) $embedded;
		$theme_class = class_exists( 'OOMT_Admin_Settings' ) && OOMT_Admin_Settings::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

		ob_start();
		include OOMT_PATH . 'includes/modules/subnet-divider/view.php';
		return ob_get_clean();
	}

	/**
	 * Proxy helper for future reuse.
	 *
	 * @param string $network_cidr Network in CIDR notation.
	 * @param int    $num_subnets  Number of subnets.
	 * @return array|WP_Error
	 */
	public function divide( $network_cidr, $num_subnets ) {
		return $this->subnet_module->divide( $network_cidr, $num_subnets );
	}
}
