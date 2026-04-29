<?php
/**
 * Front-end asset registration.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Assets {

	/**
	 * Singleton instance.
	 *
	 * @var OOMT_Assets|null
	 */
	private static $instance = null;

	/**
	 * Whether the assets were registered.
	 *
	 * @var bool
	 */
	private $registered = false;

	/**
	 * Whether the assets were enqueued.
	 *
	 * @var bool
	 */
	private $enqueued = false;

	/**
	 * Get the singleton instance.
	 *
	 * @return OOMT_Assets
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_global_assets' ), 20 );
	}

	/**
	 * Register front-end CSS and JS.
	 *
	 * @return void
	 */
	public function register_assets() {
		global $wp_version;

		if ( $this->registered ) {
			return;
		}

		wp_register_style(
			'oomt-style',
			OOMT_URL . 'assets/css/oomt-style.css',
			array(),
			OOMT_VERSION
		);

		if ( version_compare( (string) $wp_version, '6.3', '>=' ) ) {
			wp_register_script(
				'oomt-main',
				OOMT_URL . 'assets/js/oomt-main.js',
				array(),
				OOMT_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		} else {
			wp_register_script(
				'oomt-main',
				OOMT_URL . 'assets/js/oomt-main.js',
				array(),
				OOMT_VERSION,
				true
			);
			wp_script_add_data( 'oomt-main', 'defer', true );
		}

		wp_localize_script(
			'oomt-main',
			'OOMTData',
			array(
				'ajaxUrl'        => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'ajax_url'       => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'          => wp_create_nonce( 'oomt_nonce' ),
				'copyLabel'      => __( 'Copied!', 'oriole-one-master-tools' ),
				'copyText'       => __( 'Copy', 'oriole-one-master-tools' ),
				'copiedMessage'  => __( 'Copied to clipboard.', 'oriole-one-master-tools' ),
				'copyFailedText' => __( 'Copy failed.', 'oriole-one-master-tools' ),
				'workingText'    => __( 'Working…', 'oriole-one-master-tools' ),
				'lightModeText'  => __( 'Light mode', 'oriole-one-master-tools' ),
				'darkModeText'   => __( 'Dark mode', 'oriole-one-master-tools' ),
				'errorText'      => __( 'Something went wrong. Please try again.', 'oriole-one-master-tools' ),
				'previewIdle'    => __( 'Preview updates as you type.', 'oriole-one-master-tools' ),
				'previewInvalid' => __( 'Invalid Morse input. Use only dots, dashes, spaces, and / between words.', 'oriole-one-master-tools' ),
				'previewPartial' => __( 'Some symbols could not be decoded.', 'oriole-one-master-tools' ),
				'resultsUpdated' => __( 'Results updated.', 'oriole-one-master-tools' ),
			)
		);

		$this->registered = true;
	}

	/**
	 * Enqueue assets globally when conditional loading is disabled.
	 *
	 * @return void
	 */
	public function maybe_enqueue_global_assets() {
		if ( class_exists( 'OOMT_Admin_Settings' ) && ! OOMT_Admin_Settings::get_setting( 'global_conditional_assets', 1 ) ) {
			$this->enqueue_assets();
		}
	}

	/**
	 * Enqueue the plugin assets.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		$this->register_assets();

		if ( $this->enqueued ) {
			return;
		}

		wp_enqueue_style( 'oomt-style' );
		wp_enqueue_script( 'oomt-main' );

		$this->enqueued = true;
	}
}
