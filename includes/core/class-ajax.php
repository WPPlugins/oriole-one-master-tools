<?php
/**
 * Central AJAX router.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Central AJAX router class.
 */
class OOMT_Ajax {

	/**
	 * Registered modules.
	 *
	 * @var array
	 */
	private $modules = array();

	/**
	 * Security helper.
	 *
	 * @var OOMT_Security
	 */
	private $security;

	/**
	 * Constructor.
	 *
	 * @param array         $modules        Module instances.
	 * @param OOMT_Security $security       Security instance.
	 * @param bool          $register_hooks Whether to register WordPress AJAX hooks.
	 */
	public function __construct( $modules, $security, $register_hooks = true ) {
		$this->modules  = $modules;
		$this->security = $security;

		if ( $register_hooks ) {
			add_action( 'wp_ajax_oomt_action', array( $this, 'handle_request' ) );
			add_action( 'wp_ajax_nopriv_oomt_action', array( $this, 'handle_request' ) );
		}
	}

	/**
	 * Handle incoming tool requests.
	 *
	 * @return void
	 */
	public function handle_request() {
		// Nonce verification is performed in verify_ajax_request().
		$this->security->verify_ajax_request();

		if ( class_exists( 'OOMT_Options' ) && ! OOMT_Options::get_setting( 'global_enable_ajax', 1 ) ) {
			$this->send_error( new WP_Error( 'oomt_ajax_disabled', __( 'AJAX requests are currently disabled by the site administrator.', 'oriole-one-master-tools' ) ), 503 );
		}

		// Sanitize and validate the requested tool parameter.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in verify_ajax_request().
		$tool = isset( $_POST['tool'] ) ? sanitize_key( wp_unslash( $_POST['tool'] ) ) : '';
		$tool = $this->security->validate_requested_tool( $tool );

		if ( is_wp_error( $tool ) ) {
			$this->send_error( $tool );
		}

		switch ( $tool ) {
			case 'morse':
				$this->security->check_rate_limit( 'morse', 60, 60 );
				$this->handle_morse();
				break;
			case 'cleaner':
				$this->security->check_rate_limit( 'cleaner', 60, 60 );
				$this->handle_cleaner();
				break;
		}
	}

	/**
	 * Process Morse requests.
	 *
	 * @return void
	 */
	private function handle_morse() {
		$text = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in handle_request().
		if ( isset( $_POST['text'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Type/length validated before conversion.
			$text = is_string( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : array();
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in handle_request().
		$direction = isset( $_POST['direction'] ) ? sanitize_key( wp_unslash( $_POST['direction'] ) ) : 'text_to_morse';
		$result    = $this->modules['morse']->convert( $text, $direction );

		if ( is_wp_error( $result ) ) {
			$this->send_error( $result );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Process cleaner requests.
	 *
	 * @return void
	 */
	private function handle_cleaner() {
		$text = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in handle_request().
		if ( isset( $_POST['text'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Type/length validated before cleaning.
			$text = is_string( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : array();
		}
		$options = array(
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in handle_request().
			'strip_html'           => isset( $_POST['strip_html'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['strip_html'] ) ) : false,
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in handle_request().
			'strip_css'            => isset( $_POST['strip_css'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['strip_css'] ) ) : false,
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in handle_request().
			'special_chars'        => isset( $_POST['special_chars'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['special_chars'] ) ) : false,
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in handle_request().
			'normalize_whitespace' => isset( $_POST['normalize_whitespace'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['normalize_whitespace'] ) ) : false,
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in handle_request().
		if ( isset( $_POST['line_breaks'] ) && is_scalar( $_POST['line_breaks'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in handle_request().
			$options['line_breaks'] = sanitize_key( wp_unslash( $_POST['line_breaks'] ) );
		}

		$result = $this->modules['cleaner']->clean_text( $text, $options );

		if ( is_wp_error( $result ) ) {
			$this->send_error( $result );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Send a standardized JSON error response.
	 *
	 * @param WP_Error $error       Error object.
	 * @param int      $status_code HTTP status code. Default 400.
	 * @return void
	 */
	private function send_error( WP_Error $error, $status_code = 400 ) {
		wp_send_json_error(
			array(
				'message' => $error->get_error_message(),
			),
			$status_code
		);
	}
}
