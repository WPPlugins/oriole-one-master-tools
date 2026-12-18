<?php
/**
 * Dedicated password generator AJAX handler.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Password generator AJAX handler class.
 */
class OOMT_Password_Generator_Ajax {

	/**
	 * Module instance.
	 *
	 * @var OOMT_Password_Generator_Module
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
	 * @param OOMT_Password_Generator_Module $module         Module instance.
	 * @param OOMT_Security                  $security       Security helper.
	 * @param bool                           $register_hooks Whether to register WordPress AJAX hooks.
	 */
	public function __construct( $module, $security, $register_hooks = true ) {
		$this->module   = $module;
		$this->security = $security;

		if ( $register_hooks ) {
			add_action( 'wp_ajax_oomt_password_generate', array( $this, 'handle_request' ) );
			add_action( 'wp_ajax_nopriv_oomt_password_generate', array( $this, 'handle_request' ) );
		}
	}

	/**
	 * Handle secure password generation requests.
	 *
	 * @return void
	 */
	public function handle_request() {
		$this->security->verify_ajax_request();

		if ( class_exists( 'OOMT_Admin_Settings' ) && ! OOMT_Admin_Settings::get_setting( 'global_enable_ajax', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'AJAX is disabled for this tool.', 'oriole-one-master-tools' ) ), 503 );
		}

		$this->security->check_rate_limit( 'password', 60, 60 );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$length = isset( $_POST['length'] ) ? absint( wp_unslash( $_POST['length'] ) ) : 16;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$count = isset( $_POST['count'] ) ? absint( wp_unslash( $_POST['count'] ) ) : 1;

		$options = array(
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
			'include_uppercase' => isset( $_POST['include_uppercase'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['include_uppercase'] ) ) : false,
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
			'include_lowercase' => isset( $_POST['include_lowercase'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['include_lowercase'] ) ) : false,
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
			'include_numbers'   => isset( $_POST['include_numbers'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['include_numbers'] ) ) : false,
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
			'include_symbols'   => isset( $_POST['include_symbols'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['include_symbols'] ) ) : false,
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
			'exclude_similar'   => isset( $_POST['exclude_similar'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['exclude_similar'] ) ) : false,
		);

		$result = $this->module->generate_passwords( $length, $count, $options );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		$this->security->send_no_store_headers();
		wp_send_json_success( $result );
	}
}
