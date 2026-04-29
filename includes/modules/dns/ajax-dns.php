<?php
/**
 * Dedicated DNS AJAX handler.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_DNS_Ajax {

	/**
	 * Module instance.
	 *
	 * @var OOMT_DNS_Module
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
	 * @param OOMT_DNS_Module $module   Module instance.
	 * @param OOMT_Security   $security Security helper.
	 */
	public function __construct( $module, $security ) {
		$this->module   = $module;
		$this->security = $security;

		add_action( 'wp_ajax_oomt_dns_lookup', array( $this, 'handle_request' ) );
		add_action( 'wp_ajax_nopriv_oomt_dns_lookup', array( $this, 'handle_request' ) );
	}

	/**
	 * Handle DNS lookup AJAX requests.
	 *
	 * @return void
	 */
	public function handle_request() {
		// Nonce verification is performed in verify_ajax_request().
		$this->security->verify_ajax_request();
		$this->security->check_rate_limit( 'dns', 30, 60 );

		if ( class_exists( 'OOMT_Admin_Settings' ) && ! OOMT_Admin_Settings::get_setting( 'global_enable_ajax', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'AJAX is disabled for this tool.', 'oriole-one-master-tools' ) ), 503 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$domain      = isset( $_POST['domain'] ) ? sanitize_text_field( wp_unslash( $_POST['domain'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$record_type = isset( $_POST['record_type'] ) ? sanitize_key( wp_unslash( $_POST['record_type'] ) ) : 'A';
		$result      = $this->module->lookup( $domain, $record_type );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}
}
