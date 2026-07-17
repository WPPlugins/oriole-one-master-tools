<?php
/**
 * Main loader.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Loader {

	/**
	 * Singleton instance.
	 *
	 * @var OOMT_Loader|null
	 */
	private static $instance = null;

	/**
	 * Assets manager.
	 *
	 * @var OOMT_Assets
	 */
	private $assets;

	/**
	 * Security manager.
	 *
	 * @var OOMT_Security
	 */
	private $security;

	/**
	 * Module registry.
	 *
	 * @var array
	 */
	private $modules = array();

	/**
	 * AJAX router.
	 *
	 * @var OOMT_Ajax
	 */
	private $ajax;

	/**
	 * Admin dashboard manager.
	 *
	 * @var OOMT_Admin|null
	 */
	private $admin;

	/**
	 * Dedicated AJAX handlers.
	 *
	 * @var array
	 */
	private $ajax_handlers = array();

	/**
	 * Get the singleton instance.
	 *
	 * @return OOMT_Loader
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
		$this->load_dependencies();
		OOMT_Upgrader::init();

		$this->security = new OOMT_Security();
		$this->assets   = OOMT_Assets::get_instance();
		$subnet_module  = new OOMT_Subnet_Module( $this->assets, $this->security );
		$this->modules  = array(
			'morse'          => new OOMT_Morse_Module( $this->assets, $this->security ),
			'subnet'         => $subnet_module,
			'subnet_divider' => new OOMT_Subnet_Divider_Module( $this->assets, $this->security, $subnet_module ),
			'cleaner'        => new OOMT_Cleaner_Module( $this->assets, $this->security ),
			'hash'           => new OOMT_Hash_Module( $this->assets, $this->security ),
			'dns'            => new OOMT_DNS_Module( $this->assets, $this->security ),
			'text_compare'   => new OOMT_Text_Compare_Module( $this->assets, $this->security ),
			'password'       => new OOMT_Password_Generator_Module( $this->assets, $this->security ),
			'public_ip'      => new OOMT_Public_IP_Module( $this->assets, $this->security ),
			'ip_lookup'      => new OOMT_IP_Lookup_Module( $this->assets, $this->security ),
		);
		$this->ajax     = new OOMT_Ajax( $this->modules, $this->security );
		$this->ajax_handlers = array(
			new OOMT_Subnet_Ajax( $this->modules['subnet'], $this->security ),
			new OOMT_Hash_Ajax( $this->modules['hash'], $this->security ),
			new OOMT_DNS_Ajax( $this->modules['dns'], $this->security ),
			new OOMT_Text_Compare_Ajax( $this->modules['text_compare'], $this->security ),
			new OOMT_Password_Generator_Ajax( $this->modules['password'], $this->security ),
			new OOMT_Public_IP_Ajax( $this->modules['public_ip'], $this->security ),
			new OOMT_IP_Lookup_Ajax( $this->modules['ip_lookup'], $this->security ),
		);

		if ( is_admin() && ! wp_doing_ajax() ) {
			$settings    = new OOMT_Admin_Settings();
			$this->admin = new OOMT_Admin( $this->assets, $settings );
		}

		add_action( 'init', array( $this, 'register_shortcodes' ) );
	}

	/**
	 * Load all required files.
	 *
	 * @return void
	 */
	private function load_dependencies() {
		require_once OOMT_PATH . 'includes/core/abstract-module.php';
		require_once OOMT_PATH . 'includes/core/class-assets.php';
		require_once OOMT_PATH . 'includes/core/class-ajax.php';
		require_once OOMT_PATH . 'includes/core/class-security.php';
		require_once OOMT_PATH . 'includes/core/class-upgrader.php';
		require_once OOMT_PATH . 'includes/admin/class-settings.php';
		require_once OOMT_PATH . 'includes/admin/class-admin.php';
		require_once OOMT_PATH . 'includes/modules/morse/class-morse.php';
		require_once OOMT_PATH . 'includes/modules/subnet/class-subnet.php';
		require_once OOMT_PATH . 'includes/modules/subnet-divider/class-subnet-divider.php';
		require_once OOMT_PATH . 'includes/modules/subnet/ajax-subnet.php';
		require_once OOMT_PATH . 'includes/modules/cleaner/class-cleaner.php';
		require_once OOMT_PATH . 'includes/modules/hash/class-hash.php';
		require_once OOMT_PATH . 'includes/modules/hash/ajax-hash.php';
		require_once OOMT_PATH . 'includes/modules/dns/class-dns.php';
		require_once OOMT_PATH . 'includes/modules/dns/ajax-dns.php';
		require_once OOMT_PATH . 'includes/modules/text-compare/class-text-compare.php';
		require_once OOMT_PATH . 'includes/modules/text-compare/ajax-text-compare.php';
		require_once OOMT_PATH . 'includes/modules/password-generator/class-password-generator.php';
		require_once OOMT_PATH . 'includes/modules/password-generator/ajax-password-generator.php';
		require_once OOMT_PATH . 'includes/modules/public-ip/class-public-ip.php';
		require_once OOMT_PATH . 'includes/modules/public-ip/ajax-public-ip.php';
		require_once OOMT_PATH . 'includes/modules/ip-lookup/class-ip-lookup.php';
		require_once OOMT_PATH . 'includes/modules/ip-lookup/ajax-ip-lookup.php';
	}

	/**
	 * Register all shortcode entry points.
	 *
	 * @return void
	 */
	public function register_shortcodes() {
		foreach ( $this->modules as $module ) {
			if ( method_exists( $module, 'register_shortcodes' ) ) {
				$module->register_shortcodes();
			}
		}

		add_shortcode( 'oomt_tools', array( $this, 'render_tools_shortcode' ) );
	}

	/**
	 * Render the combined tabbed UI.
	 *
	 * @return string
	 */
	public function render_tools_shortcode() {
		$enabled_modules = array();
		$tab_labels      = array(
			'morse'          => __( 'Morse', 'oriole-one-master-tools' ),
			'subnet'         => __( 'Subnet', 'oriole-one-master-tools' ),
			'subnet_divider' => __( 'Subnet Divider', 'oriole-one-master-tools' ),
			'cleaner'        => __( 'Cleaner', 'oriole-one-master-tools' ),
			'hash'           => __( 'Hash', 'oriole-one-master-tools' ),
			'dns'            => __( 'DNS', 'oriole-one-master-tools' ),
			'text_compare'   => __( 'Text Compare', 'oriole-one-master-tools' ),
			'password'       => __( 'Password', 'oriole-one-master-tools' ),
			'public_ip'      => __( 'Public IP', 'oriole-one-master-tools' ),
			'ip_lookup'      => __( 'IP Lookup', 'oriole-one-master-tools' ),
		);

		foreach ( $this->modules as $key => $module ) {
			if ( ! method_exists( $module, 'is_enabled' ) || $module->is_enabled() ) {
				$enabled_modules[ $key ] = $module;
			}
		}

		if ( empty( $enabled_modules ) ) {
			return '<p>' . esc_html__( 'All tools are currently disabled by the site administrator.', 'oriole-one-master-tools' ) . '</p>';
		}

		$this->assets->enqueue_assets();
		$theme_class       = class_exists( 'OOMT_Admin_Settings' ) && OOMT_Admin_Settings::get_setting( 'global_dark_mode', 0 ) ? ' oomt-theme-dark' : '';
		$tools_instance_id = wp_unique_id( 'oomt-tools-' );

		$tab_meta = array(
			'morse'          => __( 'Encoding & communication', 'oriole-one-master-tools' ),
			'subnet'         => __( 'Networking & IP planning', 'oriole-one-master-tools' ),
			'subnet_divider' => __( 'Network segmentation', 'oriole-one-master-tools' ),
			'cleaner'        => __( 'Content cleanup', 'oriole-one-master-tools' ),
			'hash'           => __( 'Security & integrity', 'oriole-one-master-tools' ),
			'dns'            => __( 'Domain diagnostics', 'oriole-one-master-tools' ),
			'text_compare'   => __( 'Content comparison', 'oriole-one-master-tools' ),
			'password'       => __( 'Credential generation', 'oriole-one-master-tools' ),
			'public_ip'      => __( 'Connection diagnostics', 'oriole-one-master-tools' ),
			'ip_lookup'      => __( 'Geo & ISP intelligence', 'oriole-one-master-tools' ),
		);

		ob_start();
		?>
		<div class="oomt-tabs-wrapper<?php echo esc_attr( $theme_class ); ?>" data-oomt-instance="<?php echo esc_attr( $tools_instance_id ); ?>">
			<div class="oomt-suite-header">
				<div class="oomt-suite-copy">
					<span class="oomt-suite-eyebrow"><?php esc_html_e( 'Utility workspace', 'oriole-one-master-tools' ); ?></span>
					<h2><?php esc_html_e( 'Master Tools Dashboard', 'oriole-one-master-tools' ); ?></h2>
					<p><?php esc_html_e( 'A cleaner, touch-friendly tool suite for content, network, and encoding workflows.', 'oriole-one-master-tools' ); ?></p>
				</div>
				<div class="oomt-suite-controls">
					<label class="oomt-search-field">
						<span class="screen-reader-text"><?php esc_html_e( 'Search tools', 'oriole-one-master-tools' ); ?></span>
						<input type="search" class="oomt-tool-search" placeholder="<?php echo esc_attr__( 'Search tools…', 'oriole-one-master-tools' ); ?>" />
					</label>
					<button type="button" class="oomt-theme-toggle" data-tooltip="<?php echo esc_attr__( 'Toggle light and dark appearance', 'oriole-one-master-tools' ); ?>" aria-pressed="<?php echo false !== strpos( $theme_class, 'oomt-theme-dark' ) ? 'true' : 'false'; ?>">
						<?php esc_html_e( 'Dark mode', 'oriole-one-master-tools' ); ?>
					</button>
				</div>
			</div>

			<div class="oomt-suite-layout">
				<div class="oomt-tabs-nav" role="tablist" aria-label="<?php echo esc_attr__( 'Oriole One Master Tools', 'oriole-one-master-tools' ); ?>">
					<?php $is_first = true; ?>
					<?php foreach ( $enabled_modules as $key => $module ) : ?>
						<button
							type="button"
							class="oomt-tab-btn <?php echo $is_first ? 'is-active' : ''; ?>"
							data-tab="<?php echo esc_attr( $key ); ?>"
							data-search="<?php echo esc_attr( strtolower( $tab_labels[ $key ] . ' ' . $tab_meta[ $key ] ) ); ?>"
							role="tab"
							id="<?php echo esc_attr( $tools_instance_id . '-tab-' . $key ); ?>"
							data-oomt-id="oomt-tab-<?php echo esc_attr( $key ); ?>"
							aria-controls="<?php echo esc_attr( $tools_instance_id . '-panel-' . $key ); ?>"
							aria-selected="<?php echo $is_first ? 'true' : 'false'; ?>"
							tabindex="<?php echo $is_first ? '0' : '-1'; ?>"
						>
							<span class="oomt-tab-btn-title"><?php echo esc_html( $tab_labels[ $key ] ); ?></span>
							<span class="oomt-tab-btn-meta"><?php echo esc_html( $tab_meta[ $key ] ); ?></span>
						</button>
						<?php $is_first = false; ?>
					<?php endforeach; ?>
				</div>

				<div class="oomt-tab-panels">
					<div class="oomt-tab-empty" hidden>
						<p><?php esc_html_e( 'No matching tools found. Try a different keyword.', 'oriole-one-master-tools' ); ?></p>
					</div>
					<?php $is_first = true; ?>
					<?php foreach ( $enabled_modules as $key => $module ) : ?>
						<div class="oomt-tab-panel <?php echo $is_first ? 'is-active' : ''; ?>" data-panel="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $tools_instance_id . '-panel-' . $key ); ?>" data-oomt-id="oomt-panel-<?php echo esc_attr( $key ); ?>" role="tabpanel" aria-labelledby="<?php echo esc_attr( $tools_instance_id . '-tab-' . $key ); ?>" <?php echo $is_first ? '' : 'hidden'; ?>>
							<?php echo $module->render_panel( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Bundled internal renderers escape dynamic values at their output contexts. ?>
						</div>
						<?php $is_first = false; ?>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
