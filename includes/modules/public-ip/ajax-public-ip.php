<?php
/**
 * Dedicated public IP AJAX handler.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Public_IP_Ajax {

	/**
	 * Module instance.
	 *
	 * @var OOMT_Public_IP_Module
	 */
	private $module;

	/**
	 * Security helper.
	 *
	 * @var OOMT_Security
	 */
	private $security;

	/**
	 * Constructor.
	 *
	 * @param OOMT_Public_IP_Module $module   Module instance.
	 * @param OOMT_Security         $security Security helper.
	 */
	public function __construct( $module, $security ) {
		$this->module   = $module;
		$this->security = $security;

		add_action( 'wp_ajax_oomt_public_ip_fetch', array( $this, 'handle_request' ) );
		add_action( 'wp_ajax_nopriv_oomt_public_ip_fetch', array( $this, 'handle_request' ) );
	}

	/**
	 * Handle public IP lookup requests.
	 *
	 * @return void
	 */
	public function handle_request() {
		$this->security->verify_ajax_request();
		$this->security->check_rate_limit( 'public_ip', 30, 60 );

		if ( class_exists( 'OOMT_Admin_Settings' ) && ! OOMT_Admin_Settings::get_setting( 'global_enable_ajax', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'AJAX is disabled for this tool.', 'oriole-one-master-tools' ) ), 503 );
		}

		$result = $this->module->lookup_current_ip();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}
}
