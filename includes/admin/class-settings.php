<?php
/**
 * Admin settings registration.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OOMT_Admin_Settings {

	/**
	 * Option key used for all plugin settings.
	 */
	const OPTION_KEY = 'oomt_settings';

	/**
	 * Request-level cache for get_options().
	 *
	 * @var array|null
	 */
	private static $options_cache = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Get default settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'morse_enabled'                => 1,
			'morse_default_mode'           => 'text_to_morse',
			'morse_live_preview'           => 1,
			'subnet_enabled'               => 1,
			'subnet_show_binary'           => 1,
			'subnet_show_advanced'         => 0,
			'cleaner_enabled'              => 1,
			'cleaner_remove_html'          => 1,
			'cleaner_remove_inline_css'    => 1,
			'cleaner_normalize_whitespace' => 1,
			'cleaner_special_chars'        => 1,
			'hash_enabled'                 => 1,
			'hash_default_type'            => 'sha256',
			'dns_enabled'                  => 1,
			'dns_default_type'             => 'A',
			'global_dark_mode'             => 0,
			'global_enable_ajax'           => 1,
			'global_conditional_assets'    => 1,
		);
	}

	/**
	 * Get all saved settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get_options() {
		if ( null === self::$options_cache ) {
			$saved = get_option( self::OPTION_KEY, array() );

			if ( ! is_array( $saved ) ) {
				$saved = array();
			}

			self::$options_cache = wp_parse_args( $saved, self::get_defaults() );
		}

		return self::$options_cache;
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get_setting( $key, $default = null ) {
		$options = self::get_options();

		if ( array_key_exists( $key, $options ) ) {
			return $options[ $key ];
		}

		return $default;
	}

	/**
	 * Register settings sections and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'oomt_settings_group',
			self::OPTION_KEY,
			array( $this, 'sanitize_settings' )
		);

		add_settings_section(
			'oomt_morse_section',
			__( 'Morse Tool Options', 'oriole-one-master-tools' ),
			array( $this, 'render_section_intro' ),
			'oomt-dashboard-morse'
		);

		add_settings_field(
			'morse_enabled',
			__( 'Enable module', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-morse',
			'oomt_morse_section',
			array(
				'key'         => 'morse_enabled',
				'label'       => __( 'Make the Morse shortcode available on the front end.', 'oriole-one-master-tools' ),
				'description' => __( 'Disable this to hide the converter output while keeping the plugin active.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_field(
			'morse_default_mode',
			__( 'Default conversion mode', 'oriole-one-master-tools' ),
			array( $this, 'render_select_field' ),
			'oomt-dashboard-morse',
			'oomt_morse_section',
			array(
				'key'         => 'morse_default_mode',
				'options'     => array(
					'text_to_morse' => __( 'Text to Morse', 'oriole-one-master-tools' ),
					'morse_to_text' => __( 'Morse to Text', 'oriole-one-master-tools' ),
				),
				'description' => __( 'Choose the default direction shown to visitors.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_field(
			'morse_live_preview',
			__( 'Live preview', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-morse',
			'oomt_morse_section',
			array(
				'key'         => 'morse_live_preview',
				'label'       => __( 'Show the live preview panel by default.', 'oriole-one-master-tools' ),
				'description' => __( 'Useful for quick feedback while typing.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_section(
			'oomt_subnet_section',
			__( 'Subnet Calculator Options', 'oriole-one-master-tools' ),
			array( $this, 'render_section_intro' ),
			'oomt-dashboard-subnet'
		);

		add_settings_field(
			'subnet_enabled',
			__( 'Enable module', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-subnet',
			'oomt_subnet_section',
			array(
				'key'         => 'subnet_enabled',
				'label'       => __( 'Enable the subnet calculator shortcode output.', 'oriole-one-master-tools' ),
				'description' => __( 'Turn this off if you only want other tools active.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_field(
			'subnet_show_binary',
			__( 'Binary explanation', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-subnet',
			'oomt_subnet_section',
			array(
				'key'         => 'subnet_show_binary',
				'label'       => __( 'Show the bit-level explanation by default.', 'oriole-one-master-tools' ),
				'description' => __( 'Visitors can still control the explanation checkbox on the tool.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_field(
			'subnet_show_advanced',
			__( 'Advanced details', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-subnet',
			'oomt_subnet_section',
			array(
				'key'         => 'subnet_show_advanced',
				'label'       => __( 'Include advanced subnet details in results.', 'oriole-one-master-tools' ),
				'description' => __( 'Adds CIDR bits, total addresses, and wildcard mask info.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_section(
			'oomt_cleaner_section',
			__( 'Text Cleaner Options', 'oriole-one-master-tools' ),
			array( $this, 'render_section_intro' ),
			'oomt-dashboard-cleaner'
		);

		add_settings_field(
			'cleaner_enabled',
			__( 'Enable module', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-cleaner',
			'oomt_cleaner_section',
			array(
				'key'         => 'cleaner_enabled',
				'label'       => __( 'Enable the text cleaner shortcode output.', 'oriole-one-master-tools' ),
				'description' => __( 'Disable this to hide the cleaner from visitors.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_field(
			'cleaner_remove_html',
			__( 'Remove HTML', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-cleaner',
			'oomt_cleaner_section',
			array(
				'key'         => 'cleaner_remove_html',
				'label'       => __( 'Strip HTML tags by default.', 'oriole-one-master-tools' ),
				'description' => __( 'Recommended for pasted content from webpages or email.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_field(
			'cleaner_remove_inline_css',
			__( 'Remove inline CSS', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-cleaner',
			'oomt_cleaner_section',
			array(
				'key'         => 'cleaner_remove_inline_css',
				'label'       => __( 'Strip style blocks and CSS fragments by default.', 'oriole-one-master-tools' ),
				'description' => __( 'Ideal for cleaning copied newsletter or editor markup.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_field(
			'cleaner_normalize_whitespace',
			__( 'Normalize whitespace', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-cleaner',
			'oomt_cleaner_section',
			array(
				'key'         => 'cleaner_normalize_whitespace',
				'label'       => __( 'Condense repeated spaces and line breaks.', 'oriole-one-master-tools' ),
				'description' => __( 'Keeps output compact and easy to copy.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_field(
			'cleaner_special_chars',
			__( 'Strip special characters', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-cleaner',
			'oomt_cleaner_section',
			array(
				'key'         => 'cleaner_special_chars',
				'label'       => __( 'Remove non-standard characters from text by default.', 'oriole-one-master-tools' ),
				'description' => __( 'Strips any character that is not a letter, number, or common punctuation.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_section(
			'oomt_hash_section',
			__( 'Hash Generator Options', 'oriole-one-master-tools' ),
			array( $this, 'render_section_intro' ),
			'oomt-dashboard-hash'
		);

		add_settings_field(
			'hash_enabled',
			__( 'Enable module', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-hash',
			'oomt_hash_section',
			array(
				'key'         => 'hash_enabled',
				'label'       => __( 'Enable the safe text-only hash generator.', 'oriole-one-master-tools' ),
				'description' => __( 'This module only hashes text and never accepts file uploads.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_field(
			'hash_default_type',
			__( 'Default hash type', 'oriole-one-master-tools' ),
			array( $this, 'render_select_field' ),
			'oomt-dashboard-hash',
			'oomt_hash_section',
			array(
				'key'         => 'hash_default_type',
				'options'     => array(
					'md5'    => __( 'MD5', 'oriole-one-master-tools' ),
					'sha1'   => __( 'SHA1', 'oriole-one-master-tools' ),
					'sha256' => __( 'SHA256', 'oriole-one-master-tools' ),
					'sha512' => __( 'SHA512', 'oriole-one-master-tools' ),
				),
				'description' => __( 'Choose the algorithm shown first in the hash form.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_section(
			'oomt_dns_section',
			__( 'DNS Lookup Options', 'oriole-one-master-tools' ),
			array( $this, 'render_section_intro' ),
			'oomt-dashboard-dns'
		);

		add_settings_field(
			'dns_enabled',
			__( 'Enable module', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-dns',
			'oomt_dns_section',
			array(
				'key'         => 'dns_enabled',
				'label'       => __( 'Enable the safe DNS record lookup tool.', 'oriole-one-master-tools' ),
				'description' => __( 'This lookup only uses public DNS record resolution and performs no network scanning.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_field(
			'dns_default_type',
			__( 'Default DNS record type', 'oriole-one-master-tools' ),
			array( $this, 'render_select_field' ),
			'oomt-dashboard-dns',
			'oomt_dns_section',
			array(
				'key'         => 'dns_default_type',
				'options'     => array(
					'A'     => __( 'A', 'oriole-one-master-tools' ),
					'AAAA'  => __( 'AAAA', 'oriole-one-master-tools' ),
					'MX'    => __( 'MX', 'oriole-one-master-tools' ),
					'TXT'   => __( 'TXT', 'oriole-one-master-tools' ),
					'CNAME' => __( 'CNAME', 'oriole-one-master-tools' ),
				),
				'description' => __( 'Choose the default DNS record type for new lookups.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_section(
			'oomt_global_section',
			__( 'Global Plugin Settings', 'oriole-one-master-tools' ),
			array( $this, 'render_section_intro' ),
			'oomt-dashboard-settings'
		);

		add_settings_field(
			'global_dark_mode',
			__( 'Dark mode', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-settings',
			'oomt_global_section',
			array(
				'key'         => 'global_dark_mode',
				'label'       => __( 'Use the dark tool theme on the front end.', 'oriole-one-master-tools' ),
				'description' => __( 'Applies a darker visual treatment to tool cards.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_field(
			'global_enable_ajax',
			__( 'Enable AJAX', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-settings',
			'oomt_global_section',
			array(
				'key'         => 'global_enable_ajax',
				'label'       => __( 'Allow front-end AJAX requests for live tool responses.', 'oriole-one-master-tools' ),
				'description' => __( 'Disable this if your site needs to temporarily pause tool requests.', 'oriole-one-master-tools' ),
			)
		);

		add_settings_field(
			'global_conditional_assets',
			__( 'Conditional assets', 'oriole-one-master-tools' ),
			array( $this, 'render_checkbox_field' ),
			'oomt-dashboard-settings',
			'oomt_global_section',
			array(
				'key'         => 'global_conditional_assets',
				'label'       => __( 'Load assets only when a shortcode is rendered.', 'oriole-one-master-tools' ),
				'description' => __( 'Recommended for performance and WordPress.org review compliance.', 'oriole-one-master-tools' ),
			)
		);
	}

	/**
	 * Sanitize settings values.
	 *
	 * @param array $input Raw submitted data.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return self::get_options();
		}

		check_admin_referer( 'oomt_settings_group-options' );

		$input  = is_array( $input ) ? $input : array();

		// Start from current persisted values so saving one tab never resets another.
		$output = self::get_options();

		// Map each admin tab to the boolean keys it is responsible for.
		$page_boolean_map = array(
			'morse'    => array( 'morse_enabled', 'morse_live_preview' ),
			'subnet'   => array( 'subnet_enabled', 'subnet_show_binary', 'subnet_show_advanced' ),
			'cleaner'  => array( 'cleaner_enabled', 'cleaner_remove_html', 'cleaner_remove_inline_css', 'cleaner_normalize_whitespace', 'cleaner_special_chars' ),
			'hash'     => array( 'hash_enabled' ),
			'dns'      => array( 'dns_enabled' ),
			'settings' => array( 'global_dark_mode', 'global_enable_ajax', 'global_conditional_assets' ),
		);

		$all_boolean_keys = array_merge( ...array_values( $page_boolean_map ) );

		// Detect which tab submitted the form via the _page sentinel hidden field.
		$page         = isset( $input['_page'] ) ? sanitize_key( wp_unslash( $input['_page'] ) ) : '';
		$active_bools = isset( $page_boolean_map[ $page ] ) ? $page_boolean_map[ $page ] : $all_boolean_keys;

		foreach ( $active_bools as $key ) {
			$output[ $key ] = ! empty( $input[ $key ] ) ? 1 : 0;
		}

		if ( '' === $page || 'morse' === $page ) {
			$mode                     = isset( $input['morse_default_mode'] ) ? sanitize_text_field( wp_unslash( $input['morse_default_mode'] ) ) : $output['morse_default_mode'];
			$output['morse_default_mode'] = in_array( $mode, array( 'text_to_morse', 'morse_to_text' ), true ) ? $mode : $output['morse_default_mode'];
		}

		if ( '' === $page || 'hash' === $page ) {
			$hash_type               = isset( $input['hash_default_type'] ) ? sanitize_text_field( wp_unslash( $input['hash_default_type'] ) ) : $output['hash_default_type'];
			$output['hash_default_type'] = in_array( $hash_type, array( 'md5', 'sha1', 'sha256', 'sha512' ), true ) ? $hash_type : $output['hash_default_type'];
		}

		if ( '' === $page || 'dns' === $page ) {
			$dns_type               = isset( $input['dns_default_type'] ) ? sanitize_text_field( wp_unslash( $input['dns_default_type'] ) ) : $output['dns_default_type'];
			$output['dns_default_type'] = in_array( $dns_type, array( 'A', 'AAAA', 'MX', 'TXT', 'CNAME' ), true ) ? $dns_type : $output['dns_default_type'];
		}

		// Invalidate request cache so subsequent reads in the same request see the new values.
		self::$options_cache = $output;

		add_settings_error(
			'oomt_messages',
			'oomt_settings_saved',
			__( 'Settings saved successfully.', 'oriole-one-master-tools' ),
			'updated'
		);

		return $output;
	}

	/**
	 * Render section help text.
	 *
	 * @param array $section Current section data.
	 * @return void
	 */
	public function render_section_intro( $section ) {
		$messages = array(
			'oomt_morse_section'   => __( 'Control the visitor experience for the Morse conversion module.', 'oriole-one-master-tools' ),
			'oomt_subnet_section'  => __( 'Choose which subnet details are shown by default.', 'oriole-one-master-tools' ),
			'oomt_cleaner_section' => __( 'Set the default cleaning behavior for pasted text.', 'oriole-one-master-tools' ),
			'oomt_hash_section'    => __( 'Control the hash generator module and choose the default algorithm.', 'oriole-one-master-tools' ),
			'oomt_dns_section'     => __( 'Enable the DNS lookup tool and select the default record type.', 'oriole-one-master-tools' ),
			'oomt_global_section'  => __( 'Manage site-wide behavior, styling, and performance preferences.', 'oriole-one-master-tools' ),
		);

		if ( isset( $messages[ $section['id'] ] ) ) {
			echo '<p class="description">' . esc_html( $messages[ $section['id'] ] ) . '</p>';
		}
	}

	/**
	 * Render a checkbox field.
	 *
	 * @param array $args Field arguments.
	 * @return void
	 */
	public function render_checkbox_field( $args ) {
		$key         = isset( $args['key'] ) ? sanitize_key( $args['key'] ) : '';
		$value       = (int) self::get_setting( $key, 0 );
		$label       = isset( $args['label'] ) ? $args['label'] : '';
		$description = isset( $args['description'] ) ? $args['description'] : '';
		$field_id    = 'oomt-' . $key;

		echo '<label class="oomt-switch" for="' . esc_attr( $field_id ) . '">';
		echo '<input id="' . esc_attr( $field_id ) . '" type="checkbox" name="' . esc_attr( self::OPTION_KEY . '[' . $key . ']' ) . '" value="1" ' . checked( 1, $value, false ) . ' />';
		echo '<span class="oomt-slider" aria-hidden="true"></span>';
		echo '<span class="oomt-switch-label">' . esc_html( $label ) . '</span>';
		echo '</label>';

		if ( $description ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}
	}

	/**
	 * Render a select field.
	 *
	 * @param array $args Field arguments.
	 * @return void
	 */
	public function render_select_field( $args ) {
		$key         = isset( $args['key'] ) ? sanitize_key( $args['key'] ) : '';
		$value       = (string) self::get_setting( $key, '' );
		$options     = isset( $args['options'] ) && is_array( $args['options'] ) ? $args['options'] : array();
		$description = isset( $args['description'] ) ? $args['description'] : '';
		$field_id    = 'oomt-' . $key;

		echo '<select id="' . esc_attr( $field_id ) . '" class="oomt-admin-select" name="' . esc_attr( self::OPTION_KEY . '[' . $key . ']' ) . '">';

		foreach ( $options as $option_value => $label ) {
			echo '<option value="' . esc_attr( $option_value ) . '" ' . selected( $value, $option_value, false ) . '>' . esc_html( $label ) . '</option>';
		}

		echo '</select>';

		if ( $description ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}
	}
}
