<?php
/**
 * Plugin abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugins abilities.
 */
class MPC_ClearVibe_WP_Plugins {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/plugins-list'              => self::list_ability(),
			'mpc-clearvibe-wp/plugins-get'               => self::get_ability(),
			'mpc-clearvibe-wp/plugins-list-updates'      => self::list_updates_ability(),
			'mpc-clearvibe-wp/plugins-update'            => self::update_ability(),
			'mpc-clearvibe-wp/plugins-delete'            => self::delete_ability(),
			'mpc-clearvibe-wp/plugins-activate'          => self::activate_ability(),
			'mpc-clearvibe-wp/plugins-deactivate'        => self::deactivate_ability(),
			'mpc-clearvibe-wp/plugins-switch'            => self::switch_ability(),
			'mpc-clearvibe-wp/plugins-upload'            => self::upload_ability(),
			'mpc-clearvibe-wp/plugins-upload-base64'     => self::upload_base64_ability(),
			'mpc-clearvibe-wp/plugins-search-directory'  => self::search_directory_ability(),
			'mpc-clearvibe-wp/plugins-install-directory' => self::install_directory_ability(),
			'mpc-clearvibe-wp/plugins-list-auto-updates' => self::list_auto_updates_ability(),
			'mpc-clearvibe-wp/plugins-set-auto-updates'  => self::set_auto_updates_ability(),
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
	 * Load plugin admin dependencies.
	 *
	 * @return void
	 */
	private static function load_admin_files(): void {
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
	}

	/**
	 * List plugins.
	 *
	 * @return array
	 */
	private static function list_ability(): array {
		return array(
			'label'               => __( 'List Plugins', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists all installed plugins.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'items'   => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'name'    => array( 'type' => 'string' ),
								'file'    => array( 'type' => 'string' ),
								'version' => array( 'type' => 'string' ),
								'active'  => array( 'type' => 'boolean' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_plugins' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'activate_plugins' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get plugin.
	 *
	 * @return array
	 */
	private static function get_ability(): array {
		return array(
			'label'               => __( 'Get Plugin', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns detailed information about a plugin.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'file' => array(
						'type'        => 'string',
						'description' => __( 'Plugin file path.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'file' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'     => array( 'type' => 'boolean' ),
					'name'        => array( 'type' => 'string' ),
					'file'        => array( 'type' => 'string' ),
					'version'     => array( 'type' => 'string' ),
					'author'      => array( 'type' => 'string' ),
					'description' => array( 'type' => 'string' ),
					'plugin_uri'  => array( 'type' => 'string' ),
					'author_uri'  => array( 'type' => 'string' ),
					'active'      => array( 'type' => 'boolean' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_plugin' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'activate_plugins' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * List plugin updates.
	 *
	 * @return array
	 */
	private static function list_updates_ability(): array {
		return array(
			'label'               => __( 'List Plugin Updates', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists plugins with available updates.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'items'   => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'name'    => array( 'type' => 'string' ),
								'file'    => array( 'type' => 'string' ),
								'new_version' => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_plugin_updates' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'update_plugins' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update plugin.
	 *
	 * @return array
	 */
	private static function update_ability(): array {
		return array(
			'label'               => __( 'Update Plugin', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates a single plugin.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'plugin' => array(
						'type'        => 'string',
						'description' => __( 'Plugin file, e.g. akismet/akismet.php.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'plugin' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::action_output_schema(),
			'execute_callback'    => array( __CLASS__, 'update_plugin' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'update_plugins' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Delete plugin.
	 *
	 * @return array
	 */
	private static function delete_ability(): array {
		return array(
			'label'               => __( 'Delete Plugin', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes an inactive plugin.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'plugin' => array(
						'type'        => 'string',
						'description' => __( 'Plugin file.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'plugin' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::action_output_schema(),
			'execute_callback'    => array( __CLASS__, 'delete_plugin' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'delete_plugins' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Activate plugin.
	 *
	 * @return array
	 */
	private static function activate_ability(): array {
		return array(
			'label'               => __( 'Activate Plugin', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Activates a plugin.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'plugin' => array(
						'type'        => 'string',
						'description' => __( 'Plugin file.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'plugin' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::action_output_schema(),
			'execute_callback'    => array( __CLASS__, 'activate_plugin' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'activate_plugins' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Deactivate plugin.
	 *
	 * @return array
	 */
	private static function deactivate_ability(): array {
		return array(
			'label'               => __( 'Deactivate Plugin', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deactivates a plugin.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'plugin' => array(
						'type'        => 'string',
						'description' => __( 'Plugin file.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'plugin' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::action_output_schema(),
			'execute_callback'    => array( __CLASS__, 'deactivate_plugin' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'activate_plugins' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Switch plugin.
	 *
	 * @return array
	 */
	private static function switch_ability(): array {
		return array(
			'label'               => __( 'Switch Plugin', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Activates one plugin and deactivates another.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'activate'   => array(
						'type'        => 'string',
						'description' => __( 'Plugin to activate.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'deactivate' => array(
						'type'        => 'string',
						'description' => __( 'Plugin to deactivate.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'activate', 'deactivate' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::action_output_schema(),
			'execute_callback'    => array( __CLASS__, 'switch_plugin' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'activate_plugins' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Upload plugin.
	 *
	 * @return array
	 */
	private static function upload_ability(): array {
		return array(
			'label'               => __( 'Upload Plugin', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Uploads a plugin ZIP file from a local path or URL.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'source' => array(
						'type'        => 'string',
						'description' => __( 'Remote ZIP URL, or a ZIP path inside the WordPress uploads directory.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'source' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::action_output_schema(),
			'execute_callback'    => array( __CLASS__, 'upload_plugin' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'install_plugins' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Upload base64 plugin.
	 *
	 * @return array
	 */
	private static function upload_base64_ability(): array {
		return array(
			'label'               => __( 'Upload Plugin Base64', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Uploads a plugin ZIP encoded as base64.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'zip'       => array(
						'type'        => 'string',
						'description' => __( 'Base64-encoded ZIP contents.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'file_name' => array(
						'type'        => 'string',
						'description' => __( 'Name of the temporary ZIP file.', 'mpc-clearvibe-wp' ),
						'default'     => 'uploaded-plugin.zip',
					),
				),
				'required'             => array( 'zip' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::action_output_schema(),
			'execute_callback'    => array( __CLASS__, 'upload_base64_plugin' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'install_plugins' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Search plugin directory.
	 *
	 * @return array
	 */
	private static function search_directory_ability(): array {
		return array(
			'label'               => __( 'Search Plugin Directory', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Searches the WordPress.org plugin directory.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'query'    => array(
						'type'        => 'string',
						'description' => __( 'Search term.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'per_page' => array(
						'type'        => 'integer',
						'description' => __( 'Results per page.', 'mpc-clearvibe-wp' ),
						'default'     => 10,
						'minimum'     => 1,
						'maximum'     => 100,
					),
					'page'     => array(
						'type'        => 'integer',
						'description' => __( 'Page number.', 'mpc-clearvibe-wp' ),
						'default'     => 1,
						'minimum'     => 1,
					),
				),
				'required'             => array( 'query' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'total'   => array( 'type' => 'integer' ),
					'items'   => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'slug'        => array( 'type' => 'string' ),
								'name'        => array( 'type' => 'string' ),
								'version'     => array( 'type' => 'string' ),
								'author'      => array( 'type' => 'string' ),
								'rating'      => array( 'type' => 'number' ),
								'num_ratings' => array( 'type' => 'integer' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'search_plugin_directory' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'install_plugins' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Install plugin from directory.
	 *
	 * @return array
	 */
	private static function install_directory_ability(): array {
		return array(
			'label'               => __( 'Install Plugin from Directory', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Installs a plugin from the WordPress.org directory by slug.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'slug' => array(
						'type'        => 'string',
						'description' => __( 'Plugin slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'slug' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::action_output_schema(),
			'execute_callback'    => array( __CLASS__, 'install_plugin_from_directory' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'install_plugins' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Action output schema.
	 *
	 * @return array
	 */
	private static function action_output_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'success' => array( 'type' => 'boolean' ),
				'message' => array( 'type' => 'string' ),
			),
			'required'   => array( 'success', 'message' ),
		);
	}

	/**
	 * Execute list plugins.
	 *
	 * @return array
	 */
	public static function list_plugins(): array {
		self::load_admin_files();

		$plugins = get_plugins();
		$active  = get_option( 'active_plugins', array() );
		$items   = array();

		foreach ( $plugins as $file => $data ) {
			$items[] = array(
				'name'    => $data['Name'] ?? $file,
				'file'    => $file,
				'version' => $data['Version'] ?? '',
				'active'  => in_array( $file, (array) $active, true ),
			);
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute get plugin.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_plugin( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$file  = $input['file'] ?? '';

		if ( ! $file ) {
			return new \WP_Error( 'simple_press_mpc_missing_file', __( 'Plugin file is required.', 'mpc-clearvibe-wp' ) );
		}

		self::load_admin_files();

		$plugins = get_plugins();
		if ( ! isset( $plugins[ $file ] ) ) {
			return new \WP_Error( 'simple_press_mpc_plugin_not_found', __( 'Plugin not found.', 'mpc-clearvibe-wp' ) );
		}

		$active = get_option( 'active_plugins', array() );
		$data   = $plugins[ $file ];

		return array(
			'success'     => true,
			'name'        => $data['Name'] ?? $file,
			'file'        => $file,
			'version'     => $data['Version'] ?? '',
			'author'      => $data['Author'] ?? '',
			'description' => $data['Description'] ?? '',
			'plugin_uri'  => $data['PluginURI'] ?? '',
			'author_uri'  => $data['AuthorURI'] ?? '',
			'active'      => in_array( $file, (array) $active, true ),
		);
	}

	/**
	 * Execute list plugin updates.
	 *
	 * @return array
	 */
	public static function list_plugin_updates(): array {
		self::load_admin_files();

		$current = get_site_transient( 'update_plugins' );
		$items   = array();

		if ( ! empty( $current->response ) && is_array( $current->response ) ) {
			foreach ( $current->response as $file => $data ) {
				$plugin_data = get_plugin_data( WP_PLUGIN_DIR . '/' . $file );
				$items[]     = array(
					'name'        => $plugin_data['Name'] ?? $file,
					'file'        => $file,
					'new_version' => $data->new_version ?? '',
				);
			}
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute update plugin.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_plugin( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$plugin = $input['plugin'] ?? '';

		if ( ! $plugin ) {
			return new \WP_Error( 'simple_press_mpc_missing_plugin', __( 'Plugin file is required.', 'mpc-clearvibe-wp' ) );
		}

		// Require either the global code-write opt-in or a manifest-gated
		// update policy for this specific plugin.
		$update_allowed = MPC_ClearVibe_WP_Security::require_plugin_update_allowed( 'mpc-clearvibe-wp/plugins-update', (string) $plugin );
		if ( is_wp_error( $update_allowed ) ) {
			return $update_allowed;
		}

		self::load_admin_files();
		self::load_upgrader();

		$before_plugins = get_plugins();
		$before_active  = is_plugin_active( $plugin );
		$before_version = $before_plugins[ $plugin ]['Version'] ?? '';

		$upgrader = new \Plugin_Upgrader( new \Automatic_Upgrader_Skin() );
		$result   = $upgrader->upgrade( $plugin );

		if ( true !== $result ) {
			return new \WP_Error( 'simple_press_mpc_update_failed', __( 'Plugin update failed.', 'mpc-clearvibe-wp' ) );
		}

		$after_plugins = get_plugins();
		$after_active  = is_plugin_active( $plugin );
		$after_version = $after_plugins[ $plugin ]['Version'] ?? '';

		if ( empty( $after_plugins[ $plugin ] ) ) {
			return new \WP_Error( 'simple_press_mpc_update_failed', __( 'Plugin disappeared after update.', 'mpc-clearvibe-wp' ) );
		}

		if ( $before_version && $after_version && version_compare( $after_version, $before_version, '<=' ) ) {
			return new \WP_Error(
				'simple_press_mpc_update_version_mismatch',
				/* translators: 1: before version, 2: after version */
				sprintf( __( 'Plugin version did not advance (%1$s -> %2$s).', 'mpc-clearvibe-wp' ), $before_version, $after_version )
			);
		}

		if ( $before_active !== $after_active ) {
			return new \WP_Error(
				'simple_press_mpc_update_activation_mismatch',
				$after_active
					? __( 'Plugin became active after update unexpectedly.', 'mpc-clearvibe-wp' )
					: __( 'Plugin became inactive after update unexpectedly.', 'mpc-clearvibe-wp' )
			);
		}

		return array(
			'success' => true,
			'message' => __( 'Plugin updated.', 'mpc-clearvibe-wp' ),
			'from'    => $before_version,
			'to'      => $after_version,
			'active'  => $after_active,
		);
	}

	/**
	 * Execute delete plugin.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_plugin( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$plugin = $input['plugin'] ?? '';

		self::load_admin_files();

		if ( ! $plugin ) {
			return new \WP_Error( 'simple_press_mpc_missing_plugin', __( 'Plugin file is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( $plugin === MPC_ClearVibe_WP_Security::plugin_basename() ) {
			return new \WP_Error( 'simple_press_mpc_cannot_delete_self', __( 'This plugin cannot be deleted through MCP.', 'mpc-clearvibe-wp' ) );
		}

		if ( is_plugin_active( $plugin ) ) {
			return new \WP_Error( 'simple_press_mpc_plugin_active', __( 'Cannot delete an active plugin.', 'mpc-clearvibe-wp' ) );
		}

		$result = delete_plugins( array( $plugin ) );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'message' => __( 'Plugin deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute activate plugin.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function activate_plugin( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$plugin = $input['plugin'] ?? '';

		self::load_admin_files();

		if ( ! $plugin ) {
			return new \WP_Error( 'simple_press_mpc_missing_plugin', __( 'Plugin file is required.', 'mpc-clearvibe-wp' ) );
		}

		$result = activate_plugin( $plugin );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'message' => __( 'Plugin activated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute deactivate plugin.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function deactivate_plugin( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$plugin = $input['plugin'] ?? '';

		self::load_admin_files();

		if ( ! $plugin ) {
			return new \WP_Error( 'simple_press_mpc_missing_plugin', __( 'Plugin file is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( $plugin === MPC_ClearVibe_WP_Security::plugin_basename() ) {
			return new \WP_Error( 'simple_press_mpc_cannot_deactivate_self', __( 'This plugin cannot be deactivated through MCP.', 'mpc-clearvibe-wp' ) );
		}

		deactivate_plugins( array( $plugin ) );

		return array(
			'success' => true,
			'message' => __( 'Plugin deactivated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute switch plugin.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function switch_plugin( $input = null ): array|\WP_Error {
		$input      = is_array( $input ) ? $input : array();
		$activate   = $input['activate'] ?? '';
		$deactivate = $input['deactivate'] ?? '';

		self::load_admin_files();

		if ( $deactivate === MPC_ClearVibe_WP_Security::plugin_basename() ) {
			return new \WP_Error( 'simple_press_mpc_cannot_deactivate_self', __( 'This plugin cannot be deactivated through MCP.', 'mpc-clearvibe-wp' ) );
		}

		deactivate_plugins( array( $deactivate ) );

		$result = activate_plugin( $activate );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'message' => __( 'Plugin switched.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute upload plugin.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function upload_plugin( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$source = $input['source'] ?? '';

		if ( ! $source ) {
			return new \WP_Error( 'simple_press_mpc_missing_source', __( 'Plugin source is required.', 'mpc-clearvibe-wp' ) );
		}

		$resolved = MPC_ClearVibe_WP_Security::resolve_zip_source( $source );
		if ( is_wp_error( $resolved ) ) {
			return $resolved;
		}

		return self::install_zip( $resolved['path'], $resolved['delete'] );
	}

	/**
	 * Execute upload base64 plugin.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function upload_base64_plugin( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$zip_data  = $input['zip'] ?? '';
		$file_name = $input['file_name'] ?? 'uploaded-plugin.zip';

		if ( ! $zip_data ) {
			return new \WP_Error( 'simple_press_mpc_missing_zip', __( 'ZIP data is required.', 'mpc-clearvibe-wp' ) );
		}

		$decoded = base64_decode( $zip_data, true );
		if ( false === $decoded ) {
			return new \WP_Error( 'simple_press_mpc_invalid_base64', __( 'Invalid base64 data.', 'mpc-clearvibe-wp' ) );
		}

		$max_bytes = MPC_ClearVibe_WP_Security::max_zip_bytes();
		if ( strlen( $decoded ) > $max_bytes ) {
			return new \WP_Error(
				'simple_press_mpc_zip_too_large',
				/* translators: %s: human-readable size limit */
				sprintf( __( 'ZIP file exceeds the %s limit.', 'mpc-clearvibe-wp' ), size_format( $max_bytes ) )
			);
		}

		$safe_name = sanitize_file_name( $file_name );
		if ( ! str_ends_with( strtolower( $safe_name ), '.zip' ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_zip_name', __( 'File name must end with .zip.', 'mpc-clearvibe-wp' ) );
		}

		$temp_file = trailingslashit( get_temp_dir() ) . $safe_name;
		if ( false === file_put_contents( $temp_file, $decoded ) ) {
			return new \WP_Error( 'simple_press_mpc_write_failed', __( 'Could not write temporary plugin file.', 'mpc-clearvibe-wp' ) );
		}

		$zip = MPC_ClearVibe_WP_Security::assert_zip_file( $temp_file );
		if ( is_wp_error( $zip ) ) {
			wp_delete_file( $temp_file );
			return $zip;
		}

		return self::install_zip( $temp_file, true );
	}

	/**
	 * Search plugin directory.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function search_plugin_directory( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$query    = $input['query'] ?? '';
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 10;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;

		if ( ! function_exists( 'plugins_api' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		}

		$api = plugins_api(
			'query_plugins',
			array(
				'search'   => $query,
				'per_page' => $per_page,
				'page'     => $page,
			)
		);

		if ( is_wp_error( $api ) ) {
			return $api;
		}

		$items = array();
		foreach ( $api->plugins as $plugin ) {
			$plugin = (array) $plugin;
			$items[] = array(
				'slug'        => $plugin['slug'] ?? '',
				'name'        => $plugin['name'] ?? '',
				'version'     => $plugin['version'] ?? '',
				'author'      => $plugin['author'] ?? '',
				'rating'      => (int) ( $plugin['rating'] ?? 0 ) / 20,
				'num_ratings' => (int) ( $plugin['num_ratings'] ?? 0 ),
			);
		}

		$info  = (array) $api->info;
		return array(
			'success' => true,
			'total'   => (int) ( $info['results'] ?? count( $items ) ),
			'items'   => $items,
		);
	}

	/**
	 * Install plugin from directory.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function install_plugin_from_directory( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$slug  = $input['slug'] ?? '';

		if ( ! $slug ) {
			return new \WP_Error( 'simple_press_mpc_missing_slug', __( 'Plugin slug is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! function_exists( 'plugins_api' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		}

		$api = plugins_api(
			'plugin_information',
			array(
				'slug'   => $slug,
				'fields' => array( 'downloadlink' => true ),
			)
		);

		if ( is_wp_error( $api ) ) {
			return $api;
		}

		$download_link = $api->download_link ?? '';
		if ( ! $download_link ) {
			return new \WP_Error( 'simple_press_mpc_no_download', __( 'No download link found for plugin.', 'mpc-clearvibe-wp' ) );
		}

		$temp = MPC_ClearVibe_WP_Security::download_limited_file( $download_link, MPC_ClearVibe_WP_Security::max_zip_bytes() );
		if ( is_wp_error( $temp ) ) {
			return $temp;
		}

		return self::install_zip( $temp, true );
	}

	/**
	 * Install a plugin ZIP.
	 *
	 * @param string  $zip_file Zip file path.
	 * @param boolean $delete_file Whether to delete the temporary file.
	 * @return array|\WP_Error
	 */
	private static function install_zip( string $zip_file, bool $delete_file ): array|\WP_Error {
		self::load_admin_files();
		self::load_upgrader();

		$upgrader = new \Plugin_Upgrader( new \Automatic_Upgrader_Skin() );
		$result   = $upgrader->install( $zip_file );

		if ( $delete_file && file_exists( $zip_file ) ) {
			wp_delete_file( $zip_file );
		}

		if ( true === $result ) {
			return array(
				'success' => true,
				'message' => __( 'Plugin installed.', 'mpc-clearvibe-wp' ),
			);
		}

		// Clean up empty stale target directories left by failed installs.
		$plugin_dir = WP_PLUGIN_DIR;
		if ( is_dir( $plugin_dir ) ) {
			$items = @scandir( $plugin_dir );
			if ( false !== $items ) {
				foreach ( $items as $item ) {
					if ( '.' === $item || '..' === $item ) {
						continue;
					}
					$path = trailingslashit( $plugin_dir ) . $item;
					if ( is_dir( $path ) && MPC_ClearVibe_WP_Security::is_empty_directory_tree( $path ) ) {
						MPC_ClearVibe_WP_Security::delete_empty_directory_tree( $path );
					}
				}
			}
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new \WP_Error( 'simple_press_mpc_install_failed', __( 'Plugin installation failed.', 'mpc-clearvibe-wp' ) );
	}

	/**
	 * Load upgrader classes.
	 *
	 * @return void
	 */
	private static function load_upgrader(): void {
		if ( ! class_exists( 'Plugin_Upgrader' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		}
		if ( ! class_exists( 'Automatic_Upgrader_Skin' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-automatic-upgrader-skin.php';
		}
	}

	/**
	 * List plugin auto-update status.
	 *
	 * @return array
	 */
	private static function list_auto_updates_ability(): array {
		return array(
			'label'               => __( 'List Plugin Auto-Updates', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists plugins with their auto-update status.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'       => array( 'type' => 'boolean' ),
					'enabled'       => array( 'type' => 'boolean' ),
					'items'         => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'file'          => array( 'type' => 'string' ),
								'name'          => array( 'type' => 'string' ),
								'auto_updates'  => array( 'type' => 'boolean' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_auto_updates' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'update_plugins' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Set plugin auto-update status.
	 *
	 * @return array
	 */
	private static function set_auto_updates_ability(): array {
		return array(
			'label'               => __( 'Set Plugin Auto-Updates', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Enables or disables automatic updates for a specific plugin.', 'mpc-clearvibe-wp' ),
			'category'            => 'plugins',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'plugin'  => array(
						'type'        => 'string',
						'description' => __( 'Plugin file, e.g. akismet/akismet.php.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'enabled' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether to enable auto-updates.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'plugin', 'enabled' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::action_output_schema(),
			'execute_callback'    => array( __CLASS__, 'set_auto_updates' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'update_plugins' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Execute list plugin auto-updates.
	 *
	 * @return array
	 */
	public static function list_auto_updates(): array {
		self::load_admin_files();

		$plugins     = get_plugins();
		$auto_updates = (array) get_site_option( 'auto_update_plugins', array() );
		$items        = array();

		foreach ( $plugins as $file => $data ) {
			$items[] = array(
				'file'         => $file,
				'name'         => $data['Name'] ?? $file,
				'auto_updates' => in_array( $file, $auto_updates, true ),
			);
		}

		return array(
			'success' => true,
			'enabled' => ! empty( $auto_updates ),
			'items'   => $items,
		);
	}

	/**
	 * Execute set plugin auto-updates.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function set_auto_updates( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$plugin  = $input['plugin'] ?? '';
		$enabled = isset( $input['enabled'] ) ? (bool) $input['enabled'] : false;

		if ( ! $plugin ) {
			return new \WP_Error( 'simple_press_mpc_missing_plugin', __( 'Plugin file is required.', 'mpc-clearvibe-wp' ) );
		}

		self::load_admin_files();

		$plugins = get_plugins();
		if ( ! isset( $plugins[ $plugin ] ) ) {
			return new \WP_Error( 'simple_press_mpc_plugin_not_found', __( 'Plugin not found.', 'mpc-clearvibe-wp' ) );
		}

		$auto_updates = (array) get_site_option( 'auto_update_plugins', array() );

		if ( $enabled ) {
			if ( ! in_array( $plugin, $auto_updates, true ) ) {
				$auto_updates[] = $plugin;
				update_site_option( 'auto_update_plugins', $auto_updates );
			}
		} else {
			$auto_updates = array_values( array_diff( $auto_updates, array( $plugin ) ) );
			update_site_option( 'auto_update_plugins', $auto_updates );
		}

		return array(
			'success' => true,
			'message' => $enabled
				? __( 'Auto-updates enabled for this plugin.', 'mpc-clearvibe-wp' )
				: __( 'Auto-updates disabled for this plugin.', 'mpc-clearvibe-wp' ),
		);
	}
}
