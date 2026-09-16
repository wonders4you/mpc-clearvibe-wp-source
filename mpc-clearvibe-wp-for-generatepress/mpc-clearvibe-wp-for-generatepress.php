<?php
/**
 * Plugin Name: MPC-ClearVibe-WP For-GeneratePress
 * Plugin URI:  https://wonders4you.com/
 * Description: Exposes GeneratePress theme and GP Premium functionality (settings, colors, typography, spacing, elements, page headers, menu plus, blog, copyright, import/export) as MCP abilities for MPC-ClearVibe-WP.
 * Version:     1.0.0
 * Author:      Tomasz Urban
 * Author URI:  https://wonders4you.com/
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mpc-clearvibe-wp-for-generatepress
 * Domain Path: /languages
 * Requires at least: 6.9
 * Requires PHP: 8.0
 * Requires Plugins: mpc-clearvibe-wp
 *
 * Copyright (C) 2026 Tomasz Urban (https://wonders4you.com/)
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License, version 2 or,
 * at your option, any later version, as published by the Free Software
 * Foundation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MPC_CLEARVIBE_WP_FOR_GP_VERSION' ) ) {
	define( 'MPC_CLEARVIBE_WP_FOR_GP_VERSION', '1.0.0' );
}

/**
 * Load the provider class and register it.
 *
 * @return void
 */
function mpc_clearvibe_wp_for_gp_load(): void {
	if ( ! class_exists( 'MPC_ClearVibe_WP_Loader' ) ) {
		return;
	}

	// Only load if GeneratePress is the active theme.
	$theme = wp_get_theme();
	if ( 'generatepress' !== $theme->get_template() ) {
		return;
	}

	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-for-generatepress.php';
	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-gp-settings.php';
	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-gp-elements.php';
	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-gp-tools.php';

	// Register the provider with the core loader.
	MPC_ClearVibe_WP_For_GeneratePress::init();
}
add_action( 'plugins_loaded', 'mpc_clearvibe_wp_for_gp_load', 30 );
