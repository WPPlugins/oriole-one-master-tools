<?php
/**
 * Dedicated IP lookup AJAX handler.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * IP lookup AJAX handler class.
 */
class OOMT_IP_Lookup_Ajax {

	/**
	 * Module instance.
	 *
	 * @var OOMT_IP_Lookup_Module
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
	 * @param OOMT_IP_Lookup_Module $module         Module instance.
	 * @param OOMT_Security         $security       Security helper.
	 * @param bool                  $register_hooks Whether to register WordPress AJAX hooks.
	 */
	public function __construct( $module, $security, $register_hooks = true ) {
		$this->module   = $module;
		$this->security = $security;

		if ( $register_hooks ) {
			add_action( 'wp_ajax_oomt_ip_lookup', array( $this, 'handle_request' ) );
			add_action( 'wp_ajax_nopriv_oomt_ip_lookup', array( $this, 'handle_request' ) );
		}
	}

	/**
	 * Handle IP lookup requests.
	 *
	 * @return void
	 */
	public function handle_request() {
		$this->security->verify_ajax_request();

		if ( class_exists( 'OOMT_Admin_Settings' ) && ! OOMT_Admin_Settings::get_setting( 'global_enable_ajax', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'AJAX is disabled for this tool.', 'oriole-one-master-tools' ) ), 503 );
		}

		$this->security->check_rate_limit( 'ip_lookup', 25, 60 );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$ip     = isset( $_POST['ip'] ) && is_string( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		$result = $this->module->lookup_ip( $ip );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}
}
