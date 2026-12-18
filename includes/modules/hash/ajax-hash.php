<?php
/**
 * Dedicated hash AJAX handler.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hash generator AJAX handler class.
 */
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
	 * @param OOMT_Hash_Module $module         Module instance.
	 * @param OOMT_Security    $security       Security helper.
	 * @param bool             $register_hooks Whether to register WordPress AJAX hooks.
	 */
	public function __construct( $module, $security, $register_hooks = true ) {
		$this->module   = $module;
		$this->security = $security;

		if ( $register_hooks ) {
			add_action( 'wp_ajax_oomt_hash_generate', array( $this, 'handle_request' ) );
			add_action( 'wp_ajax_nopriv_oomt_hash_generate', array( $this, 'handle_request' ) );
		}
	}

	/**
	 * Handle secure hash requests.
	 *
	 * @return void
	 */
	public function handle_request() {
		// Nonce verification is performed in verify_ajax_request().
		$this->security->verify_ajax_request();

		if ( class_exists( 'OOMT_Options' ) && ! OOMT_Options::get_setting( 'global_enable_ajax', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'AJAX is disabled for this tool.', 'oriole-one-master-tools' ) ), 503 );
		}

		$this->security->check_rate_limit( 'hash', 60, 60 );

		$text = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		if ( isset( $_POST['text'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Input is type/length validated before hashing.
			$text = is_string( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : array();
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		if ( ! array_key_exists( 'hash_type', $_POST ) ) {
			$hash_type = 'sha256';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		} elseif ( is_scalar( $_POST['hash_type'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above. The complete scalar is unslashed here and exact-allowlist validated by generate_hash(); a stripping sanitizer would recreate P6 selector bypass.
			$hash_type = wp_unslash( $_POST['hash_type'] );
		} else {
			$hash_type = array();
		}
		$options = array(
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
			'uppercase'     => isset( $_POST['uppercase'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['uppercase'] ) ) : false,
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
			'expected_hash' => isset( $_POST['expected_hash'] ) && is_string( $_POST['expected_hash'] ) ? sanitize_text_field( wp_unslash( $_POST['expected_hash'] ) ) : '',
		);

		$result = $this->module->generate_hash( $text, $hash_type, $options );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}
}
