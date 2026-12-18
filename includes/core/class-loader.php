<?php
/**
 * Main loader.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin loader class.
 */
class OOMT_Loader {

	/**
	 * Singleton instance.
	 *
	 * @var OOMT_Loader|null
	 */
	private static $instance = null;

	/**
	 * Whether the class-map autoloader has been registered.
	 *
	 * @var bool
	 */
	private static $autoloader_registered = false;

	/**
	 * Static class map for on-demand file loading.
	 *
	 * @var array<string, string>
	 */
	private static $class_map = array(
		'OOMT_Options'                   => 'includes/core/class-options.php',
		'OOMT_Module_Base'               => 'includes/core/abstract-module.php',
		'OOMT_Assets'                    => 'includes/core/class-assets.php',
		'OOMT_Ajax'                      => 'includes/core/class-ajax.php',
		'OOMT_Security'                  => 'includes/core/class-security.php',
		'OOMT_Upgrader'                  => 'includes/core/class-upgrader.php',
		'OOMT_Admin_Settings'            => 'includes/admin/class-settings.php',
		'OOMT_Admin'                     => 'includes/admin/class-admin.php',
		'OOMT_Morse_Module'              => 'includes/modules/morse/class-morse.php',
		'OOMT_Subnet_Module'             => 'includes/modules/subnet/class-subnet.php',
		'OOMT_Subnet_Divider_Module'     => 'includes/modules/subnet-divider/class-subnet-divider.php',
		'OOMT_Subnet_Ajax'               => 'includes/modules/subnet/ajax-subnet.php',
		'OOMT_Cleaner_Module'            => 'includes/modules/cleaner/class-cleaner.php',
		'OOMT_Hash_Module'               => 'includes/modules/hash/class-hash.php',
		'OOMT_Hash_Ajax'                 => 'includes/modules/hash/ajax-hash.php',
		'OOMT_DNS_Module'                => 'includes/modules/dns/class-dns.php',
		'OOMT_DNS_Ajax'                  => 'includes/modules/dns/ajax-dns.php',
		'OOMT_Text_Compare_Module'       => 'includes/modules/text-compare/class-text-compare.php',
		'OOMT_Text_Compare_Ajax'         => 'includes/modules/text-compare/ajax-text-compare.php',
		'OOMT_Password_Generator_Module' => 'includes/modules/password-generator/class-password-generator.php',
		'OOMT_Password_Generator_Ajax'   => 'includes/modules/password-generator/ajax-password-generator.php',
		'OOMT_Public_IP_Module'          => 'includes/modules/public-ip/class-public-ip.php',
		'OOMT_Public_IP_Ajax'            => 'includes/modules/public-ip/ajax-public-ip.php',
		'OOMT_IP_Lookup_Module'          => 'includes/modules/ip-lookup/class-ip-lookup.php',
		'OOMT_IP_Lookup_Ajax'            => 'includes/modules/ip-lookup/ajax-ip-lookup.php',
	);

	/**
	 * Ordered module definitions (key => class name + shortcode tag).
	 *
	 * @var array<string, array{class: string, shortcode: string}>
	 */
	private static $module_definitions = array(
		'morse'          => array(
			'class'     => 'OOMT_Morse_Module',
			'shortcode' => 'oomt_morse',
		),
		'subnet'         => array(
			'class'     => 'OOMT_Subnet_Module',
			'shortcode' => 'oomt_subnet',
		),
		'subnet_divider' => array(
			'class'     => 'OOMT_Subnet_Divider_Module',
			'shortcode' => 'oomt_subnet_divider',
		),
		'cleaner'        => array(
			'class'     => 'OOMT_Cleaner_Module',
			'shortcode' => 'oomt_clean',
		),
		'hash'           => array(
			'class'     => 'OOMT_Hash_Module',
			'shortcode' => 'oomt_hash',
		),
		'dns'            => array(
			'class'     => 'OOMT_DNS_Module',
			'shortcode' => 'oomt_dns',
		),
		'text_compare'   => array(
			'class'     => 'OOMT_Text_Compare_Module',
			'shortcode' => 'oomt_text_compare',
		),
		'password'       => array(
			'class'     => 'OOMT_Password_Generator_Module',
			'shortcode' => 'oomt_password_generator',
		),
		'public_ip'      => array(
			'class'     => 'OOMT_Public_IP_Module',
			'shortcode' => 'oomt_public_ip',
		),
		'ip_lookup'      => array(
			'class'     => 'OOMT_IP_Lookup_Module',
			'shortcode' => 'oomt_ip_lookup',
		),
	);

	/**
	 * Assets manager.
	 *
	 * @var OOMT_Assets
	 */
	private $assets;

	/**
	 * Security manager (lazy-instantiated).
	 *
	 * @var OOMT_Security|null
	 */
	private $security = null;

	/**
	 * Instantiated module registry.
	 *
	 * @var array<string, OOMT_Module_Base>
	 */
	private $modules = array();

	/**
	 * Admin dashboard manager.
	 *
	 * @var OOMT_Admin|null
	 */
	private $admin = null;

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
	 * Autoload plugin classes from the static class map.
	 *
	 * @param string $class_name Class name to load.
	 * @return void
	 */
	public static function autoload( $class_name ) {
		if ( isset( self::$class_map[ $class_name ] ) ) {
			require_once OOMT_PATH . self::$class_map[ $class_name ];
		}
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->register_autoloader();

		$this->assets = OOMT_Assets::get_instance();

		if ( wp_doing_ajax() ) {
			$this->register_ajax_dispatchers();
		}

		if ( is_admin() && ! wp_doing_ajax() ) {
			OOMT_Upgrader::init();
			$settings    = new OOMT_Admin_Settings();
			$this->admin = new OOMT_Admin( $this->assets, $settings );
		}

		add_action( 'init', array( $this, 'register_shortcodes' ) );
		add_action( 'add_option_oomt_settings', array( __CLASS__, 'invalidate_settings_cache' ) );
		add_action( 'update_option_oomt_settings', array( __CLASS__, 'invalidate_settings_cache' ) );
		add_action( 'delete_option_oomt_settings', array( __CLASS__, 'invalidate_settings_cache' ) );
	}

	/**
	 * Register the static class-map autoloader once.
	 *
	 * @return void
	 */
	private function register_autoloader() {
		if ( self::$autoloader_registered ) {
			return;
		}

		spl_autoload_register( array( __CLASS__, 'autoload' ) );
		self::$autoloader_registered = true;
	}

	/**
	 * Clear the in-request settings cache when the option changes.
	 *
	 * @return void
	 */
	public static function invalidate_settings_cache() {
		if ( class_exists( 'OOMT_Options', false ) ) {
			OOMT_Options::clear_cache();
		}

		if ( class_exists( 'OOMT_Admin_Settings', false ) ) {
			OOMT_Admin_Settings::clear_cache();
		}
	}

	/**
	 * Lazily instantiate the shared security helper.
	 *
	 * @return OOMT_Security
	 */
	private function get_security() {
		if ( null === $this->security ) {
			$this->security = new OOMT_Security();
		}

		return $this->security;
	}

	/**
	 * Lazily instantiate and return a module by key.
	 *
	 * @param string $key Module registry key.
	 * @return OOMT_Module_Base|null
	 */
	private function get_module( $key ) {
		if ( isset( $this->modules[ $key ] ) ) {
			return $this->modules[ $key ];
		}

		if ( ! isset( self::$module_definitions[ $key ] ) ) {
			return null;
		}

		$class_name = self::$module_definitions[ $key ]['class'];

		if ( 'subnet_divider' === $key ) {
			$subnet_module         = $this->get_module( 'subnet' );
			$this->modules[ $key ] = new $class_name( $this->assets, $this->get_security(), $subnet_module );
		} else {
			$this->modules[ $key ] = new $class_name( $this->assets, $this->get_security() );
		}

		return $this->modules[ $key ];
	}

	/**
	 * Register lightweight AJAX dispatchers that load only the invoked handler.
	 *
	 * @return void
	 */
	private function register_ajax_dispatchers() {
		$dispatch_map = array(
			'oomt_action'               => array(
				'type' => 'central',
			),
			'oomt_subnet_calculate'     => array(
				'class'  => 'OOMT_Subnet_Ajax',
				'module' => 'subnet',
				'method' => 'handle_request',
			),
			'oomt_subnet_divide'        => array(
				'class'  => 'OOMT_Subnet_Ajax',
				'module' => 'subnet',
				'method' => 'handle_divide',
			),
			'oomt_hash_generate'        => array(
				'class'  => 'OOMT_Hash_Ajax',
				'module' => 'hash',
				'method' => 'handle_request',
			),
			'oomt_dns_lookup'           => array(
				'class'  => 'OOMT_DNS_Ajax',
				'module' => 'dns',
				'method' => 'handle_request',
			),
			'oomt_text_compare_compare' => array(
				'class'  => 'OOMT_Text_Compare_Ajax',
				'module' => 'text_compare',
				'method' => 'handle_request',
			),
			'oomt_password_generate'    => array(
				'class'  => 'OOMT_Password_Generator_Ajax',
				'module' => 'password',
				'method' => 'handle_request',
			),
			'oomt_public_ip_fetch'      => array(
				'class'  => 'OOMT_Public_IP_Ajax',
				'module' => 'public_ip',
				'method' => 'handle_request',
			),
			'oomt_ip_lookup'            => array(
				'class'  => 'OOMT_IP_Lookup_Ajax',
				'module' => 'ip_lookup',
				'method' => 'handle_request',
			),
		);

		foreach ( $dispatch_map as $action => $spec ) {
			$callback = function () use ( $spec ) {
				if ( isset( $spec['type'] ) && 'central' === $spec['type'] ) {
					$central_modules = array(
						'morse'   => $this->get_module( 'morse' ),
						'cleaner' => $this->get_module( 'cleaner' ),
					);
					$router          = new OOMT_Ajax( $central_modules, $this->get_security(), false );
					$router->handle_request();
					return;
				}

				$handler_class = $spec['class'];
				$method        = $spec['method'];
				$handler       = new $handler_class( $this->get_module( $spec['module'] ), $this->get_security(), false );
				$handler->$method();
			};

			add_action( 'wp_ajax_' . $action, $callback );
			add_action( 'wp_ajax_nopriv_' . $action, $callback );
		}
	}

	/**
	 * Register all shortcode entry points without eagerly loading module classes.
	 *
	 * @return void
	 */
	public function register_shortcodes() {
		foreach ( self::$module_definitions as $key => $definition ) {
			add_shortcode(
				$definition['shortcode'],
				function () use ( $key ) {
					$module = $this->get_module( $key );
					return $module ? $module->render_shortcode() : '';
				}
			);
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

		foreach ( array_keys( self::$module_definitions ) as $key ) {
			$module = $this->get_module( $key );
			if ( $module && ( ! method_exists( $module, 'is_enabled' ) || $module->is_enabled() ) ) {
				$enabled_modules[ $key ] = $module;
			}
		}

		if ( empty( $enabled_modules ) ) {
			return '<p>' . esc_html__( 'All tools are currently disabled by the site administrator.', 'oriole-one-master-tools' ) . '</p>';
		}

		$this->assets->enqueue_assets();
		$is_dark           = (bool) OOMT_Options::get_setting( 'global_dark_mode', 0 );
		$theme_class       = $is_dark ? ' oomt-theme-dark' : '';
		$tools_instance_id = wp_unique_id( 'oomt-tools-' );

		$tab_meta = array(
			'morse'          => __( 'Encoding & communication', 'oriole-one-master-tools' ),
			'subnet'         => __( 'Networking & IP planning', 'oriole-one-master-tools' ),
			'subnet_divider' => __( 'Network segmentation', 'oriole-one-master-tools' ),
			'cleaner'        => __( 'Content cleanup', 'oriole-one-master-tools' ),
			'hash'           => __( 'Checksums & integrity', 'oriole-one-master-tools' ),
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
					<button type="button" class="oomt-theme-toggle" data-oomt-theme-toggle="1" data-tooltip="<?php echo esc_attr__( 'Toggle light and dark appearance', 'oriole-one-master-tools' ); ?>" aria-pressed="<?php echo $is_dark ? 'true' : 'false'; ?>">
						<?php echo esc_html( $is_dark ? __( 'Light mode', 'oriole-one-master-tools' ) : __( 'Dark mode', 'oriole-one-master-tools' ) ); ?>
					</button>
				</div>
			</div>

			<div class="oomt-suite-layout">
				<div class="oomt-tabs-nav" role="tablist" aria-label="<?php echo esc_attr__( 'OrioleOne Master Tools', 'oriole-one-master-tools' ); ?>">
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
