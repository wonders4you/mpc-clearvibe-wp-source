<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remove plugin options, transients, cron events, and the audit table.
 *
 * @return void
 */
function mpc_clearvibe_wp_uninstall(): void {
	global $wpdb;

	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'simple\\_press\\_mpc\\_%'" );
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_spmpc\\_%' OR option_name LIKE '_transient_timeout_spmpc\\_%'" );
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_simple\\_press\\_mpc\\_%' OR option_name LIKE '_transient_timeout_simple\\_press\\_mpc\\_%'" );

	wp_clear_scheduled_hook( 'simple_press_mpc_prune_audit' );
	wp_clear_scheduled_hook( 'simple_press_mpc_prune_exports' );

	$table = $wpdb->prefix . 'simple_press_mpc_audit';
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$uploads = wp_upload_dir();
	if ( empty( $uploads['error'] ) ) {
		$dir = trailingslashit( $uploads['basedir'] ) . 'mpc-clearvibe-wp-exports';
		if ( is_dir( $dir ) ) {
			$items = scandir( $dir );
			if ( is_array( $items ) ) {
				foreach ( $items as $item ) {
					if ( '.' === $item || '..' === $item ) {
						continue;
					}
					$path = trailingslashit( $dir ) . $item;
					if ( is_file( $path ) ) {
						wp_delete_file( $path );
					}
				}
			}
			rmdir( $dir );
		}
	}
}

mpc_clearvibe_wp_uninstall();
