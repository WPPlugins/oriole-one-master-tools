<?php
/**
 * Admin menu and dashboard UI.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Admin {

	/**
	 * Settings manager.
	 *
	 * @var OOMT_Admin_Settings
	 */
	private $settings;

	/**
	 * Get the admin tab registry with translated labels.
	 *
	 * @return array
	 */
	private function get_tabs(): array {
		return array(
			'dashboard' => __( 'Dashboard',      'oriole-one-master-tools' ),
			'morse'     => __( 'Morse Converter', 'oriole-one-master-tools' ),
			'subnet'    => __( 'IP Subnet',       'oriole-one-master-tools' ),
			'cleaner'   => __( 'Text Cleaner',    'oriole-one-master-tools' ),
			'hash'      => __( 'Hash Generator',  'oriole-one-master-tools' ),
			'dns'       => __( 'DNS Lookup',      'oriole-one-master-tools' ),
			'text_compare' => __( 'Text Compare', 'oriole-one-master-tools' ),
			'password'  => __( 'Password Generator', 'oriole-one-master-tools' ),
			'public_ip' => __( 'What Is My Public IP', 'oriole-one-master-tools' ),
			'ip_lookup' => __( 'IP Lookup', 'oriole-one-master-tools' ),
			'settings'  => __( 'Settings',        'oriole-one-master-tools' ),
		);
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
	}

	/**
	 * Register the top-level admin page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_menu_page(
			__( 'Oriole One Master Tools', 'oriole-one-master-tools' ),
			__( 'Oriole One Master Tools', 'oriole-one-master-tools' ),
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
				'resetConfirm' => __( 'Reset all plugin settings to their defaults?', 'oriole-one-master-tools' ),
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
				'content' => '<p>' . esc_html__( 'Use these tabs to enable modules, tune defaults, and control performance-related settings.', 'oriole-one-master-tools' ) . '</p>',
			)
		);

		$screen->add_help_tab(
			array(
				'id'      => 'oomt_shortcodes',
				'title'   => __( 'Shortcodes', 'oriole-one-master-tools' ),
				'content' => '<p>' . esc_html__( 'Available shortcodes: [oomt_morse], [oomt_subnet], [oomt_subnet_divider], [oomt_clean], [oomt_hash], [oomt_dns], [oomt_text_compare], [oomt_password_generator], [oomt_public_ip], [oomt_ip_lookup], and [oomt_tools].', 'oriole-one-master-tools' ) . '</p>',
			)
		);

		$screen->set_help_sidebar( '<p><strong>' . esc_html__( 'Need help?', 'oriole-one-master-tools' ) . '</strong></p><p>' . esc_html__( 'Save settings per tab and test them on the front end using the listed shortcodes.', 'oriole-one-master-tools' ) . '</p>' );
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
			<h1><?php esc_html_e( 'Oriole One Master Tools', 'oriole-one-master-tools' ); ?></h1>
			<p class="oomt-admin-lead"><?php esc_html_e( 'Manage your utility modules, front-end behavior, and performance settings from one place.', 'oriole-one-master-tools' ); ?></p>

			<?php settings_errors( 'oomt_messages' ); ?>

			<?php $reset_notice = filter_input( INPUT_GET, 'oomt_reset', FILTER_SANITIZE_NUMBER_INT ); ?>
			<?php if ( '1' === (string) $reset_notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings reset to defaults.', 'oriole-one-master-tools' ); ?></p></div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper wp-clearfix" aria-label="<?php echo esc_attr__( 'OOMT admin tabs', 'oriole-one-master-tools' ); ?>">
				<?php foreach ( $this->get_tabs() as $tab_key => $tab_label ) : ?>
					<?php $url = add_query_arg( array( 'page' => 'oomt-dashboard', 'tab' => $tab_key ), admin_url( 'admin.php' ) ); ?>
					<a href="<?php echo esc_url( $url ); ?>" class="nav-tab <?php echo esc_attr( $current_tab === $tab_key ? 'nav-tab-active' : '' ); ?>">
						<?php echo esc_html( $tab_label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="oomt-admin-panel">
				<?php include $view_file; ?>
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
