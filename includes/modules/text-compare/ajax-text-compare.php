<?php
/**
 * Dedicated text compare AJAX handler.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Text_Compare_Ajax {

	/**
	 * Module instance.
	 *
	 * @var OOMT_Text_Compare_Module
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
	 * @param OOMT_Text_Compare_Module $module   Module instance.
	 * @param OOMT_Security            $security Security helper.
	 */
	public function __construct( $module, $security ) {
		$this->module   = $module;
		$this->security = $security;

		add_action( 'wp_ajax_oomt_text_compare_compare', array( $this, 'handle_request' ) );
		add_action( 'wp_ajax_nopriv_oomt_text_compare_compare', array( $this, 'handle_request' ) );
	}

	/**
	 * Handle secure text compare requests.
	 *
	 * @return void
	 */
	public function handle_request() {
		$this->security->verify_ajax_request();
		$this->security->check_rate_limit( 'text_compare', 20, 60 );

		if ( class_exists( 'OOMT_Admin_Settings' ) && ! OOMT_Admin_Settings::get_setting( 'global_enable_ajax', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'AJAX is disabled for this tool.', 'oriole-one-master-tools' ) ), 503 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$left_text = isset( $_POST['left_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['left_text'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$right_text = isset( $_POST['right_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['right_text'] ) ) : '';

		if ( strlen( (string) $left_text ) > 200000 || strlen( (string) $right_text ) > 200000 ) {
			wp_send_json_error( array( 'message' => __( 'Input is too large. Please compare smaller text blocks.', 'oriole-one-master-tools' ) ), 400 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$ignore_whitespace = isset( $_POST['ignore_whitespace'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['ignore_whitespace'] ) ) : false;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$ignore_case = isset( $_POST['ignore_case'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['ignore_case'] ) ) : false;

		$result = $this->module->compare_text( $left_text, $right_text, $ignore_whitespace, $ignore_case );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}
}