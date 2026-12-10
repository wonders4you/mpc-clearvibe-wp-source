<?php
/**
 * Plugin Name: MPC-ClearVibe-WP For-Elementor
 * Plugin URI:  https://wonders4you.com/
 * Description: Exposes Elementor page builder functionality (templates, kits, popups, global colors, typography, widgets, CSS, maintenance) as MCP abilities for MPC-ClearVibe-WP.
 * Version:     1.0.0
 * Author:      Tomasz Urban
 * Author URI:  https://wonders4you.com/
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mpc-clearvibe-wp-for-elementor
 * Domain Path: /languages
 * Requires at least: 6.9
 * Requires PHP: 8.0
 * Requires Plugins: mpc-clearvibe-wp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MPC_CLEARVIBE_WP_FOR_ELEM_VERSION' ) ) {
	define( 'MPC_CLEARVIBE_WP_FOR_ELEM_VERSION', '1.0.0' );
}

/**
 * Load the Elementor provider.
 */
function mpc_clearvibe_wp_for_elementor_load(): void {
	if ( ! class_exists( 'MPC_ClearVibe_WP_Loader' ) ) {
		return;
	}

	// Only load if Elementor is active.
	if ( ! did_action( 'elementor/loaded' ) && ! class_exists( '\Elementor\Plugin' ) ) {
		return;
	}

	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-elem-data-repository.php';
	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-for-elementor.php';
	MPC_ClearVibe_WP_For_Elementor::init();
}
add_action( 'plugins_loaded', 'mpc_clearvibe_wp_for_elementor_load', 35 );
