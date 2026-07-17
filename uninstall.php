<?php
/**
 * Plugin uninstall routine.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/** Remove this plugin's options and database-backed transients for one site. */
function oomt_uninstall_site_data() {
	global $wpdb;

	delete_option( 'oomt_settings' );
	delete_option( 'oomt_data_version' );

	$patterns = array(
		$wpdb->esc_like( '_transient_oomt_rate_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_oomt_rate_' ) . '%',
		$wpdb->esc_like( '_transient_oomt_public_ip_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_oomt_public_ip_' ) . '%',
		$wpdb->esc_like( '_transient_oomt_ip_lookup_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_oomt_ip_lookup_' ) . '%',
	);
	$data_patterns = array( $patterns[0], $patterns[2], $patterns[4] );

	// Invalidate a bounded set through the Transients API as well as deleting
	// database rows, so runtime/external caches are cleared when keys are
	// represented in the options table.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$option_names = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options}
			 WHERE option_name LIKE %s
			    OR option_name LIKE %s
			    OR option_name LIKE %s
			 LIMIT 5000",
			$data_patterns[0],
			$data_patterns[1],
			$data_patterns[2]
		)
	);
	foreach ( $option_names as $option_name ) {
		delete_transient( substr( $option_name, strlen( '_transient_' ) ) );
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall must remove the plugin's wildcard transient rows; WordPress has no enumeration API.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options}
			 WHERE option_name LIKE %s
			    OR option_name LIKE %s
			    OR option_name LIKE %s
			    OR option_name LIKE %s
			    OR option_name LIKE %s
			    OR option_name LIKE %s",
			$patterns[0],
			$patterns[1],
			$patterns[2],
			$patterns[3],
			$patterns[4],
			$patterns[5]
		)
	);
}

if ( is_multisite() ) {
	$oomt_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $oomt_site_ids as $oomt_site_id ) {
		switch_to_blog( (int) $oomt_site_id );
		oomt_uninstall_site_data();
		restore_current_blog();
	}
	delete_site_option( 'oomt_data_version' );
	delete_site_option( 'oomt_legacy_cleanup_offset' );
} else {
	oomt_uninstall_site_data();
}
