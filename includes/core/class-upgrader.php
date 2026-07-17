<?php
/**
 * Bounded data cleanup for privacy-sensitive legacy transients.
 *
 * @package OrioleOneMasterTools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Coordinate bounded legacy-data cleanup. */
class OOMT_Upgrader {

	/** Data-cleanup schema version. */
	const DATA_VERSION = '2.1.0';

	/** Register the bounded administrative upgrade path. */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade' ) );
	}

	/** Run legacy cleanup once, in bounded batches for network installations. */
	public static function maybe_upgrade() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( is_multisite() && self::is_network_active() ) {
			if ( ! is_network_admin() || ! current_user_can( 'manage_network_plugins' ) || self::DATA_VERSION === get_site_option( 'oomt_data_version' ) ) {
				return;
			}

			$offset   = max( 0, (int) get_site_option( 'oomt_legacy_cleanup_offset', 0 ) );
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 50,
					'offset' => $offset,
				)
			);

			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::delete_legacy_result_transients();
				restore_current_blog();
			}

			if ( count( $site_ids ) < 50 ) {
				update_site_option( 'oomt_data_version', self::DATA_VERSION );
				delete_site_option( 'oomt_legacy_cleanup_offset' );
			} else {
				update_site_option( 'oomt_legacy_cleanup_offset', $offset + count( $site_ids ) );
			}
			return;
		}

		if ( self::DATA_VERSION !== get_option( 'oomt_data_version' ) ) {
			self::delete_legacy_result_transients();
			update_option( 'oomt_data_version', self::DATA_VERSION, false );
		}
	}

	/** Delete only legacy Public IP and IP Lookup result transient rows. */
	public static function delete_legacy_result_transients() {
		global $wpdb;

		$data_patterns = array(
			$wpdb->esc_like( '_transient_oomt_public_ip_' ) . '%',
			$wpdb->esc_like( '_transient_oomt_ip_lookup_' ) . '%',
		);

		// Enumerate a bounded set so delete_transient() can invalidate matching
		// runtime/external-cache entries when a database record is available.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$option_names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options}
				 WHERE option_name LIKE %s OR option_name LIKE %s
				 LIMIT 1000",
				$data_patterns[0],
				$data_patterns[1]
			)
		);
		foreach ( $option_names as $option_name ) {
			delete_transient( substr( $option_name, strlen( '_transient_' ) ) );
		}

		$patterns = array(
			$wpdb->esc_like( '_transient_oomt_public_ip_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_oomt_public_ip_' ) . '%',
			$wpdb->esc_like( '_transient_oomt_ip_lookup_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_oomt_ip_lookup_' ) . '%',
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A bounded versioned cleanup must delete legacy wildcard keys that WordPress cannot enumerate.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options}
				 WHERE option_name LIKE %s
				    OR option_name LIKE %s
				    OR option_name LIKE %s
				    OR option_name LIKE %s",
				$patterns[0],
				$patterns[1],
				$patterns[2],
				$patterns[3]
			)
		);
	}

	/** Determine whether this plugin is network active. */
	private static function is_network_active() {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		return is_plugin_active_for_network( OOMT_BASENAME );
	}
}
