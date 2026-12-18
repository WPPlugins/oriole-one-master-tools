<?php
/**
 * Dedicated subnet AJAX handler.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subnet calculator AJAX handler class.
 */
class OOMT_Subnet_Ajax {

	/**
	 * Module instance.
	 *
	 * @var OOMT_Subnet_Module
	 */
	private $module;

	/**
	 * Security instance.
	 *
	 * @var OOMT_Security
	 */
	private $security;

	/**
	 * Constructor.
	 *
	 * @param OOMT_Subnet_Module $module         Module instance.
	 * @param OOMT_Security      $security       Security helper.
	 * @param bool               $register_hooks Whether to register WordPress AJAX hooks.
	 */
	public function __construct( $module, $security, $register_hooks = true ) {
		$this->module   = $module;
		$this->security = $security;

		if ( $register_hooks ) {
			add_action( 'wp_ajax_oomt_subnet_calculate', array( $this, 'handle_request' ) );
			add_action( 'wp_ajax_nopriv_oomt_subnet_calculate', array( $this, 'handle_request' ) );

			add_action( 'wp_ajax_oomt_subnet_divide', array( $this, 'handle_divide' ) );
			add_action( 'wp_ajax_nopriv_oomt_subnet_divide', array( $this, 'handle_divide' ) );
		}
	}

	/**
	 * Process subnet AJAX requests.
	 *
	 * @return void
	 */
	public function handle_request() {
		// Nonce verification is performed in verify_ajax_request().
		$this->security->verify_ajax_request();

		if ( class_exists( 'OOMT_Options' ) && ! OOMT_Options::get_setting( 'global_enable_ajax', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'AJAX is disabled for this tool.', 'oriole-one-master-tools' ) ), 503 );
		}

		$this->security->check_rate_limit( 'subnet', 60, 60 );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$ip = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$cidr = isset( $_POST['cidr'] ) ? sanitize_text_field( wp_unslash( $_POST['cidr'] ) ) : '';

		if ( preg_match( '/^(\d{1,3}(?:\.\d{1,3}){3})\/(\d{1,2})$/', trim( $ip ), $matches ) ) {
			$ip   = $matches[1];
			$cidr = $matches[2];
		}

		$validated = $this->security->validate_ip_and_cidr( $ip, $cidr );

		if ( is_wp_error( $validated ) ) {
			wp_send_json_error( array( 'message' => $validated->get_error_message() ), 400 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$explain = isset( $_POST['explain'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['explain'] ) ) : false;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$advanced = isset( $_POST['advanced'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['advanced'] ) ) : false;
		$result   = $this->module->calculate( $validated['ip'], $validated['cidr'], $explain, $advanced );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Handle subnet division AJAX requests.
	 *
	 * @return void
	 */
	public function handle_divide() {
		// Nonce verification is performed in verify_ajax_request().
		$this->security->verify_ajax_request();

		if ( class_exists( 'OOMT_Options' ) && ! OOMT_Options::get_setting( 'global_enable_ajax', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'AJAX is disabled for this tool.', 'oriole-one-master-tools' ) ), 503 );
		}

		$this->security->check_rate_limit( 'subnet', 60, 60 );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$network_cidr = isset( $_POST['network_cidr'] ) ? sanitize_text_field( wp_unslash( $_POST['network_cidr'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Input is cast to int, which sanitizes the value.
		$num_subnets = isset( $_POST['num_subnets'] ) ? (int) wp_unslash( $_POST['num_subnets'] ) : 0;

		if ( 0 === $num_subnets || $num_subnets < 0 ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid number of subnets.', 'oriole-one-master-tools' ) ), 400 );
		}

		$result = $this->module->divide( $network_cidr, $num_subnets );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}
}
