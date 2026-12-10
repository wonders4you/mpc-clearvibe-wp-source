<?php
/**
 * Plugin Name: MPC-ClearVibe-WP For-Breakdance
 * Plugin URI:  https://wonders4you.com/
 * Description: Exposes Breakdance page builder functionality (builder content/tree, templates, global settings, classes, presets, variables, forms, CSS cache) as MCP abilities for MPC-ClearVibe-WP.
 * Version:     1.0.2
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
	define( 'MPC_CLEARVIBE_WP_FOR_BD_VERSION', '1.0.2' );
}

/**
 * Detect Breakdance (or Oxygen 6, same codebase).
 *
 * Breakdance 3.x defines __BREAKDANCE_VERSION / BREAKDANCE_MODE instead of
 * BREAKDANCE_VERSION, and its autoloader may not be ready yet on
 * plugins_loaded — so constants are checked first and an active-plugin
 * scan is the last resort.
 */
function mpc_clearvibe_wp_breakdance_detected(): bool {
	if ( defined( 'BREAKDANCE_VERSION' ) || defined( '__BREAKDANCE_VERSION' )
		|| defined( 'BREAKDANCE_MODE' ) || defined( 'OXYGEN_VERSION' )
		|| class_exists( '\Breakdance\Render\Render' )
		|| function_exists( '\Breakdance\Render\render' ) ) {
		return true;
	}

	$active = (array) get_option( 'active_plugins', array() );
	if ( is_multisite() ) {
		$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}
	foreach ( $active as $plugin ) {
		if ( preg_match( '#^(breakdance|oxygen[^/]*)/#', (string) $plugin ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Load the Breakdance provider.
 */
function mpc_clearvibe_wp_for_breakdance_load(): void {
	if ( ! class_exists( 'MPC_ClearVibe_WP_Loader' ) ) {
		return;
	}

	// Only load if Breakdance (or Oxygen 6, same codebase) is active.
	if ( ! mpc_clearvibe_wp_breakdance_detected() ) {
		return;
	}

	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-bd-tree-repository.php';
	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-for-breakdance.php';
	MPC_ClearVibe_WP_For_Breakdance::init();
}
add_action( 'plugins_loaded', 'mpc_clearvibe_wp_for_breakdance_load', 100 );

/**
 * Un-ban native elements hidden from the MCP surface by Breakdance.
 *
 * Breakdance hardcodes BREAKDANCE_MCP_HIDDEN_ELEMENTS in
 * plugin/mcp/schemas/elements.php so AI tools prefer Fundamentals over
 * classic elements. That contradicts the project convention of building
 * with native elements (client edits them in the builder UI).
 * The `breakdance_builder_elements` filter runs after the ban list, so
 * we append the slugs back. Deprecated V1 (Image V1, FSvgIcon) and
 * raw-code elements stay banned on purpose.
 */
add_filter( 'breakdance_builder_elements', function ( array $elements ): array {
	return array_values( array_unique( array_merge( $elements, array(
		'EssentialElements\\Image2',
		'EssentialElements\\Text',
		'EssentialElements\\TextLink',
		'EssentialElements\\RichText',
	) ) ) );
} );
