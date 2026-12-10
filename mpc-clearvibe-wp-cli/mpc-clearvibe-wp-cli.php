<?php
/**
 * Plugin Name: MPC-ClearVibe-WP CLI
 * Plugin URI:  https://wonders4you.com/
 * Description: Adds a whitelisted CLI execution ability to MPC-ClearVibe-WP. Disabled by default.
 * Version:     1.0.0
 * Author:      Tomasz Urban
 * Author URI:  https://wonders4you.com/
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mpc-clearvibe-wp-cli
 * Domain Path: /languages
 * Requires at least: 6.9
 * Requires PHP: 8.0
 * Requires Plugins: mpc-clearvibe-wp
 *
 * Copyright (C) 2026 Tomasz Urban (https://wonders4you.com/)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MPC_CLEARVIBE_WP_CLI_VERSION' ) ) {
	define( 'MPC_CLEARVIBE_WP_CLI_VERSION', '1.0.0' );
}

if ( ! defined( 'MPC_CLEARVIBE_WP_CLI_FILE' ) ) {
	define( 'MPC_CLEARVIBE_WP_CLI_FILE', __FILE__ );
}

if ( ! defined( 'MPC_CLEARVIBE_WP_CLI_DIR' ) ) {
	define( 'MPC_CLEARVIBE_WP_CLI_DIR', __DIR__ );
}

require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-cli.php';

/**
 * Boot the CLI add-on.
 *
 * @return void
 */
function mpc_clearvibe_wp_cli_boot(): void {
	if ( ! class_exists( 'MPC_ClearVibe_WP_Loader' ) ) {
		return;
	}

	add_filter( 'mpc_clearvibe_wp_provider_groups', array( 'MPC_ClearVibe_WP_CLI', 'register_provider' ) );
	add_filter( 'mpc_clearvibe_wp_categories', array( 'MPC_ClearVibe_WP_CLI', 'register_category' ) );
	add_filter( 'mpc_clearvibe_wp_ability_categories', array( 'MPC_ClearVibe_WP_CLI', 'register_ability_category' ) );
	add_filter( 'mpc_clearvibe_wp_default_disabled_categories', array( 'MPC_ClearVibe_WP_CLI', 'disable_by_default' ) );
	add_filter( 'mpc_clearvibe_wp_category_warnings', array( 'MPC_ClearVibe_WP_CLI', 'register_category_warning' ) );
	add_filter( 'mpc_clearvibe_wp_dangerous_abilities', array( 'MPC_ClearVibe_WP_CLI', 'register_dangerous_abilities' ) );
}
add_action( 'plugins_loaded', 'mpc_clearvibe_wp_cli_boot', 11 );
