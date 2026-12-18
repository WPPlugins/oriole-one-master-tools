<?php
/**
 * Plugin Name: OrioleOne Master Tools
 * Plugin URI: https://wordpress.org/plugins/oriole-one-master-tools/
 * Description: Modular WordPress utility suite for Morse conversion, subnet calculation and splitting, text cleaning, text comparison, hashing, safe public DNS lookups, password generation, public IP detection, and IP lookup.
 * Version: 2.2.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: OrioleOne
 * Author URI: https://www.orioleone.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: oriole-one-master-tools
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OOMT_VERSION', '2.2.0' );
define( 'OOMT_PATH', plugin_dir_path( __FILE__ ) );
define( 'OOMT_URL', plugin_dir_url( __FILE__ ) );
define( 'OOMT_BASENAME', plugin_basename( __FILE__ ) );

require_once OOMT_PATH . 'includes/core/class-loader.php';

/**
 * Boot the plugin.
 *
 * WordPress loads plugin translations automatically for modern plugins,
 * so no manual load_plugin_textdomain() call is required here.
 *
 * @return void
 */
function oomt_bootstrap_plugin() {
	OOMT_Loader::get_instance();
}
add_action( 'plugins_loaded', 'oomt_bootstrap_plugin' );
