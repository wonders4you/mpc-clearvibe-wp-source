<?php
/**
 * Multisite abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Multisite abilities.
 */
class MPC_ClearVibe_WP_Multisite {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/multisite-list-sites'       => self::list_sites_ability(),
			'mpc-clearvibe-wp/multisite-get-site'         => self::get_site_ability(),
			'mpc-clearvibe-wp/multisite-create-site'      => self::create_site_ability(),
			'mpc-clearvibe-wp/multisite-update-site'      => self::update_site_ability(),
			'mpc-clearvibe-wp/multisite-delete-site'      => self::delete_site_ability(),
			'mpc-clearvibe-wp/multisite-switch-site'      => self::switch_site_ability(),
			'mpc-clearvibe-wp/multisite-get-site-meta'    => self::get_site_meta_ability(),
			'mpc-clearvibe-wp/multisite-update-site-meta' => self::update_site_meta_ability(),
			'mpc-clearvibe-wp/multisite-delete-site-meta' => self::delete_site_meta_ability(),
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
	 * Check multisite availability.
	 *
	 * @return true|\WP_Error
	 */
	private static function require_multisite() {
		if ( ! is_multisite() ) {
			return new \WP_Error( 'simple_press_mpc_not_multisite', __( 'Multisite is not enabled.', 'mpc-clearvibe-wp' ) );
		}
		return true;
	}

	/**
	 * Site list input schema.
	 *
	 * @return array
	 */
	private static function list_input_schema(): array {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'per_page' => array(
					'type'        => 'integer',
					'description' => __( 'Number of items per page.', 'mpc-clearvibe-wp' ),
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
			'additionalProperties' => false,
		);
	}

	/**
	 * Site item schema.
	 *
	 * @return array
	 */
	private static function site_item_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'blog_id'      => array( 'type' => 'integer' ),
				'site_id'      => array( 'type' => 'integer' ),
				'domain'       => array( 'type' => 'string' ),
				'path'         => array( 'type' => 'string' ),
				'public'       => array( 'type' => 'integer' ),
				'archived'     => array( 'type' => 'integer' ),
				'mature'       => array( 'type' => 'integer' ),
				'spam'         => array( 'type' => 'integer' ),
				'deleted'      => array( 'type' => 'integer' ),
				'lang_id'      => array( 'type' => 'integer' ),
				'registered'   => array( 'type' => 'string' ),
				'last_updated' => array( 'type' => 'string' ),
			),
		);
	}

	/**
	 * List sites.
	 *
	 * @return array
	 */
	private static function list_sites_ability(): array {
		return array(
			'label'               => __( 'List Sites', 'mpc-clearvibe-wp' ),
			'description'         => __( 'List sites in a multisite network.', 'mpc-clearvibe-wp' ),
			'category'            => 'multisite',
			'input_schema'        => self::list_input_schema(),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'total'   => array( 'type' => 'integer' ),
					'page'    => array( 'type' => 'integer' ),
					'pages'   => array( 'type' => 'integer' ),
					'items'   => array(
						'type'  => 'array',
						'items' => self::site_item_schema(),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_sites' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_sites' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get site.
	 *
	 * @return array
	 */
	private static function get_site_ability(): array {
		return array(
			'label'               => __( 'Get Site', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Get details for a single site in a multisite network.', 'mpc-clearvibe-wp' ),
			'category'            => 'multisite',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'site_id' => array(
						'type'        => 'integer',
						'description' => __( 'Site ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'site_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'site'    => self::site_item_schema(),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_site' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_sites' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create site.
	 *
	 * @return array
	 */
	private static function create_site_ability(): array {
		return array(
			'label'               => __( 'Create Site', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Create a new site in a multisite network.', 'mpc-clearvibe-wp' ),
			'category'            => 'multisite',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'domain'     => array(
						'type'        => 'string',
						'description' => __( 'Site domain.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'path'       => array(
						'type'        => 'string',
						'description' => __( 'Site path.', 'mpc-clearvibe-wp' ),
						'default'     => '/',
					),
					'title'      => array(
						'type'        => 'string',
						'description' => __( 'Site title.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'user_id'    => array(
						'type'        => 'integer',
						'description' => __( 'Admin user ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'network_id' => array(
						'type'        => 'integer',
						'description' => __( 'Network ID.', 'mpc-clearvibe-wp' ),
						'default'     => 1,
						'minimum'     => 1,
					),
					'meta'       => array(
						'type'        => 'object',
						'description' => __( 'Optional site meta.', 'mpc-clearvibe-wp' ),
						'default'     => array(),
					),
				),
				'required'             => array( 'domain', 'title', 'user_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'site_id' => array( 'type' => 'integer' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'create_site' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_sites' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Update site.
	 *
	 * @return array
	 */
	private static function update_site_ability(): array {
		return array(
			'label'               => __( 'Update Site', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Update an existing site in a multisite network.', 'mpc-clearvibe-wp' ),
			'category'            => 'multisite',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'site_id'  => array(
						'type'        => 'integer',
						'description' => __( 'Site ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'domain'   => array(
						'type'        => 'string',
						'description' => __( 'Site domain.', 'mpc-clearvibe-wp' ),
					),
					'path'     => array(
						'type'        => 'string',
						'description' => __( 'Site path.', 'mpc-clearvibe-wp' ),
					),
					'title'    => array(
						'type'        => 'string',
						'description' => __( 'Site title.', 'mpc-clearvibe-wp' ),
					),
					'public'   => array(
						'type'        => 'integer',
						'description' => __( 'Public flag (0 or 1).', 'mpc-clearvibe-wp' ),
						'enum'        => array( 0, 1 ),
					),
					'archived' => array(
						'type'        => 'integer',
						'description' => __( 'Archived flag (0 or 1).', 'mpc-clearvibe-wp' ),
						'enum'        => array( 0, 1 ),
					),
					'spam'     => array(
						'type'        => 'integer',
						'description' => __( 'Spam flag (0 or 1).', 'mpc-clearvibe-wp' ),
						'enum'        => array( 0, 1 ),
					),
					'deleted'  => array(
						'type'        => 'integer',
						'description' => __( 'Deleted flag (0 or 1).', 'mpc-clearvibe-wp' ),
						'enum'        => array( 0, 1 ),
					),
				),
				'required'             => array( 'site_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'site_id' => array( 'type' => 'integer' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'update_site' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_sites' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Delete site.
	 *
	 * @return array
	 */
	private static function delete_site_ability(): array {
		return array(
			'label'               => __( 'Delete Site', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Delete a site from a multisite network.', 'mpc-clearvibe-wp' ),
			'category'            => 'multisite',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'site_id' => array(
						'type'        => 'integer',
						'description' => __( 'Site ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'drop'    => array(
						'type'        => 'boolean',
						'description' => __( 'Drop site tables instead of marking as deleted.', 'mpc-clearvibe-wp' ),
						'default'     => false,
					),
				),
				'required'             => array( 'site_id' ),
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
			'execute_callback'    => array( __CLASS__, 'delete_site' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_sites' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Switch site.
	 *
	 * @return array
	 */
	private static function switch_site_ability(): array {
		return array(
			'label'               => __( 'Switch Site', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Switch to a different site in a multisite network and return basic information.', 'mpc-clearvibe-wp' ),
			'category'            => 'multisite',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'site_id' => array(
						'type'        => 'integer',
						'description' => __( 'Site ID to switch to.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'site_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'site_id'  => array( 'type' => 'integer' ),
					'blog_id'  => array( 'type' => 'integer' ),
					'name'     => array( 'type' => 'string' ),
					'url'      => array( 'type' => 'string' ),
					'switched' => array( 'type' => 'boolean' ),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'switch_site' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_sites' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Get site meta.
	 *
	 * @return array
	 */
	private static function get_site_meta_ability(): array {
		return array(
			'label'               => __( 'Get Site Meta', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Get meta for a multisite site.', 'mpc-clearvibe-wp' ),
			'category'            => 'multisite',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'site_id' => array(
						'type'        => 'integer',
						'description' => __( 'Site ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'key'     => array(
						'type'        => 'string',
						'description' => __( 'Meta key.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'single'  => array(
						'type'        => 'boolean',
						'description' => __( 'Return a single value.', 'mpc-clearvibe-wp' ),
						'default'     => true,
					),
				),
				'required'             => array( 'site_id', 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'value'   => array( 'description' => __( 'Meta value.', 'mpc-clearvibe-wp' ) ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_site_meta' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_sites' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update site meta.
	 *
	 * @return array
	 */
	private static function update_site_meta_ability(): array {
		return array(
			'label'               => __( 'Update Site Meta', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Add or update meta for a multisite site.', 'mpc-clearvibe-wp' ),
			'category'            => 'multisite',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'site_id' => array(
						'type'        => 'integer',
						'description' => __( 'Site ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'key'     => array(
						'type'        => 'string',
						'description' => __( 'Meta key.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'value'   => array(
						'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
						'description' => __( 'Meta value.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'site_id', 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'site_id' => array( 'type' => 'integer' ),
					'key'     => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'update_site_meta' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_sites' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Delete site meta.
	 *
	 * @return array
	 */
	private static function delete_site_meta_ability(): array {
		return array(
			'label'               => __( 'Delete Site Meta', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Delete meta for a multisite site.', 'mpc-clearvibe-wp' ),
			'category'            => 'multisite',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'site_id' => array(
						'type'        => 'integer',
						'description' => __( 'Site ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'key'     => array(
						'type'        => 'string',
						'description' => __( 'Meta key.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'value'   => array(
						'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
						'description' => __( 'Optional specific value to delete.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'site_id', 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'site_id' => array( 'type' => 'integer' ),
					'key'     => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'delete_site_meta' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_sites' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Execute list sites.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function list_sites( $input = null ): array|\WP_Error {
		$multisite = self::require_multisite();
		if ( is_wp_error( $multisite ) ) {
			return $multisite;
		}

		$input    = is_array( $input ) ? $input : array();
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 10;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;

		$query = new \WP_Site_Query(
			array(
				'number'  => $per_page,
				'offset'  => ( $page - 1 ) * $per_page,
				'orderby' => 'id',
				'order'   => 'ASC',
			)
		);

		$sites = $query->get_sites();
		$items = array();
		foreach ( $sites as $site ) {
			$items[] = self::format_site( $site );
		}

		return array(
			'success' => true,
			'total'   => (int) $query->found_sites,
			'page'    => $page,
			'pages'   => (int) ceil( $query->found_sites / $per_page ),
			'items'   => $items,
		);
	}

	/**
	 * Execute get site.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_site( $input = null ): array|\WP_Error {
		$multisite = self::require_multisite();
		if ( is_wp_error( $multisite ) ) {
			return $multisite;
		}

		$input   = is_array( $input ) ? $input : array();
		$site_id = isset( $input['site_id'] ) ? (int) $input['site_id'] : 0;

		$site = get_site( $site_id );
		if ( ! $site ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Site not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'site'    => self::format_site( $site ),
		);
	}

	/**
	 * Execute create site.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_site( $input = null ): array|\WP_Error {
		$multisite = self::require_multisite();
		if ( is_wp_error( $multisite ) ) {
			return $multisite;
		}

		$input = is_array( $input ) ? $input : array();
		$data  = array(
			'domain'     => $input['domain'] ?? '',
			'path'       => $input['path'] ?? '/',
			'title'      => $input['title'] ?? '',
			'user_id'    => isset( $input['user_id'] ) ? (int) $input['user_id'] : 0,
			'network_id' => isset( $input['network_id'] ) ? (int) $input['network_id'] : 1,
			'meta'       => $input['meta'] ?? array(),
		);

		if ( '' === $data['domain'] || '' === $data['title'] || $data['user_id'] <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_invalid_input', __( 'Domain, title and user_id are required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! get_userdata( $data['user_id'] ) ) {
			return new \WP_Error( 'simple_press_mpc_user_not_found', __( 'Admin user not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( is_array( $data['meta'] ) ) {
			$clean_meta = array();
			foreach ( $data['meta'] as $meta_key => $meta_value ) {
				$meta_key = sanitize_key( (string) $meta_key );
				if ( $meta_key && MPC_ClearVibe_WP_Security::is_meta_key_allowed( $meta_key, 'blog' ) ) {
					$clean_meta[ $meta_key ] = $meta_value;
				}
			}
			$data['meta'] = $clean_meta;
		}

		$site_id = wp_insert_site( $data );
		if ( is_wp_error( $site_id ) ) {
			return $site_id;
		}

		return array(
			'success' => true,
			'site_id' => (int) $site_id,
			'message' => __( 'Site created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute update site.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_site( $input = null ): array|\WP_Error {
		$multisite = self::require_multisite();
		if ( is_wp_error( $multisite ) ) {
			return $multisite;
		}

		$input   = is_array( $input ) ? $input : array();
		$site_id = isset( $input['site_id'] ) ? (int) $input['site_id'] : 0;

		$site = get_site( $site_id );
		if ( ! $site ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Site not found.', 'mpc-clearvibe-wp' ) );
		}

		$allowed = array( 'domain', 'path', 'title', 'public', 'archived', 'mature', 'spam', 'deleted', 'lang_id' );
		$data    = array();
		foreach ( $allowed as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$data[ $field ] = $input[ $field ];
			}
		}

		if ( empty( $data ) ) {
			return new \WP_Error( 'simple_press_mpc_no_changes', __( 'No changes provided.', 'mpc-clearvibe-wp' ) );
		}

		$result = wp_update_site( $site_id, $data );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'site_id' => $site_id,
			'message' => __( 'Site updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete site.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_site( $input = null ): array|\WP_Error {
		$multisite = self::require_multisite();
		if ( is_wp_error( $multisite ) ) {
			return $multisite;
		}

		$input   = is_array( $input ) ? $input : array();
		$site_id = isset( $input['site_id'] ) ? (int) $input['site_id'] : 0;
		$drop    = ! empty( $input['drop'] );

		$site = get_site( $site_id );
		if ( ! $site ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Site not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( (int) $site_id === (int) get_current_blog_id() || (int) $site_id === (int) get_main_site_id() ) {
			return new \WP_Error( 'simple_press_mpc_protected_site', __( 'The current site and the main site cannot be deleted.', 'mpc-clearvibe-wp' ) );
		}

		if ( $drop ) {
			$result = wp_delete_site( $site_id );
		} else {
			$result = update_blog_status( $site_id, 'deleted', '1' );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'message' => $drop ? __( 'Site deleted permanently.', 'mpc-clearvibe-wp' ) : __( 'Site marked as deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute switch site.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function switch_site( $input = null ): array|\WP_Error {
		$multisite = self::require_multisite();
		if ( is_wp_error( $multisite ) ) {
			return $multisite;
		}

		$input   = is_array( $input ) ? $input : array();
		$site_id = isset( $input['site_id'] ) ? (int) $input['site_id'] : 0;

		$site = get_site( $site_id );
		if ( ! $site ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Site not found.', 'mpc-clearvibe-wp' ) );
		}

		switch_to_blog( $site_id );
		$info = array(
			'success'  => true,
			'site_id'  => (int) $site->site_id,
			'blog_id'  => (int) get_current_blog_id(),
			'name'     => get_bloginfo( 'name' ),
			'url'      => home_url(),
			'switched' => true,
			'message'  => __( 'Site context loaded. The original site has been restored.', 'mpc-clearvibe-wp' ),
		);
		restore_current_blog();

		return $info;
	}

	/**
	 * Execute get site meta.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_site_meta( $input = null ): array|\WP_Error {
		$multisite = self::require_multisite();
		if ( is_wp_error( $multisite ) ) {
			return $multisite;
		}

		$input   = is_array( $input ) ? $input : array();
		$site_id = isset( $input['site_id'] ) ? (int) $input['site_id'] : 0;
		$key     = $input['key'] ?? '';
		$single  = ! ( $input['single'] ?? true ) ? false : true;

		$site = get_site( $site_id );
		if ( ! $site ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Site not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( '' === $key ) {
			return new \WP_Error( 'simple_press_mpc_missing_key', __( 'Meta key is required.', 'mpc-clearvibe-wp' ) );
		}

		$allowed = MPC_ClearVibe_WP_Security::assert_meta_key_allowed( $key, 'blog' );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		$value = get_site_meta( $site_id, $key, $single );

		return array(
			'success' => true,
			'value'   => $value,
		);
	}

	/**
	 * Execute update site meta.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_site_meta( $input = null ): array|\WP_Error {
		$multisite = self::require_multisite();
		if ( is_wp_error( $multisite ) ) {
			return $multisite;
		}

		$input   = is_array( $input ) ? $input : array();
		$site_id = isset( $input['site_id'] ) ? (int) $input['site_id'] : 0;
		$key     = $input['key'] ?? '';
		$value   = $input['value'] ?? '';

		$site = get_site( $site_id );
		if ( ! $site ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Site not found.', 'mpc-clearvibe-wp' ) );
		}

		$allowed = MPC_ClearVibe_WP_Security::assert_meta_key_allowed( $key, 'blog' );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		$result = update_site_meta( $site_id, $key, $value );
		if ( false === $result ) {
			return new \WP_Error( 'simple_press_mpc_meta_failed', __( 'Failed to update site meta.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'site_id' => $site_id,
			'key'     => $key,
			'message' => __( 'Site meta updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete site meta.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_site_meta( $input = null ): array|\WP_Error {
		$multisite = self::require_multisite();
		if ( is_wp_error( $multisite ) ) {
			return $multisite;
		}

		$input   = is_array( $input ) ? $input : array();
		$site_id = isset( $input['site_id'] ) ? (int) $input['site_id'] : 0;
		$key     = $input['key'] ?? '';
		$value   = $input['value'] ?? '';

		$site = get_site( $site_id );
		if ( ! $site ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Site not found.', 'mpc-clearvibe-wp' ) );
		}

		$allowed = MPC_ClearVibe_WP_Security::assert_meta_key_allowed( $key, 'blog' );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		if ( '' !== $value ) {
			$result = delete_site_meta( $site_id, $key, $value );
		} else {
			$result = delete_site_meta( $site_id, $key );
		}

		if ( false === $result ) {
			return new \WP_Error( 'simple_press_mpc_meta_failed', __( 'Failed to delete site meta.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'site_id' => $site_id,
			'key'     => $key,
			'message' => __( 'Site meta deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Format a site object for output.
	 *
	 * @param \WP_Site $site Site object.
	 * @return array
	 */
	private static function format_site( \WP_Site $site ): array {
		return array(
			'blog_id'      => (int) $site->blog_id,
			'site_id'      => (int) $site->site_id,
			'domain'       => $site->domain,
			'path'         => $site->path,
			'public'       => (int) $site->public,
			'archived'     => (int) $site->archived,
			'mature'       => (int) $site->mature,
			'spam'         => (int) $site->spam,
			'deleted'      => (int) $site->deleted,
			'lang_id'      => (int) $site->lang_id,
			'registered'   => $site->registered,
			'last_updated' => $site->last_updated,
		);
	}
}
