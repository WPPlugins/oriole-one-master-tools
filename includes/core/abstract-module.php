<?php
/**
 * Abstract base class shared by all OOMT modules.
 *
 * Provides the constructor, the is_enabled() check, shortcode registration,
 * and the standalone shortcode renderer.  Each concrete module only needs to
 * implement the three abstract identity methods and render_panel().
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class OOMT_Module_Base {

	/**
	 * Assets manager.
	 *
	 * @var OOMT_Assets
	 */
	protected $assets;

	/**
	 * Security manager.
	 *
	 * @var OOMT_Security
	 */
	protected $security;

	/**
	 * Constructor.
	 *
	 * @param OOMT_Assets   $assets   Assets instance.
	 * @param OOMT_Security $security Security instance.
	 */
	public function __construct( OOMT_Assets $assets, OOMT_Security $security ) {
		$this->assets   = $assets;
		$this->security = $security;
	}

	/**
	 * Return the module's settings key prefix (e.g. 'morse', 'subnet').
	 * Used to resolve the `{key}_enabled` option.
	 *
	 * @return string
	 */
	abstract protected function get_module_key(): string;

	/**
	 * Return the WordPress shortcode tag for this module (e.g. 'oomt_morse').
	 *
	 * @return string
	 */
	abstract protected function get_shortcode_tag(): string;

	/**
	 * Return the user-facing message rendered when the module is disabled.
	 *
	 * @return string
	 */
	abstract protected function get_disabled_message(): string;

	/**
	 * Render the full module HTML panel.
	 *
	 * @param bool $embedded Whether rendered inside the combined tabbed shortcode.
	 * @return string
	 */
	abstract public function render_panel( $embedded = false );

	/**
	 * Determine whether the module is enabled by the site administrator.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return ! class_exists( 'OOMT_Admin_Settings' )
			|| (bool) OOMT_Admin_Settings::get_setting( $this->get_module_key() . '_enabled', 1 );
	}

	/**
	 * Register this module's shortcode with WordPress.
	 *
	 * @return void
	 */
	public function register_shortcodes() {
		add_shortcode( $this->get_shortcode_tag(), array( $this, 'render_shortcode' ) );
	}

	/**
	 * Shortcode callback — renders the standalone panel when the module is active.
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
	 * Render the shared front-end nonce with an instance-scoped element ID.
	 *
	 * The nonce action and field name are public request-contract values. Only
	 * the DOM ID varies so multiple shortcode forms remain valid in one page.
	 *
	 * @param string $instance_id Shortcode instance identifier.
	 * @return void
	 */
	protected function render_front_nonce_field( $instance_id ) {
		?>
		<input type="hidden" id="<?php echo esc_attr( $instance_id . '-nonce' ); ?>" name="oomt_front_nonce" value="<?php echo esc_attr( wp_create_nonce( 'oomt_nonce' ) ); ?>" data-oomt-id="oomt_front_nonce" />
		<?php
		wp_referer_field();
	}
}
