<?php
/**
 * Dedicated DNS AJAX handler.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * DNS lookup AJAX handler class.
 */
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
	 * @param OOMT_DNS_Module $module         Module instance.
	 * @param OOMT_Security   $security       Security helper.
	 * @param bool            $register_hooks Whether to register WordPress AJAX hooks.
	 */
	public function __construct( $module, $security, $register_hooks = true ) {
		$this->module   = $module;
		$this->security = $security;

		if ( $register_hooks ) {
			add_action( 'wp_ajax_oomt_dns_lookup', array( $this, 'handle_request' ) );
			add_action( 'wp_ajax_nopriv_oomt_dns_lookup', array( $this, 'handle_request' ) );
		}
	}

	/**
	 * Handle DNS lookup AJAX requests.
	 *
	 * @return void
	 */
	public function handle_request() {
		// Nonce verification is performed in verify_ajax_request().
		$this->security->verify_ajax_request();

		if ( class_exists( 'OOMT_Admin_Settings' ) && ! OOMT_Admin_Settings::get_setting( 'global_enable_ajax', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'AJAX is disabled for this tool.', 'oriole-one-master-tools' ) ), 503 );
		}

		$this->security->check_rate_limit( 'dns', 30, 60 );

		$domain = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		if ( isset( $_POST['domain'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Domain is type/length/label validated by lookup().
			$domain = is_string( $_POST['domain'] ) ? wp_unslash( $_POST['domain'] ) : array();
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		if ( ! array_key_exists( 'record_type', $_POST ) ) {
			$record_type = 'A';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		} elseif ( is_scalar( $_POST['record_type'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above. The complete scalar is unslashed here and exact-allowlist validated by lookup(); a stripping sanitizer would recreate P6 selector bypass.
			$record_type = wp_unslash( $_POST['record_type'] );
		} else {
			$record_type = array();
		}
		$result = $this->module->lookup( $domain, $record_type );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}
}
