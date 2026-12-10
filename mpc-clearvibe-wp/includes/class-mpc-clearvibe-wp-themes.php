<?php
/**
 * Theme management abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme management abilities.
 */
class MPC_ClearVibe_WP_Themes {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/themes-list'          => self::list_ability(),
			'mpc-clearvibe-wp/themes-get'           => self::get_ability(),
			'mpc-clearvibe-wp/themes-activate'      => self::activate_ability(),
			'mpc-clearvibe-wp/themes-delete'        => self::delete_ability(),
			'mpc-clearvibe-wp/themes-update'        => self::update_ability(),
			'mpc-clearvibe-wp/themes-install'       => self::install_ability(),
			'mpc-clearvibe-wp/themes-install-zip'   => self::install_zip_ability(),
			'mpc-clearvibe-wp/themes-list-updates'  => self::list_updates_ability(),
			'mpc-clearvibe-wp/themes-get-customizer' => self::get_customizer_ability(),
			'mpc-clearvibe-wp/themes-set-customizer' => self::set_customizer_ability(),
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
	 * Load theme admin dependencies.
	 *
	 * @return void
	 */
	private static function load_admin_files(): void {
		if ( ! function_exists( 'wp_get_themes' ) ) {
			require_once ABSPATH . 'wp-admin/includes/theme.php';
		}
	}

	/**
	 * Load upgrader classes.
	 *
	 * @return void
	 */
	private static function load_upgrader(): void {
		if ( ! class_exists( 'WP_Upgrader' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		}
		if ( ! class_exists( 'Automatic_Upgrader_Skin' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-automatic-upgrader-skin.php';
		}
		if ( ! class_exists( 'Theme_Upgrader' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-theme-upgrader.php';
		}
	}

	/**
	 * List themes.
	 *
	 * @return array
	 */
	private static function list_ability(): array {
		return array(
			'label'               => __( 'List Themes', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists installed themes.', 'mpc-clearvibe-wp' ),
			'category'            => 'themes',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'active'  => array( 'type' => 'string' ),
					'items'   => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'slug'        => array( 'type' => 'string' ),
								'name'        => array( 'type' => 'string' ),
								'version'     => array( 'type' => 'string' ),
								'author'      => array( 'type' => 'string' ),
								'is_active'   => array( 'type' => 'boolean' ),
								'has_update'  => array( 'type' => 'boolean' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_themes' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'switch_themes' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get theme.
	 *
	 * @return array
	 */
	private static function get_ability(): array {
		return array(
			'label'               => __( 'Get Theme', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns detailed information about a theme.', 'mpc-clearvibe-wp' ),
			'category'            => 'themes',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'slug' => array(
						'type'        => 'string',
						'description' => __( 'Theme slug (directory name).', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'slug' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'     => array( 'type' => 'boolean' ),
					'slug'        => array( 'type' => 'string' ),
					'name'        => array( 'type' => 'string' ),
					'version'     => array( 'type' => 'string' ),
					'author'      => array( 'type' => 'string' ),
					'description' => array( 'type' => 'string' ),
					'theme_uri'   => array( 'type' => 'string' ),
					'author_uri'  => array( 'type' => 'string' ),
					'tags'        => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
					'has_update'  => array( 'type' => 'boolean' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_theme' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'switch_themes' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Activate theme.
	 *
	 * @return array
	 */
	private static function activate_ability(): array {
		return array(
			'label'               => __( 'Activate Theme', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Switches the active theme.', 'mpc-clearvibe-wp' ),
			'category'            => 'themes',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'slug' => array(
						'type'        => 'string',
						'description' => __( 'Theme slug to activate.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'slug' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'activate_theme' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'switch_themes' ),
			'meta'                => self::meta( false, true, true ),
		);
	}

	/**
	 * Delete theme.
	 *
	 * @return array
	 */
	private static function delete_ability(): array {
		return array(
			'label'               => __( 'Delete Theme', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes an inactive theme.', 'mpc-clearvibe-wp' ),
			'category'            => 'themes',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'slug' => array(
						'type'        => 'string',
						'description' => __( 'Theme slug to delete.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'slug' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'delete_theme' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'delete_themes' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Update theme.
	 *
	 * @return array
	 */
	private static function update_ability(): array {
		return array(
			'label'               => __( 'Update Theme', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates a single theme from wordpress.org.', 'mpc-clearvibe-wp' ),
			'category'            => 'themes',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'slug' => array(
						'type'        => 'string',
						'description' => __( 'Theme slug to update.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'slug' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'update_theme' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'update_themes' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Install theme.
	 *
	 * @return array
	 */
	private static function install_ability(): array {
		return array(
			'label'               => __( 'Install Theme', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Installs a theme from wordpress.org by slug.', 'mpc-clearvibe-wp' ),
			'category'            => 'themes',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'slug' => array(
						'type'        => 'string',
						'description' => __( 'Theme slug to install.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'slug' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'install_theme' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'install_themes' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Install theme from zip.
	 *
	 * @return array
	 */
	private static function install_zip_ability(): array {
		return array(
			'label'               => __( 'Install Theme from ZIP', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Installs a theme from a local ZIP path or URL.', 'mpc-clearvibe-wp' ),
			'category'            => 'themes',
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
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'install_theme_zip' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'install_themes' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List theme updates.
	 *
	 * @return array
	 */
	private static function list_updates_ability(): array {
		return array(
			'label'               => __( 'List Theme Updates', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists themes with available updates.', 'mpc-clearvibe-wp' ),
			'category'            => 'themes',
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
								'slug'        => array( 'type' => 'string' ),
								'name'        => array( 'type' => 'string' ),
								'new_version' => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_theme_updates' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'update_themes' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get customizer settings.
	 *
	 * @return array
	 */
	private static function get_customizer_ability(): array {
		return array(
			'label'               => __( 'Get Customizer Settings', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns the current theme modifications.', 'mpc-clearvibe-wp' ),
			'category'            => 'themes',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'mods'    => array( 'type' => 'object' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_customizer' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Execute list themes.
	 *
	 * @return array
	 */
	public static function list_themes(): array {
		self::load_admin_files();

		$current = get_site_transient( 'update_themes' );
		$updates = ! empty( $current->response ) && is_array( $current->response ) ? $current->response : array();

		$active  = get_stylesheet();
		$themes  = wp_get_themes();
		$items   = array();

		foreach ( $themes as $slug => $theme ) {
			$items[] = array(
				'slug'       => $slug,
				'name'       => $theme->get( 'Name' ),
				'version'    => $theme->get( 'Version' ),
				'author'     => $theme->get( 'Author' ),
				'is_active'  => $slug === $active,
				'has_update' => isset( $updates[ $slug ] ),
			);
		}

		return array(
			'success' => true,
			'active'  => $active,
			'items'   => $items,
		);
	}

	/**
	 * Execute get theme.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_theme( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$slug  = $input['slug'] ?? '';

		if ( ! $slug ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_slug', __( 'Theme slug is required.', 'mpc-clearvibe-wp' ) );
		}

		$theme = wp_get_theme( $slug );
		if ( ! $theme->exists() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_theme_not_found', __( 'Theme not found.', 'mpc-clearvibe-wp' ) );
		}

		$current = get_site_transient( 'update_themes' );
		$has_update = ! empty( $current->response[ $slug ] );

		return array(
			'success'     => true,
			'slug'        => $slug,
			'name'        => $theme->get( 'Name' ),
			'version'     => $theme->get( 'Version' ),
			'author'      => $theme->get( 'Author' ),
			'description' => $theme->get( 'Description' ),
			'theme_uri'   => $theme->get( 'ThemeURI' ),
			'author_uri'  => $theme->get( 'AuthorURI' ),
			'tags'        => $theme->get( 'Tags' ),
			'has_update'  => $has_update,
		);
	}

	/**
	 * Execute activate theme.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function activate_theme( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$slug  = $input['slug'] ?? '';

		if ( ! $slug ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_slug', __( 'Theme slug is required.', 'mpc-clearvibe-wp' ) );
		}

		self::load_admin_files();

		$theme = wp_get_theme( $slug );
		if ( ! $theme->exists() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_theme_not_found', __( 'Theme not found.', 'mpc-clearvibe-wp' ) );
		}

		switch_theme( $slug );

		return array(
			'success' => true,
			'message' => __( 'Theme activated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete theme.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_theme( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$slug  = $input['slug'] ?? '';

		if ( ! $slug ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_slug', __( 'Theme slug is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( get_stylesheet() === $slug ) {
			return new \WP_Error( 'mpc_clearvibe_wp_active_theme', __( 'Cannot delete the active theme.', 'mpc-clearvibe-wp' ) );
		}

		self::load_admin_files();

		$result = delete_theme( $slug );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'message' => __( 'Theme deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute update theme.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_theme( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$slug  = $input['slug'] ?? '';

		if ( ! $slug ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_slug', __( 'Theme slug is required.', 'mpc-clearvibe-wp' ) );
		}

		self::load_admin_files();
		self::load_upgrader();

		$current = get_site_transient( 'update_themes' );
		if ( empty( $current->response[ $slug ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_no_update', __( 'No update available for this theme.', 'mpc-clearvibe-wp' ) );
		}

		$before_theme   = wp_get_theme( $slug );
		$before_active  = get_stylesheet() === $slug;
		$before_version = $before_theme->get( 'Version' );

		$skin     = new \Automatic_Upgrader_Skin();
		$upgrader = new \Theme_Upgrader( $skin );
		$result   = $upgrader->upgrade( $slug );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$after_theme   = wp_get_theme( $slug );
		$after_active  = get_stylesheet() === $slug;
		$after_version = $after_theme->get( 'Version' );

		if ( ! $after_theme->exists() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_update_failed', __( 'Theme disappeared after update.', 'mpc-clearvibe-wp' ) );
		}

		if ( $before_version && $after_version && version_compare( $after_version, $before_version, '<=' ) ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_update_version_mismatch',
				/* translators: 1: before version, 2: after version */
				sprintf( __( 'Theme version did not advance (%1$s -> %2$s).', 'mpc-clearvibe-wp' ), $before_version, $after_version )
			);
		}

		if ( $before_active !== $after_active ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_update_activation_mismatch',
				$after_active
					? __( 'Theme became active after update unexpectedly.', 'mpc-clearvibe-wp' )
					: __( 'Theme became inactive after update unexpectedly.', 'mpc-clearvibe-wp' )
			);
		}

		return array(
			'success' => true,
			'message' => __( 'Theme updated.', 'mpc-clearvibe-wp' ),
			'from'    => $before_version,
			'to'      => $after_version,
			'active'  => $after_active,
		);
	}

	/**
	 * Execute install theme.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function install_theme( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$slug  = $input['slug'] ?? '';

		if ( ! $slug ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_slug', __( 'Theme slug is required.', 'mpc-clearvibe-wp' ) );
		}

		self::load_upgrader();

		$skin     = new \Automatic_Upgrader_Skin();
		$upgrader = new \Theme_Upgrader( $skin );
		$result   = $upgrader->install( 'https://downloads.wordpress.org/theme/' . $slug . '.zip' );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'message' => __( 'Theme installed.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute install theme from zip.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function install_theme_zip( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$source = $input['source'] ?? '';

		if ( ! $source ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_source', __( 'Theme source is required.', 'mpc-clearvibe-wp' ) );
		}

		// Defense in depth: the loader already wraps this ability with the
		// code-write gate, but check again so a direct call cannot resolve
		// or process a ZIP while code writes are disabled.
		$allowed = MPC_ClearVibe_WP_Security::require_code_write_enabled( 'mpc-clearvibe-wp/themes-install-zip' );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		$resolved = MPC_ClearVibe_WP_Security::resolve_zip_source( $source );
		if ( is_wp_error( $resolved ) ) {
			return $resolved;
		}

		self::load_upgrader();

		$skin     = new \Automatic_Upgrader_Skin();
		$upgrader = new \Theme_Upgrader( $skin );
		$result   = $upgrader->install( $resolved['path'] );

		if ( ! empty( $resolved['delete'] ) && file_exists( $resolved['path'] ) ) {
			wp_delete_file( $resolved['path'] );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'message' => __( 'Theme installed.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute list theme updates.
	 *
	 * @return array
	 */
	public static function list_theme_updates(): array {
		$current = get_site_transient( 'update_themes' );
		$items   = array();

		if ( ! empty( $current->response ) && is_array( $current->response ) ) {
			foreach ( $current->response as $slug => $data ) {
				$items[] = array(
					'slug'        => $slug,
					'name'        => $data['name'] ?? $slug,
					'new_version' => $data['new_version'] ?? '',
				);
			}
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute get customizer.
	 *
	 * @return array
	 */
	public static function get_customizer(): array {
		$mods = get_theme_mods();
		if ( ! is_array( $mods ) ) {
			$mods = array();
		}

		return array(
			'success' => true,
			'mods'    => $mods,
		);
	}

	/**
	 * Set a theme modification.
	 *
	 * @return array
	 */
	private static function set_customizer_ability(): array {
		return array(
			'label'               => __( 'Set Customizer Setting', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Sets a single theme modification value (theme mod). Use themes-get-customizer to list available keys.', 'mpc-clearvibe-wp' ),
			'category'            => 'themes',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'key'   => array(
						'type'        => 'string',
						'description' => __( 'Theme mod key, e.g. "header_textcolor", "background_color".', 'mpc-clearvibe-wp' ),
					),
					'value' => array(
						'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
						'description' => __( 'New value. Pass null to remove the mod.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'key', 'value' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'key'    => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'set_customizer' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( false, true, true ),
		);
	}

	/**
	 * Execute set customizer.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function set_customizer( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$key   = isset( $input['key'] ) ? sanitize_key( (string) $input['key'] ) : '';
		$value = array_key_exists( 'value', $input ) ? $input['value'] : null;

		if ( '' === $key ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_key', __( 'Theme mod key is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( null === $value ) {
			remove_theme_mod( $key );
			return array(
				'success' => true,
				'key'     => $key,
				'message' => __( 'Theme mod removed.', 'mpc-clearvibe-wp' ),
			);
		}

		set_theme_mod( $key, $value );

		return array(
			'success' => true,
			'key'     => $key,
			'message' => __( 'Theme mod updated.', 'mpc-clearvibe-wp' ),
		);
	}
}
