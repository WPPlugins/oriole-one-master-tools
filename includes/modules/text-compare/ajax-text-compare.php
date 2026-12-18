<?php
/**
 * Dedicated text compare AJAX handler.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Text compare AJAX handler class.
 */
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
	 * @param OOMT_Text_Compare_Module $module         Module instance.
	 * @param OOMT_Security            $security       Security helper.
	 * @param bool                     $register_hooks Whether to register WordPress AJAX hooks.
	 */
	public function __construct( $module, $security, $register_hooks = true ) {
		$this->module   = $module;
		$this->security = $security;

		if ( $register_hooks ) {
			add_action( 'wp_ajax_oomt_text_compare_compare', array( $this, 'handle_request' ) );
			add_action( 'wp_ajax_nopriv_oomt_text_compare_compare', array( $this, 'handle_request' ) );
		}
	}

	/**
	 * Handle secure text compare requests.
	 *
	 * @return void
	 */
	public function handle_request() {
		$this->security->verify_ajax_request();

		if ( class_exists( 'OOMT_Admin_Settings' ) && ! OOMT_Admin_Settings::get_setting( 'global_enable_ajax', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'AJAX is disabled for this tool.', 'oriole-one-master-tools' ) ), 503 );
		}

		$this->security->check_rate_limit( 'text_compare', 20, 60 );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		if ( ! array_key_exists( 'left_text', $_POST ) ) {
			$left_text = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		} elseif ( is_string( $_POST['left_text'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above. Literal comparison text is type/length validated by compare_text() and escaped at its output context; markup stripping is the defect being repaired.
			$left_text = wp_unslash( $_POST['left_text'] );
		} else {
			$left_text = array();
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		if ( ! array_key_exists( 'right_text', $_POST ) ) {
			$right_text = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		} elseif ( is_string( $_POST['right_text'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above. Literal comparison text is type/length validated by compare_text() and escaped at its output context; markup stripping is the defect being repaired.
			$right_text = wp_unslash( $_POST['right_text'] );
		} else {
			$right_text = array();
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
