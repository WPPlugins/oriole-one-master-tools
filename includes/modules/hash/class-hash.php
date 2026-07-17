<?php
/**
 * Hash generator module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Hash_Module extends OOMT_Module_Base {

	/**
	 * Constructor.
	 *
	 * @param OOMT_Assets   $assets   Assets instance.
	 * @param OOMT_Security $security Security instance.
	 */
	public function __construct( $assets, $security ) {
		$this->assets   = $assets;
		$this->security = $security;
	}

	/**
	 * Module settings key prefix.
	 *
	 * @return string
	 */
	protected function get_module_key(): string {
		return 'hash';
	}

	/**
	 * Shortcode tag registered for this module.
	 *
	 * @return string
	 */
	protected function get_shortcode_tag(): string {
		return 'oomt_hash';
	}

	/**
	 * Message shown when the module is disabled.
	 *
	 * @return string
	 */
	protected function get_disabled_message(): string {
		return __( 'The hash generator is currently disabled.', 'oriole-one-master-tools' );
	}

	/**
	 * Register module shortcodes.
	 *
	 * @return void
	 */
	public function register_shortcodes() {
		add_shortcode( 'oomt_hash', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Determine whether the module is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return ! class_exists( 'OOMT_Admin_Settings' ) || (bool) OOMT_Admin_Settings::get_setting( 'hash_enabled', 1 );
	}

	/**
	 * Render the shortcode output.
	 *
	 * @return string
	 */
	public function render_shortcode() {
		if ( ! $this->is_enabled() ) {
			return '<p>' . esc_html( $this->get_disabled_message() ) . '</p>';
		}

		return $this->render_panel( false );
	}

	/**
	 * Render the module panel.
	 *
	 * @param bool $embedded Whether shown in combined UI.
	 * @return string
	 */
	public function render_panel( $embedded = false ) {
		if ( ! $this->is_enabled() ) {
			return '<p>' . esc_html( $this->get_disabled_message() ) . '</p>';
		}

		$this->assets->enqueue_assets();
		$instance_id       = wp_unique_id( 'oomt-hash-' );
		$embedded          = (bool) $embedded;
		$default_hash_type = class_exists( 'OOMT_Admin_Settings' ) ? OOMT_Admin_Settings::get_setting( 'hash_default_type', 'sha256' ) : 'sha256';
		$theme_class       = class_exists( 'OOMT_Admin_Settings' ) && OOMT_Admin_Settings::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

		ob_start();
		include OOMT_PATH . 'includes/modules/hash/view.php';
		return ob_get_clean();
	}

	/**
	 * Generate a text hash.
	 *
	 * @param string $text      Raw input text.
	 * @param string $hash_type Requested hash type.
	 * @return array|WP_Error
	 */
	public function generate_hash( $text, $hash_type ) {
		if ( ! $this->is_enabled() ) {
			return new WP_Error( 'oomt_hash_disabled', __( 'The hash generator is currently disabled.', 'oriole-one-master-tools' ) );
		}

		if ( ! is_string( $text ) ) {
			return new WP_Error( 'oomt_invalid_hash_text', __( 'Please enter valid text to hash.', 'oriole-one-master-tools' ) );
		}

		if ( strlen( $text ) > 200000 ) {
			return new WP_Error( 'oomt_input_too_large', __( 'Input is too large. Please submit no more than 200,000 bytes.', 'oriole-one-master-tools' ) );
		}

		// Remove null bytes without stripping HTML, so literal text is preserved.
		$text    = str_replace( "\x00", '', $text );
		$allowed = array( 'md5', 'sha1', 'sha256', 'sha512' );

		if ( '' === trim( $text ) ) {
			return new WP_Error( 'oomt_empty_hash', __( 'Please enter text to hash.', 'oriole-one-master-tools' ) );
		}

		if ( ! is_scalar( $hash_type ) ) {
			return new WP_Error( 'oomt_invalid_hash', __( 'Please choose a valid hash type.', 'oriole-one-master-tools' ) );
		}

		$hash_type = strtolower( trim( (string) $hash_type ) );

		if ( ! in_array( $hash_type, $allowed, true ) ) {
			return new WP_Error( 'oomt_invalid_hash', __( 'Please choose a valid hash type.', 'oriole-one-master-tools' ) );
		}

		$result = 'md5' === $hash_type ? md5( $text ) : hash( $hash_type, $text );

		return array(
			'result' => $result,
			'label'  => strtoupper( $hash_type ),
		);
	}
}
