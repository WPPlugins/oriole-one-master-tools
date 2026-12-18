<?php
/**
 * Front-end asset registration.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end asset registration class.
 */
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
	 * Whether front-end script localization has been attached.
	 *
	 * @var bool
	 */
	private $localized = false;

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
			add_filter( 'script_loader_tag', array( $this, 'add_defer_attribute' ), 10, 2 );
		}

		$this->registered = true;
	}

	/**
	 * Add the defer attribute on WordPress 6.0–6.2 where script strategy is unavailable.
	 *
	 * @param string $tag    Script HTML tag.
	 * @param string $handle Registered script handle.
	 * @return string
	 */
	public function add_defer_attribute( $tag, $handle ) {
		if ( 'oomt-main' !== $handle || false !== strpos( $tag, ' defer' ) ) {
			return $tag;
		}

		return str_replace( ' src=', ' defer src=', $tag );
	}

	/**
	 * Attach front-end localized script data only when assets are actually enqueued.
	 *
	 * @return void
	 */
	private function localize_assets() {
		if ( $this->localized ) {
			return;
		}

		wp_localize_script(
			'oomt-main',
			'OOMTData',
			array(
				'ajaxUrl'            => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'ajax_url'           => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'              => wp_create_nonce( 'oomt_nonce' ),
				'copyLabel'          => __( 'Copied!', 'oriole-one-master-tools' ),
				'copyText'           => __( 'Copy', 'oriole-one-master-tools' ),
				'copyTooltip'        => __( 'Copy result', 'oriole-one-master-tools' ),
				'copiedMessage'      => __( 'Copied to clipboard.', 'oriole-one-master-tools' ),
				'copyFailedText'     => __( 'Copy failed.', 'oriole-one-master-tools' ),
				'nothingToCopyText'  => __( 'Nothing to copy yet.', 'oriole-one-master-tools' ),
				'workingText'        => __( 'Working…', 'oriole-one-master-tools' ),
				'lightModeText'      => __( 'Light mode', 'oriole-one-master-tools' ),
				'darkModeText'       => __( 'Dark mode', 'oriole-one-master-tools' ),
				'strengthWeak'       => __( 'Weak', 'oriole-one-master-tools' ),
				'strengthFair'       => __( 'Fair', 'oriole-one-master-tools' ),
				'strengthStrong'     => __( 'Strong', 'oriole-one-master-tools' ),
				'strengthVeryStrong' => __( 'Very Strong', 'oriole-one-master-tools' ),
				'errorText'          => __( 'Something went wrong. Please try again.', 'oriole-one-master-tools' ),
				'sessionExpiredText' => __( 'Your session has expired. Please reload the page and try again.', 'oriole-one-master-tools' ),
				'networkErrorText'   => __( 'Unable to reach the server. Please check your connection and try again.', 'oriole-one-master-tools' ),
				'resultsUpdated'     => __( 'Results updated.', 'oriole-one-master-tools' ),
				'swappedText'        => __( 'Source and compared text swapped.', 'oriole-one-master-tools' ),
				'morseSwappedText'   => __( 'Swapped input and flipped conversion direction.', 'oriole-one-master-tools' ),
				'bitsSuffix'         => __( 'bits', 'oriole-one-master-tools' ),
				'csvDownloadedText'  => __( 'CSV file downloaded.', 'oriole-one-master-tools' ),
			)
		);

		$this->localized = true;
	}

	/**
	 * Enqueue assets globally when conditional loading is disabled.
	 *
	 * @return void
	 */
	public function maybe_enqueue_global_assets() {
		if ( ! class_exists( 'OOMT_Options' ) ) {
			return;
		}

		if ( ! OOMT_Options::get_setting( 'global_conditional_assets', 1 ) ) {
			$this->enqueue_assets();
			return;
		}

		if ( $this->request_contains_enabled_shortcode() ) {
			$this->enqueue_assets();
		}
	}

	/**
	 * Determine whether queried content contains an enabled plugin shortcode.
	 *
	 * This early check ensures footer scripts are queued before themes begin
	 * rendering content. Shortcode renderers still call enqueue_assets() as a
	 * fallback for programmatic do_shortcode() calls and non-post content.
	 *
	 * @return bool
	 */
	private function request_contains_enabled_shortcode() {
		global $post, $wp_query;

		$contents = array();

		if ( isset( $wp_query->posts ) && is_array( $wp_query->posts ) ) {
			foreach ( $wp_query->posts as $queried_post ) {
				if ( isset( $queried_post->post_content ) && is_string( $queried_post->post_content ) ) {
					$contents[] = $queried_post->post_content;
				}
			}
		}

		if ( isset( $post->post_content ) && is_string( $post->post_content ) ) {
			$contents[] = $post->post_content;
		}

		foreach ( array_unique( $contents ) as $content ) {
			if ( $this->content_contains_enabled_shortcode( $content ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check one content string for an enabled plugin shortcode.
	 *
	 * @param string $content Post content.
	 * @return bool
	 */
	private function content_contains_enabled_shortcode( $content ) {
		$shortcodes = array(
			'oomt_morse'              => 'morse_enabled',
			'oomt_subnet'             => 'subnet_enabled',
			'oomt_subnet_divider'     => 'subnet_enabled',
			'oomt_clean'              => 'cleaner_enabled',
			'oomt_hash'               => 'hash_enabled',
			'oomt_dns'                => 'dns_enabled',
			'oomt_text_compare'       => 'text_compare_enabled',
			'oomt_password_generator' => 'password_generator_enabled',
			'oomt_public_ip'          => 'public_ip_enabled',
			'oomt_ip_lookup'          => 'ip_lookup_enabled',
		);

		foreach ( $shortcodes as $shortcode => $setting ) {
			if ( has_shortcode( $content, $shortcode ) && OOMT_Options::get_setting( $setting, 1 ) ) {
				return true;
			}
		}

		if ( ! has_shortcode( $content, 'oomt_tools' ) ) {
			return false;
		}

		foreach ( array_unique( array_values( $shortcodes ) ) as $setting ) {
			if ( OOMT_Options::get_setting( $setting, 1 ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Enqueue the plugin assets.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		$this->register_assets();
		$this->localize_assets();

		if ( $this->enqueued ) {
			return;
		}

		wp_enqueue_style( 'oomt-style' );
		wp_enqueue_script( 'oomt-main' );

		$this->enqueued = true;
	}
}
