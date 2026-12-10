<?php
/**
 * Plugin Name: MPC-ClearVibe-WP For-ACF
 * Plugin URI:  https://wonders4you.com/
 * Description: Exposes Advanced Custom Fields functionality (field groups, fields, options pages, field values) as MCP abilities for MPC-ClearVibe-WP.
 * Version:     1.0.0
 * Author:      Tomasz Urban
 * Author URI:  https://wonders4you.com/
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mpc-clearvibe-wp-for-acf
 * Domain Path: /languages
 * Requires at least: 6.9
 * Requires PHP: 8.0
 * Requires Plugins: mpc-clearvibe-wp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MPC_CLEARVIBE_WP_FOR_ACF_VERSION' ) ) {
	define( 'MPC_CLEARVIBE_WP_FOR_ACF_VERSION', '1.0.0' );
}

/**
 * Load the ACF provider.
 */
function mpc_clearvibe_wp_for_acf_load(): void {
	if ( ! class_exists( 'MPC_ClearVibe_WP_Loader' ) ) {
		return;
	}

	// Only load if ACF is active.
	if ( ! class_exists( 'ACF' ) && ! function_exists( 'acf_get_field_groups' ) ) {
		return;
	}

	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-for-acf.php';
	MPC_ClearVibe_WP_For_ACF::init();
}
add_action( 'plugins_loaded', 'mpc_clearvibe_wp_for_acf_load', 30 );
