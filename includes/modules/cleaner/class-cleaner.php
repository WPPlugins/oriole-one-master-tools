<?php
/**
 * Cleaner module.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Cleaner_Module extends OOMT_Module_Base {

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
		return 'cleaner';
	}

	/**
	 * Shortcode tag registered for this module.
	 *
	 * @return string
	 */
	protected function get_shortcode_tag(): string {
		return 'oomt_clean';
	}

	/**
	 * Message shown when the module is disabled.
	 *
	 * @return string
	 */
	protected function get_disabled_message(): string {
		return __( 'The text cleaner is currently disabled.', 'oriole-one-master-tools' );
	}

	/**
	 * Determine whether the module is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return ! class_exists( 'OOMT_Admin_Settings' ) || (bool) OOMT_Admin_Settings::get_setting( 'cleaner_enabled', 1 );
	}

	/**
	 * Register module shortcodes.
	 *
	 * @return void
	 */
	public function register_shortcodes() {
		add_shortcode( 'oomt_clean', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Render the standalone shortcode.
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
		$instance_id                   = wp_unique_id( 'oomt-cleaner-' );
		$embedded                      = (bool) $embedded;
		$default_strip_html            = class_exists( 'OOMT_Admin_Settings' ) ? (bool) OOMT_Admin_Settings::get_setting( 'cleaner_remove_html', 1 ) : true;
		$default_strip_css             = class_exists( 'OOMT_Admin_Settings' ) ? (bool) OOMT_Admin_Settings::get_setting( 'cleaner_remove_inline_css', 1 ) : true;
		$default_normalize_whitespace  = class_exists( 'OOMT_Admin_Settings' ) ? (bool) OOMT_Admin_Settings::get_setting( 'cleaner_normalize_whitespace', 1 ) : true;
		$default_strip_special         = class_exists( 'OOMT_Admin_Settings' ) ? (bool) OOMT_Admin_Settings::get_setting( 'cleaner_special_chars', 1 ) : true;
		$theme_class                   = class_exists( 'OOMT_Admin_Settings' ) && OOMT_Admin_Settings::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';

		ob_start();
		include OOMT_PATH . 'includes/modules/cleaner/view.php';
		return ob_get_clean();
	}

	/**
	 * Clean incoming text.
	 *
	 * @param string $text    Raw text.
	 * @param array  $options Strip options.
	 * @return array|WP_Error
	 */
	public function clean_text( $text, $options ) {
		if ( ! $this->is_enabled() ) {
			return new WP_Error( 'oomt_cleaner_disabled', __( 'The text cleaner is currently disabled.', 'oriole-one-master-tools' ) );
		}

		if ( ! is_string( $text ) ) {
			return new WP_Error( 'oomt_invalid_cleaner', __( 'Please enter valid text to clean.', 'oriole-one-master-tools' ) );
		}

		if ( strlen( $text ) > 200000 ) {
			return new WP_Error( 'oomt_input_too_large', __( 'Input is too large. Please submit no more than 200,000 bytes.', 'oriole-one-master-tools' ) );
		}

		$text    = $this->security->sanitize_textarea( $text );
		$options = wp_parse_args(
			$options,
			array(
				'strip_html'           => class_exists( 'OOMT_Admin_Settings' ) ? (bool) OOMT_Admin_Settings::get_setting( 'cleaner_remove_html', 1 ) : true,
				'strip_css'            => class_exists( 'OOMT_Admin_Settings' ) ? (bool) OOMT_Admin_Settings::get_setting( 'cleaner_remove_inline_css', 1 ) : true,
				'special_chars'        => false,
				'normalize_whitespace' => class_exists( 'OOMT_Admin_Settings' ) ? (bool) OOMT_Admin_Settings::get_setting( 'cleaner_normalize_whitespace', 1 ) : true,
			)
		);

		if ( '' === trim( $text ) ) {
			return new WP_Error( 'oomt_empty_cleaner', __( 'Please enter text to clean.', 'oriole-one-master-tools' ) );
		}

		$cleaned = $text;

		if ( ! empty( $options['strip_css'] ) ) {
			$cleaned = preg_replace( '/<style\b[^>]*>(.*?)<\/style>/is', ' ', $cleaned );
			$cleaned = preg_replace( '/[^\r\n{}]+\{[^}]*\}/', ' ', $cleaned );
		}

		if ( ! empty( $options['strip_html'] ) ) {
			$cleaned = wp_strip_all_tags( $cleaned );
		}

		if ( ! empty( $options['special_chars'] ) ) {
			$cleaned = preg_replace( '/[^\p{L}\p{N}\s.,!?@_:\/-]/u', ' ', $cleaned );
		}

		if ( ! empty( $options['normalize_whitespace'] ) ) {
			$cleaned = preg_replace( '/\s+/', ' ', (string) $cleaned );
		}

		$cleaned = trim( $cleaned );

		return array(
			'result' => $cleaned,
		);
	}
}
