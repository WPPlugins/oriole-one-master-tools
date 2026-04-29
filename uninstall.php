<?php
/**
 * Plugin uninstall routine.
 *
 * Runs only when the plugin is deleted from the WordPress Plugins screen.
 * Removes the plugin option record and any rate-limit transients.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove the serialised plugin settings record.
delete_option( 'oomt_settings' );

// Remove rate-limit transients written by OOMT_Security::check_rate_limit().
// These follow the pattern: _transient_oomt_rate_{action}_{md5_ip}
global $wpdb;

$oomt_rate_key_like         = $wpdb->esc_like( '_transient_oomt_rate_' ) . '%';
$oomt_rate_timeout_key_like = $wpdb->esc_like( '_transient_timeout_oomt_rate_' ) . '%';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options}
		 WHERE option_name LIKE %s
		    OR option_name LIKE %s",
		$oomt_rate_key_like,
		$oomt_rate_timeout_key_like
	)
);
