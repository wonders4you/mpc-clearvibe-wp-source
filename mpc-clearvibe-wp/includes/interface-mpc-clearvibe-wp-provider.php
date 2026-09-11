<?php
/**
 * Ability provider contract for core and add-on plugins.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classes that register MCP abilities through the loader.
 */
interface MPC_ClearVibe_WP_Provider {

	/**
	 * Ability definitions keyed by namespaced name.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_abilities(): array;
}
