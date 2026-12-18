<?php
/**
 * Lightweight plugin option store.
 *
 * Keeps front-end and AJAX option reads decoupled from the admin-only
 * Settings API registration and form-rendering class.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lightweight option retrieval and request-level cache class.
 */
class OOMT_Options {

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
	 * Get default settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'morse_enabled'                          => 1,
			'morse_default_mode'                     => 'text_to_morse',
			'morse_live_preview'                     => 1,
			'subnet_enabled'                         => 1,
			'subnet_show_binary'                     => 1,
			'subnet_show_advanced'                   => 0,
			'cleaner_enabled'                        => 1,
			'cleaner_remove_html'                    => 1,
			'cleaner_remove_inline_css'              => 1,
			'cleaner_normalize_whitespace'           => 1,
			'cleaner_special_chars'                  => 1,
			'cleaner_line_breaks'                    => 'keep_paragraphs',
			'hash_enabled'                           => 1,
			'hash_default_type'                      => 'sha256',
			'dns_enabled'                            => 1,
			'dns_default_type'                       => 'A',
			'text_compare_enabled'                   => 1,
			'text_compare_ignore_whitespace_default' => 0,
			'text_compare_ignore_case_default'       => 0,
			'password_generator_enabled'             => 1,
			'password_default_length'                => 16,
			'password_default_count'                 => 1,
			'password_exclude_similar_default'       => 0,
			'public_ip_enabled'                      => 1,
			'ip_lookup_enabled'                      => 1,
			'ip_tools_cache_ttl'                     => 600,
			'ip_tools_http_timeout'                  => 8,
			'global_dark_mode'                       => 0,
			'global_enable_ajax'                     => 1,
			'global_conditional_assets'              => 1,
		);
	}

	/**
	 * Clear the in-request options cache.
	 *
	 * @return void
	 */
	public static function clear_cache() {
		self::$options_cache = null;
	}

	/**
	 * Prime the in-request options cache with sanitized settings.
	 *
	 * @param array $options Sanitized option array.
	 * @return void
	 */
	public static function prime_cache( $options ) {
		self::$options_cache = is_array( $options ) ? $options : null;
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
	 * @param string $key           Setting key.
	 * @param mixed  $default_value Fallback value.
	 * @return mixed
	 */
	public static function get_setting( $key, $default_value = null ) {
		$options = self::get_options();

		if ( array_key_exists( $key, $options ) ) {
			return $options[ $key ];
		}

		return $default_value;
	}
}
