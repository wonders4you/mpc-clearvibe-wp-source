<?php
/**
 * Site abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site info abilities.
 */
class MPC_ClearVibe_WP_Site {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/site-get-site-info'      => self::get_site_info_ability(),
			'mpc-clearvibe-wp/site-get-user-info'      => self::get_user_info_ability(),
			'mpc-clearvibe-wp/site-get-environment-info' => self::get_environment_info_ability(),
		);
	}

	/**
	 * Common meta.
	 *
	 * @param boolean $readonly    Whether the ability is read-only.
	 * @param boolean $destructive Whether the ability is destructive.
	 * @return array
	 */
	private static function meta( bool $readonly = false, bool $destructive = false, bool $idempotent = false ): array {
		return array(
			'public'       => true,
			'show_in_rest' => true,
			'mcp'          => array(
				'type'        => 'tool',
				'annotations' => array(
					'readonly'    => $readonly,
					'destructive' => $destructive,
					'idempotent'  => $idempotent,
				),
			),
		);
	}

	/**
	 * Get site info.
	 *
	 * @return array
	 */
	private static function get_site_info_ability(): array {
		return array(
			'label'               => __( 'Get Site Info', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns general information about the WordPress site.', 'mpc-clearvibe-wp' ),
			'category'            => 'site',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'           => array( 'type' => 'boolean' ),
					'site_name'         => array( 'type' => 'string' ),
					'site_description'  => array( 'type' => 'string' ),
					'site_url'          => array( 'type' => 'string' ),
					'admin_email'       => array( 'type' => 'string' ),
					'language'          => array( 'type' => 'string' ),
					'wordpress_version' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_site_info' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'read' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get user info.
	 *
	 * @return array
	 */
	private static function get_user_info_ability(): array {
		return array(
			'label'               => __( 'Get User Info', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns information about the current user.', 'mpc-clearvibe-wp' ),
			'category'            => 'site',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'id'        => array( 'type' => 'integer' ),
					'login'     => array( 'type' => 'string' ),
					'email'     => array( 'type' => 'string' ),
					'display_name' => array( 'type' => 'string' ),
					'roles'     => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_user_info' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'read' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get environment info.
	 *
	 * @return array
	 */
	private static function get_environment_info_ability(): array {
		return array(
			'label'               => __( 'Get Environment Info', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns PHP, WordPress, theme, and plugin environment details.', 'mpc-clearvibe-wp' ),
			'category'            => 'site',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'         => array( 'type' => 'boolean' ),
					'php_version'     => array( 'type' => 'string' ),
					'wp_version'      => array( 'type' => 'string' ),
					'active_theme'    => array( 'type' => 'string' ),
					'active_plugins'  => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_environment_info' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Execute get site info.
	 *
	 * @return array
	 */
	public static function get_site_info(): array {
		$data = array(
			'success'           => true,
			'site_name'         => get_bloginfo( 'name' ),
			'site_description'  => get_bloginfo( 'description' ),
			'site_url'          => home_url(),
			'language'          => get_bloginfo( 'language' ),
			'wordpress_version' => get_bloginfo( 'version' ),
		);

		if ( current_user_can( 'manage_options' ) ) {
			$data['admin_email'] = (string) get_option( 'admin_email' );
		}

		return $data;
	}

	/**
	 * Execute get user info.
	 *
	 * @return array|\WP_Error
	 */
	public static function get_user_info(): array|\WP_Error {
		$user = wp_get_current_user();
		if ( ! $user || ! $user->exists() ) {
			return new \WP_Error( 'simple_press_mpc_not_logged_in', __( 'No current user.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success'      => true,
			'id'           => (int) $user->ID,
			'login'        => $user->user_login,
			'email'        => $user->user_email,
			'display_name' => $user->display_name,
			'roles'        => $user->roles,
		);
	}

	/**
	 * Execute get environment info.
	 *
	 * @return array
	 */
	public static function get_environment_info(): array {
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$active_plugins = array();
		foreach ( get_option( 'active_plugins', array() ) as $plugin_path ) {
			$plugin_data      = get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin_path );
			$active_plugins[] = $plugin_data['Name'];
		}

		return array(
			'success'        => true,
			'php_version'    => PHP_VERSION,
			'wp_version'     => get_bloginfo( 'version' ),
			'active_theme'   => wp_get_theme()->get( 'Name' ),
			'active_plugins' => $active_plugins,
		);
	}
}
