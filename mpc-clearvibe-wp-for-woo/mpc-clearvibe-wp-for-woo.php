<?php
/**
 * Plugin Name: MPC-ClearVibe-WP For-Woo
 * Plugin URI:  https://wonders4you.com/
 * Description: Exposes WooCommerce store functionality (products, orders, customers, coupons, shipping, tax, reports) as MCP abilities for MPC-ClearVibe-WP.
 * Version:     1.0.0
 * Author:      Tomasz Urban
 * Author URI:  https://wonders4you.com/
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mpc-clearvibe-wp-for-woo
 * Domain Path: /languages
 * Requires at least: 6.9
 * Requires PHP: 8.0
 * Requires Plugins: mpc-clearvibe-wp, woocommerce
 *
 * Copyright (C) 2026 Tomasz Urban (https://wonders4you.com/)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MPC_CLEARVIBE_WP_WOO_VERSION' ) ) {
	define( 'MPC_CLEARVIBE_WP_WOO_VERSION', '1.0.0' );
}

if ( ! defined( 'MPC_CLEARVIBE_WP_WOO_FILE' ) ) {
	define( 'MPC_CLEARVIBE_WP_WOO_FILE', __FILE__ );
}

/**
 * Load the WooCommerce provider after ClearVibe core.
 *
 * @return void
 */
function mpc_clearvibe_wp_woocommerce_boot(): void {
	if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'MPC_ClearVibe_WP_Loader' ) ) {
		return;
	}

	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-for-woo.php';
	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-woo-products.php';
	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-woo-orders.php';
	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-woo-customers.php';
	require_once __DIR__ . '/includes/class-mpc-clearvibe-wp-woo-store.php';

	add_filter( 'mpc_clearvibe_wp_provider_groups', array( 'MPC_ClearVibe_WP_For_Woo', 'register_provider' ) );
	add_filter( 'mpc_clearvibe_wp_categories', array( 'MPC_ClearVibe_WP_For_Woo', 'register_category' ) );
	add_filter( 'mpc_clearvibe_wp_ability_categories', array( 'MPC_ClearVibe_WP_For_Woo', 'register_ability_category' ) );
	add_filter( 'mpc_clearvibe_wp_default_disabled_categories', array( 'MPC_ClearVibe_WP_For_Woo', 'disable_by_default' ) );
	add_filter( 'mpc_clearvibe_wp_category_warnings', array( 'MPC_ClearVibe_WP_For_Woo', 'register_category_warnings' ) );
	MPC_ClearVibe_WP_For_Woo::seed_customers_disabled();
}
add_action( 'plugins_loaded', 'mpc_clearvibe_wp_woocommerce_boot', 10 );
