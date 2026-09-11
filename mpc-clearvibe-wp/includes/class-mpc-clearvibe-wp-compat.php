<?php
/**
 * Legacy class aliases for Simple_Press_MPC_* names.
 *
 * Option keys, audit table, cron hooks, and ability names are unchanged.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register class aliases used by existing installs and extensions.
 *
 * @return void
 */
function mpc_clearvibe_wp_register_legacy_aliases(): void {
	$map = array(
		'MPC_ClearVibe_WP_Admin'      => 'Simple_Press_MPC_Admin',
		'MPC_ClearVibe_WP_Audit'      => 'Simple_Press_MPC_Audit',
		'MPC_ClearVibe_WP_Blocks'     => 'Simple_Press_MPC_Blocks',
		'MPC_ClearVibe_WP_Comments'   => 'Simple_Press_MPC_Comments',
		'MPC_ClearVibe_WP_Content'    => 'Simple_Press_MPC_Content',
		'MPC_ClearVibe_WP_Hello'      => 'Simple_Press_MPC_Hello',
		'MPC_ClearVibe_WP_Loader'     => 'Simple_Press_MPC_Loader',
		'MPC_ClearVibe_WP_Media'      => 'Simple_Press_MPC_Media',
		'MPC_ClearVibe_WP_Menus'      => 'Simple_Press_MPC_Menus',
		'MPC_ClearVibe_WP_Meta'       => 'Simple_Press_MPC_Meta',
		'MPC_ClearVibe_WP_Multisite'  => 'Simple_Press_MPC_Multisite',
		'MPC_ClearVibe_WP_Options'    => 'Simple_Press_MPC_Options',
		'MPC_ClearVibe_WP_Plugins'    => 'Simple_Press_MPC_Plugins',
		'MPC_ClearVibe_WP_Prompts'    => 'Simple_Press_MPC_Prompts',
		'MPC_ClearVibe_WP_Resources'  => 'Simple_Press_MPC_Resources',
		'MPC_ClearVibe_WP_Security'   => 'Simple_Press_MPC_Security',
		'MPC_ClearVibe_WP_Site'       => 'Simple_Press_MPC_Site',
		'MPC_ClearVibe_WP_System'     => 'Simple_Press_MPC_System',
		'MPC_ClearVibe_WP_Taxonomy'   => 'Simple_Press_MPC_Taxonomy',
		'MPC_ClearVibe_WP_Themes'     => 'Simple_Press_MPC_Themes',
		'MPC_ClearVibe_WP_Tools'      => 'Simple_Press_MPC_Tools',
		'MPC_ClearVibe_WP_Users'      => 'Simple_Press_MPC_Users',
		'MPC_ClearVibe_WP_Widgets'    => 'Simple_Press_MPC_Widgets',
	);

	foreach ( $map as $current => $legacy ) {
		if ( class_exists( $current ) && ! class_exists( $legacy ) ) {
			class_alias( $current, $legacy );
		}
	}
}
mpc_clearvibe_wp_register_legacy_aliases();
