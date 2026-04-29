<?php
/**
 * Dedicated hash AJAX handler.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Hash_Ajax {

	/**
	 * Module instance.
	 *
	 * @var OOMT_Hash_Module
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
	 * @param OOMT_Hash_Module $module   Module instance.
	 * @param OOMT_Security    $security Security helper.
	 */
	public function __construct( $module, $security ) {
		$this->module   = $module;
		$this->security = $security;

		add_action( 'wp_ajax_oomt_hash_generate', array( $this, 'handle_request' ) );
		add_action( 'wp_ajax_nopriv_oomt_hash_generate', array( $this, 'handle_request' ) );
	}

	/**
	 * Handle secure hash requests.
	 *
	 * @return void
	 */
	public function handle_request() {
		// Nonce verification is performed in verify_ajax_request().
		$this->security->verify_ajax_request();
		$this->security->check_rate_limit( 'hash', 60, 60 );

		if ( class_exists( 'OOMT_Admin_Settings' ) && ! OOMT_Admin_Settings::get_setting( 'global_enable_ajax', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'AJAX is disabled for this tool.', 'oriole-one-master-tools' ) ), 503 );
		}

		// Retrieve and unslash input; generate_hash() handles content-preserving sanitization.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified in verify_ajax_request(). Input sanitized in generate_hash().
		$text      = isset( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$hash_type = isset( $_POST['hash_type'] ) ? sanitize_key( wp_unslash( $_POST['hash_type'] ) ) : 'sha256';
		$result    = $this->module->generate_hash( $text, $hash_type );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}
}
