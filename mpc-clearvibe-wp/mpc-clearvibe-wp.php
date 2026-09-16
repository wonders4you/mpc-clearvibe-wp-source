<?php
/**
 * Plugin Name: MPC-ClearVibe-WP
 * Plugin URI:  https://wonders4you.com/
 * Description: Turns your WordPress site into an MCP server — 221+ abilities for AI agents like Claude, Devin, Cursor, and Codex to manage content, users, plugins, themes, and system operations securely.
 * Version:     0.9.0
 * Author:      Tomasz Urban
 * Author URI:  https://wonders4you.com/
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mpc-clearvibe-wp
 * Domain Path: /languages
 * Requires at least: 6.9
 * Tested up to: 7.1
 * Requires PHP: 8.0
 *
 * Copyright (C) 2024-2026 Tomasz Urban (https://wonders4you.com/)
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License, version 2 or,
 * at your option, any later version, as published by the Free Software
 * Foundation.
 *
 * THIS PLUGIN IS PROVIDED "AS IS" AND "AS AVAILABLE". THE AUTHORS,
 * CONTRIBUTORS AND COPYRIGHT HOLDERS ARE NOT LIABLE FOR ANY DAMAGE,
 * DATA LOSS, SECURITY INCIDENT OR SERVICE INTERRUPTION RESULTING FROM
 * THE USE OR INABILITY TO USE THIS PLUGIN. USE AT YOUR OWN RISK.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MPC_CLEARVIBE_WP_VERSION' ) ) {
	define( 'MPC_CLEARVIBE_WP_VERSION', '0.9.0' );
}

if ( ! defined( 'MPC_CLEARVIBE_WP_FILE' ) ) {
	define( 'MPC_CLEARVIBE_WP_FILE', __FILE__ );
}

if ( ! defined( 'SIMPLE_PRESS_MPC_VERSION' ) ) {
	define( 'SIMPLE_PRESS_MPC_VERSION', MPC_CLEARVIBE_WP_VERSION );
}

if ( ! defined( 'SIMPLE_PRESS_MPC_FILE' ) ) {
	define( 'SIMPLE_PRESS_MPC_FILE', MPC_CLEARVIBE_WP_FILE );
}

/**
 * Load plugin textdomain.
 *
 * @return void
 */
function mpc_clearvibe_wp_load_textdomain(): void {
	load_plugin_textdomain( 'mpc-clearvibe-wp', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'mpc_clearvibe_wp_load_textdomain' );

/**
 * Autoload includes.
 *
 * @return void
 */
function mpc_clearvibe_wp_includes(): void {
	$includes = array(
		'class-mpc-clearvibe-wp-security.php',
		'class-mpc-clearvibe-wp-addon-security.php',
		'class-mpc-clearvibe-wp-addon-provider.php',
		'class-mpc-clearvibe-wp-design-lint.php',
		'class-mpc-clearvibe-wp-adapter.php',
		'class-mpc-clearvibe-wp-loader.php',
		'class-mpc-clearvibe-wp-hello.php',
		'class-mpc-clearvibe-wp-content.php',
		'class-mpc-clearvibe-wp-site.php',
		'class-mpc-clearvibe-wp-meta.php',
		'class-mpc-clearvibe-wp-media.php',
		'class-mpc-clearvibe-wp-users.php',
		'class-mpc-clearvibe-wp-comments.php',
		'class-mpc-clearvibe-wp-plugins.php',
		'class-mpc-clearvibe-wp-menus.php',
		'class-mpc-clearvibe-wp-widgets.php',
		'class-mpc-clearvibe-wp-options.php',
		'class-mpc-clearvibe-wp-system.php',
		'class-mpc-clearvibe-wp-taxonomy.php',
		'class-mpc-clearvibe-wp-themes.php',
		'class-mpc-clearvibe-wp-multisite.php',
		'class-mpc-clearvibe-wp-tools.php',
		'class-mpc-clearvibe-wp-resources.php',
		'class-mpc-clearvibe-wp-prompts.php',
		'class-mpc-clearvibe-wp-admin.php',
		'class-mpc-clearvibe-wp-audit.php',
		'class-mpc-clearvibe-wp-approvals.php',
		'class-mpc-clearvibe-wp-jobs.php',
		'class-mpc-clearvibe-wp-observability.php',
		'class-mpc-clearvibe-wp-blocks.php',
		'class-mpc-clearvibe-wp-snippets.php',
		'class-mpc-clearvibe-wp-snippets-engine-wpcode.php',
		'class-mpc-clearvibe-wp-snippets-engine-cs.php',
		'class-mpc-clearvibe-wp-snippets-engine-wpcb.php',
		'class-mpc-clearvibe-wp-compat.php',
	);

	$dir = __DIR__ . '/includes/';
	foreach ( $includes as $file ) {
		require_once $dir . $file;
	}
}
add_action( 'plugins_loaded', 'mpc_clearvibe_wp_includes', 5 );

/**
 * Initialize ability registration.
 *
 * @return void
 */
function mpc_clearvibe_wp_init(): void {
	if ( class_exists( 'MPC_ClearVibe_WP_Adapter' ) ) {
		MPC_ClearVibe_WP_Adapter::init();
	}
	if ( class_exists( 'MPC_ClearVibe_WP_Loader' ) ) {
		MPC_ClearVibe_WP_Loader::init();
	}
	if ( class_exists( 'MPC_ClearVibe_WP_Admin' ) ) {
		MPC_ClearVibe_WP_Admin::init();
	}
	if ( class_exists( 'MPC_ClearVibe_WP_Audit' ) ) {
		MPC_ClearVibe_WP_Audit::init();
	}
	if ( class_exists( 'MPC_ClearVibe_WP_Observability' ) ) {
		MPC_ClearVibe_WP_Observability::init();
	}
	if ( class_exists( 'MPC_ClearVibe_WP_Taxonomy' ) ) {
		MPC_ClearVibe_WP_Taxonomy::init();
	}
	if ( class_exists( 'MPC_ClearVibe_WP_System' ) ) {
		MPC_ClearVibe_WP_System::init();
	}
	if ( class_exists( 'MPC_ClearVibe_WP_Blocks' ) ) {
		MPC_ClearVibe_WP_Blocks::init();
	}
	if ( class_exists( 'MPC_ClearVibe_WP_Snippets' ) ) {
		MPC_ClearVibe_WP_Snippets::init();
	}
	if ( class_exists( 'MPC_ClearVibe_WP_Tools' ) ) {
		MPC_ClearVibe_WP_Tools::init();
	}
	if ( class_exists( 'MPC_ClearVibe_WP_Jobs' ) ) {
		MPC_ClearVibe_WP_Jobs::init();
	}

	// Transport-level gate for the MCP endpoint (mcp-adapter). Without these
	// the adapter defaults to 'read', so any authenticated user — including
	// subscribers — could open an MCP session and enumerate tools. Ability
	// permission_callbacks still run per ability on top of this.
	add_filter( 'mcp_adapter_default_transport_permission_user_capability', array( 'MPC_ClearVibe_WP_Security', 'transport_capability' ) );
	add_filter( 'mcp_adapter_execute_ability_capability', array( 'MPC_ClearVibe_WP_Security', 'execute_capability' ) );
}
add_action( 'plugins_loaded', 'mpc_clearvibe_wp_init', 20 );

/**
 * Plugin activation.
 *
 * @return void
 */
function mpc_clearvibe_wp_activate(): void {
	if ( ! class_exists( 'MPC_ClearVibe_WP_Security' ) ) {
		require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-security.php';
	}
	if ( ! class_exists( 'MPC_ClearVibe_WP_Audit' ) ) {
		require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-audit.php';
	}

	update_option( 'simple_press_mpc_version', MPC_CLEARVIBE_WP_VERSION );

	if ( null === get_option( 'simple_press_mpc_disabled_categories', null ) ) {
		add_option(
			'simple_press_mpc_disabled_categories',
			MPC_ClearVibe_WP_Security::default_disabled_categories()
		);
	}

	MPC_ClearVibe_WP_Audit::maybe_create_table();
}
register_activation_hook( __FILE__, 'mpc_clearvibe_wp_activate' );
