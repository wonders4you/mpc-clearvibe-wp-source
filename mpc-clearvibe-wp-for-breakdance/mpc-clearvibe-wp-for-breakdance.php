<?php
/**
 * Plugin Name: MPC-ClearVibe-WP For-Breakdance
 * Plugin URI:  https://wonders4you.com/
 * Description: Exposes Breakdance page builder functionality (builder content/tree, templates, global settings, classes, presets, variables, forms, CSS cache) as MCP abilities for MPC-ClearVibe-WP.
 * Version:     1.0.0
 * Author:      Tomasz Urban
 * Author URI:  https://wonders4you.com/
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mpc-clearvibe-wp-for-breakdance
 * Domain Path: /languages
 * Requires at least: 6.9
 * Requires PHP: 8.0
 * Requires Plugins: mpc-clearvibe-wp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MPC_CLEARVIBE_WP_FOR_BD_VERSION' ) ) {
	define( 'MPC_CLEARVIBE_WP_FOR_BD_VERSION', '1.0.0' );
}

/**
 * Load the Breakdance provider.
 */
function mpc_clearvibe_wp_for_breakdance_load(): void {
	if ( ! class_exists( 'MPC_ClearVibe_WP_Loader' ) ) {
		return;
	}

	// Only load if Breakdance (or Oxygen 6, same codebase) is active.
	if ( ! defined( 'BREAKDANCE_VERSION' ) && ! class_exists( '\Breakdance\Render\Render' ) && ! defined( 'OXYGEN_VERSION' ) ) {
		return;
	}

	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-for-breakdance.php';
	MPC_ClearVibe_WP_For_Breakdance::init();
}
add_action( 'plugins_loaded', 'mpc_clearvibe_wp_for_breakdance_load', 35 );
