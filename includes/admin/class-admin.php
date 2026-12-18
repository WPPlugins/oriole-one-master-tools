<?php
/**
 * Admin menu and dashboard UI.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menu and dashboard UI class.
 */
class OOMT_Admin {

	/**
	 * Settings manager.
	 *
	 * @var OOMT_Admin_Settings
	 */
	private $settings;

	/**
	 * Get grouped admin navigation items with translated labels and module keys.
	 *
	 * @return array
	 */
	private function get_tab_groups(): array {
		return array(
			array(
				'heading' => __( 'Overview', 'oriole-one-master-tools' ),
				'items'   => array(
					'dashboard' => array(
						'label'       => __( 'Dashboard', 'oriole-one-master-tools' ),
						'setting_key' => '',
					),
				),
			),
			array(
				'heading' => __( 'Network & IP', 'oriole-one-master-tools' ),
				'items'   => array(
					'subnet'    => array(
						'label'       => __( 'IP Subnet', 'oriole-one-master-tools' ),
						'setting_key' => 'subnet_enabled',
					),
					'dns'       => array(
						'label'       => __( 'DNS Lookup', 'oriole-one-master-tools' ),
						'setting_key' => 'dns_enabled',
					),
					'public_ip' => array(
						'label'       => __( 'Public IP', 'oriole-one-master-tools' ),
						'setting_key' => 'public_ip_enabled',
					),
					'ip_lookup' => array(
						'label'       => __( 'IP Lookup', 'oriole-one-master-tools' ),
						'setting_key' => 'ip_lookup_enabled',
					),
				),
			),
			array(
				'heading' => __( 'Text & Security', 'oriole-one-master-tools' ),
				'items'   => array(
					'morse'        => array(
						'label'       => __( 'Morse Converter', 'oriole-one-master-tools' ),
						'setting_key' => 'morse_enabled',
					),
					'cleaner'      => array(
						'label'       => __( 'Text Cleaner', 'oriole-one-master-tools' ),
						'setting_key' => 'cleaner_enabled',
					),
					'text_compare' => array(
						'label'       => __( 'Text Compare', 'oriole-one-master-tools' ),
						'setting_key' => 'text_compare_enabled',
					),
					'hash'         => array(
						'label'       => __( 'Hash Generator', 'oriole-one-master-tools' ),
						'setting_key' => 'hash_enabled',
					),
					'password'     => array(
						'label'       => __( 'Password Generator', 'oriole-one-master-tools' ),
						'setting_key' => 'password_generator_enabled',
					),
				),
			),
			array(
				'heading' => __( 'General', 'oriole-one-master-tools' ),
				'items'   => array(
					'settings' => array(
						'label'       => __( 'Global Settings', 'oriole-one-master-tools' ),
						'setting_key' => '',
					),
				),
			),
		);
	}

	/**
	 * Get flat admin tab registry derived from grouped navigation.
	 *
	 * @return array
	 */
	private function get_tabs(): array {
		$tabs = array();

		foreach ( $this->get_tab_groups() as $group ) {
			foreach ( $group['items'] as $tab_key => $item ) {
				$tabs[ $tab_key ] = $item['label'];
			}
		}

		return $tabs;
	}

	/**
	 * Constructor.
	 *
	 * @param OOMT_Assets         $assets   Assets manager.
	 * @param OOMT_Admin_Settings $settings Settings manager.
	 */
	public function __construct( $assets, $settings ) {
		$this->settings = $settings;

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'load-toplevel_page_oomt-dashboard', array( $this, 'add_help_tabs' ) );
		add_action( 'admin_post_oomt_reset_settings', array( $this, 'handle_reset_settings' ) );
		add_action( 'admin_init', array( $this, 'add_privacy_policy_content' ) );
		add_filter( 'plugin_action_links_' . OOMT_BASENAME, array( $this, 'add_plugin_action_links' ) );
	}

	/**
	 * Add a quick Settings link on the WordPress Plugins screen.
	 *
	 * @param array $links Existing plugin action links.
	 * @return array
	 */
	public function add_plugin_action_links( $links ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $links;
		}

		$settings_url  = add_query_arg(
			array(
				'page' => 'oomt-dashboard',
			),
			admin_url( 'admin.php' )
		);
		$settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'oriole-one-master-tools' ) . '</a>';

		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Register suggested privacy policy guidance in Tools -> Privacy.
	 *
	 * @return void
	 */
	public function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content  = '<p>' . esc_html__( 'OrioleOne Master Tools processes text, subnet, hash, password, and DNS tool inputs only for the active request and does not store submitted inputs or generated outputs.', 'oriole-one-master-tools' ) . '</p>';
		$content .= '<p>' . esc_html__( 'When a visitor uses the Public IP or IP Lookup tools, the validated public IP address is sent to the external lookup provider ipwho.is (and ipapi.co as a fallback) to retrieve approximate geolocation and network metadata. Lookup responses are not stored by the plugin.', 'oriole-one-master-tools' ) . '</p>';
		$content .= '<p>' . esc_html__( 'To protect public tool endpoints from abuse, the plugin stores short-lived rate-limit counters in WordPress transients using a keyed one-way HMAC identifier derived from the visitor IP address and site salt rather than the raw IP address.', 'oriole-one-master-tools' ) . '</p>';

		wp_add_privacy_policy_content(
			__( 'OrioleOne Master Tools', 'oriole-one-master-tools' ),
			wp_kses_post( $content )
		);
	}

	/**
	 * Register the top-level admin page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_menu_page(
			__( 'OrioleOne Master Tools', 'oriole-one-master-tools' ),
			__( 'OrioleOne Master Tools', 'oriole-one-master-tools' ),
			'manage_options',
			'oomt-dashboard',
			array( $this, 'render_page' ),
			'dashicons-admin-tools',
			58
		);
	}

	/**
	 * Enqueue admin-only assets.
	 *
	 * @param string $hook_suffix Current admin hook.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_oomt-dashboard' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'oomt-admin',
			OOMT_URL . 'assets/css/oomt-admin.css',
			array(),
			OOMT_VERSION
		);

		wp_enqueue_script(
			'oomt-admin',
			OOMT_URL . 'assets/js/oomt-admin.js',
			array(),
			OOMT_VERSION,
			true
		);

		wp_localize_script(
			'oomt-admin',
			'OOMTAdminData',
			array(
				'resetConfirm'   => __( 'Reset all plugin settings to their defaults?', 'oriole-one-master-tools' ),
				'copyLabel'      => __( 'Copied!', 'oriole-one-master-tools' ),
				'copyText'       => __( 'Copy', 'oriole-one-master-tools' ),
				'copyFailedText' => __( 'Copy failed', 'oriole-one-master-tools' ),
			)
		);
	}

	/**
	 * Add contextual help tabs.
	 *
	 * @return void
	 */
	public function add_help_tabs() {
		$screen = get_current_screen();

		if ( ! $screen || 'toplevel_page_oomt-dashboard' !== $screen->id ) {
			return;
		}

		$screen->add_help_tab(
			array(
				'id'      => 'oomt_overview',
				'title'   => __( 'Overview', 'oriole-one-master-tools' ),
				'content' => '<p>' . esc_html__( 'Use the sidebar sections to enable modules, tune defaults, and control performance-related settings.', 'oriole-one-master-tools' ) . '</p>',
			)
		);

		$screen->add_help_tab(
			array(
				'id'      => 'oomt_shortcodes',
				'title'   => __( 'Shortcodes', 'oriole-one-master-tools' ),
				'content' => '<p>' . esc_html__( 'Available shortcodes: [oomt_morse], [oomt_subnet], [oomt_subnet_divider], [oomt_clean], [oomt_hash], [oomt_dns], [oomt_text_compare], [oomt_password_generator], [oomt_public_ip], [oomt_ip_lookup], and [oomt_tools].', 'oriole-one-master-tools' ) . '</p>',
			)
		);

		$screen->set_help_sidebar( '<p><strong>' . esc_html__( 'Need help?', 'oriole-one-master-tools' ) . '</strong></p><p>' . esc_html__( 'Save settings per section and test them on the front end using the listed shortcodes.', 'oriole-one-master-tools' ) . '</p>' );
	}

	/**
	 * Handle settings reset.
	 *
	 * @return void
	 */
	public function handle_reset_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'oriole-one-master-tools' ) );
		}

		check_admin_referer( 'oomt_reset_settings' );
		delete_option( OOMT_Admin_Settings::OPTION_KEY );

		$redirect = add_query_arg(
			array(
				'page'       => 'oomt-dashboard',
				'tab'        => 'settings',
				'oomt_reset' => '1',
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Render the main admin page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'oriole-one-master-tools' ) );
		}

		$current_tab = $this->get_current_tab();
		$view_tab    = 'text_compare' === $current_tab ? 'text_diff' : $current_tab;
		$view_file   = OOMT_PATH . 'includes/admin/views/' . $view_tab . '.php';

		if ( ! file_exists( $view_file ) ) {
			$view_file = OOMT_PATH . 'includes/admin/views/dashboard.php';
		}
		?>
		<div class="wrap oomt-admin-wrap">
			<h1><?php esc_html_e( 'OrioleOne Master Tools', 'oriole-one-master-tools' ); ?></h1>
			<p class="oomt-admin-lead"><?php esc_html_e( 'Manage your utility modules, front-end behavior, and performance settings from one place.', 'oriole-one-master-tools' ); ?></p>

			<?php settings_errors( 'oomt_messages' ); ?>

			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect notice flag after verified admin-post reset.
			$reset_notice = isset( $_GET['oomt_reset'] ) ? sanitize_key( wp_unslash( $_GET['oomt_reset'] ) ) : '';
			?>
			<?php if ( '1' === $reset_notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings reset to defaults.', 'oriole-one-master-tools' ); ?></p></div>
			<?php endif; ?>

			<div class="oomt-admin-layout">
				<nav class="oomt-admin-sidebar" aria-label="<?php echo esc_attr__( 'OrioleOne Master Tools navigation', 'oriole-one-master-tools' ); ?>">
					<?php foreach ( $this->get_tab_groups() as $group ) : ?>
						<div class="oomt-admin-nav-group">
							<span class="oomt-admin-nav-heading"><?php echo esc_html( $group['heading'] ); ?></span>
							<ul class="oomt-admin-nav-list">
								<?php foreach ( $group['items'] as $tab_key => $item ) : ?>
									<?php
									$url        = add_query_arg(
										array(
											'page' => 'oomt-dashboard',
											'tab'  => $tab_key,
										),
										admin_url( 'admin.php' )
									);
									$is_active  = $current_tab === $tab_key;
									$has_status = '' !== $item['setting_key'];
									$is_enabled = $has_status ? (bool) OOMT_Admin_Settings::get_setting( $item['setting_key'], 1 ) : false;
									?>
									<li>
										<a href="<?php echo esc_url( $url ); ?>" class="oomt-admin-nav-link<?php echo $is_active ? ' is-active' : ''; ?>"<?php echo $is_active ? ' aria-current="page"' : ''; ?>>
											<span class="oomt-admin-nav-label"><?php echo esc_html( $item['label'] ); ?></span>
											<?php if ( $has_status ) : ?>
												<span class="oomt-admin-nav-dot <?php echo esc_attr( $is_enabled ? 'is-enabled' : 'is-disabled' ); ?>" aria-hidden="true" title="<?php echo esc_attr( $is_enabled ? __( 'Enabled', 'oriole-one-master-tools' ) : __( 'Disabled', 'oriole-one-master-tools' ) ); ?>"></span>
												<span class="screen-reader-text"><?php echo esc_html( $is_enabled ? __( '(Enabled)', 'oriole-one-master-tools' ) : __( '(Disabled)', 'oriole-one-master-tools' ) ); ?></span>
											<?php endif; ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endforeach; ?>
				</nav>

				<div class="oomt-admin-panel">
					<?php include $view_file; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get the active tab.
	 *
	 * @return string
	 */
	private function get_current_tab() {
		// Read-only admin tab routing; nonce not required for simple tab navigation.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is read-only tab selection, not a form submission.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard';

		return array_key_exists( $tab, $this->get_tabs() ) ? $tab : 'dashboard';
	}
}
