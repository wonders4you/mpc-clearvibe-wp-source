<?php
/**
 * Menu abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menus abilities.
 */
class MPC_ClearVibe_WP_Menus {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/menus-list'            => self::list_ability(),
			'mpc-clearvibe-wp/menus-get-items'       => self::get_items_ability(),
			'mpc-clearvibe-wp/menus-create'          => self::create_ability(),
			'mpc-clearvibe-wp/menus-delete'          => self::delete_ability(),
			'mpc-clearvibe-wp/menus-add-item'        => self::add_item_ability(),
			'mpc-clearvibe-wp/menus-update-item'     => self::update_item_ability(),
			'mpc-clearvibe-wp/menus-upsert-item'     => self::upsert_item_ability(),
			'mpc-clearvibe-wp/menus-delete-item'     => self::delete_item_ability(),
			'mpc-clearvibe-wp/menus-assign-location' => self::assign_location_ability(),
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
	 * List menus.
	 *
	 * @return array
	 */
	private static function list_ability(): array {
		return array(
			'label'               => __( 'List Menus', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists all navigation menus.', 'mpc-clearvibe-wp' ),
			'category'            => 'menus',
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
								'id'       => array( 'type' => 'integer' ),
								'name'     => array( 'type' => 'string' ),
								'slug'     => array( 'type' => 'string' ),
								'location' => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_menus' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get menu items.
	 *
	 * @return array
	 */
	private static function get_items_ability(): array {
		return array(
			'label'               => __( 'Get Menu Items', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns the items of a navigation menu.', 'mpc-clearvibe-wp' ),
			'category'            => 'menus',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'menu_id' => array(
						'type'        => 'integer',
						'description' => __( 'Menu term ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'menu_id' ),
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
								'id'        => array( 'type' => 'integer' ),
								'title'     => array( 'type' => 'string' ),
								'url'       => array( 'type' => 'string' ),
								'type'      => array( 'type' => 'string' ),
								'object_id' => array( 'type' => 'integer' ),
								'parent'    => array( 'type' => 'integer' ),
								'position'  => array( 'type' => 'integer' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_menu_items' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create menu.
	 *
	 * @return array
	 */
	private static function create_ability(): array {
		return array(
			'label'               => __( 'Create Menu', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a new navigation menu.', 'mpc-clearvibe-wp' ),
			'category'            => 'menus',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name' => array(
						'type'        => 'string',
						'description' => __( 'Menu name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'name' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'integer' ),
					'name'    => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'create_menu' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete menu.
	 *
	 * @return array
	 */
	private static function delete_ability(): array {
		return array(
			'label'               => __( 'Delete Menu', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a navigation menu and optionally reassigns its items.', 'mpc-clearvibe-wp' ),
			'category'            => 'menus',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'menu_id' => array(
						'type'        => 'integer',
						'description' => __( 'Menu term ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'menu_id' ),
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
			'execute_callback'    => array( __CLASS__, 'delete_menu' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Add menu item.
	 *
	 * @return array
	 */
	private static function add_item_ability(): array {
		return array(
			'label'               => __( 'Add Menu Item', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Adds an item to a navigation menu.', 'mpc-clearvibe-wp' ),
			'category'            => 'menus',
			'input_schema'        => self::menu_item_input_schema(),
			'output_schema'       => self::menu_item_output_schema(),
			'execute_callback'    => array( __CLASS__, 'add_menu_item' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update menu item.
	 *
	 * @return array
	 */
	private static function update_item_ability(): array {
		return array(
			'label'               => __( 'Update Menu Item', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates an existing menu item.', 'mpc-clearvibe-wp' ),
			'category'            => 'menus',
			'input_schema'        => self::menu_item_input_schema( true ),
			'output_schema'       => self::menu_item_output_schema(),
			'execute_callback'    => array( __CLASS__, 'update_menu_item' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Upsert menu item.
	 *
	 * @return array
	 */
	private static function upsert_item_ability(): array {
		return array(
			'label'               => __( 'Upsert Menu Item', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates or updates a menu item.', 'mpc-clearvibe-wp' ),
			'category'            => 'menus',
			'input_schema'        => self::menu_item_input_schema( true ),
			'output_schema'       => self::menu_item_output_schema(),
			'execute_callback'    => array( __CLASS__, 'upsert_menu_item' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete menu item.
	 *
	 * @return array
	 */
	private static function delete_item_ability(): array {
		return array(
			'label'               => __( 'Delete Menu Item', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a menu item.', 'mpc-clearvibe-wp' ),
			'category'            => 'menus',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'menu_id'     => array(
						'type'        => 'integer',
						'description' => __( 'Menu term ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'menu_item_id' => array(
						'type'        => 'integer',
						'description' => __( 'Menu item (post) ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'menu_id', 'menu_item_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::menu_item_output_schema(),
			'execute_callback'    => array( __CLASS__, 'delete_menu_item' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Assign menu location.
	 *
	 * @return array
	 */
	private static function assign_location_ability(): array {
		return array(
			'label'               => __( 'Assign Menu Location', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Assigns a menu to a theme location.', 'mpc-clearvibe-wp' ),
			'category'            => 'menus',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'location' => array(
						'type'        => 'string',
						'description' => __( 'Theme location slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'menu_id'  => array(
						'type'        => array( 'integer', 'null' ),
						'description' => __( 'Menu ID to assign, or null to remove.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'location' ),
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
			'execute_callback'    => array( __CLASS__, 'assign_location' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Menu item input schema.
	 *
	 * @param boolean $include_id Include menu_item_id.
	 * @return array
	 */
	private static function menu_item_input_schema( bool $include_id = false ): array {
		$properties = array(
			'menu_id'     => array(
				'type'        => 'integer',
				'description' => __( 'Menu term ID.', 'mpc-clearvibe-wp' ),
				'minimum'     => 1,
			),
			'type'        => array(
				'type'        => 'string',
				'description' => __( 'Item type: custom, post_type, or taxonomy.', 'mpc-clearvibe-wp' ),
				'default'     => 'custom',
				'enum'        => array( 'custom', 'post_type', 'taxonomy' ),
			),
			'object'      => array(
				'type'        => 'string',
				'description' => __( 'Object type, e.g. page, category, or custom for custom links.', 'mpc-clearvibe-wp' ),
				'default'     => 'custom',
			),
			'object_id'   => array(
				'type'        => 'integer',
				'description' => __( 'Object ID when type is not custom.', 'mpc-clearvibe-wp' ),
				'default'     => 0,
			),
			'title'       => array(
				'type'        => 'string',
				'description' => __( 'Menu item title.', 'mpc-clearvibe-wp' ),
				'minLength'   => 1,
			),
			'url'         => array(
				'type'        => 'string',
				'description' => __( 'Custom URL.', 'mpc-clearvibe-wp' ),
				'default'     => '',
			),
			'parent'      => array(
				'type'        => 'integer',
				'description' => __( 'Parent menu item ID.', 'mpc-clearvibe-wp' ),
				'default'     => 0,
			),
		);

		if ( $include_id ) {
			$properties['menu_item_id'] = array(
				'type'        => 'integer',
				'description' => __( 'Menu item (post) ID. Required for update.', 'mpc-clearvibe-wp' ),
				'minimum'     => 1,
			);
		}

		$required = array( 'menu_id', 'title' );

		return array(
			'type'                 => 'object',
			'properties'           => $properties,
			'required'             => $required,
			'additionalProperties' => false,
		);
	}

	/**
	 * Menu item output schema.
	 *
	 * @return array
	 */
	private static function menu_item_output_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'success' => array( 'type' => 'boolean' ),
				'id'      => array( 'type' => 'integer' ),
				'menu_id' => array( 'type' => 'integer' ),
				'title'   => array( 'type' => 'string' ),
				'url'     => array( 'type' => 'string' ),
				'message' => array( 'type' => 'string' ),
			),
			'required'   => array( 'success', 'message' ),
		);
	}

	/**
	 * Execute list menus.
	 *
	 * @return array
	 */
	public static function list_menus(): array {
		$menus = wp_get_nav_menus();
		$locations = get_nav_menu_locations();
		$items = array();

		foreach ( $menus as $menu ) {
			$assigned = array_search( (int) $menu->term_id, $locations, true );
			$items[]  = array(
				'id'       => (int) $menu->term_id,
				'name'     => $menu->name,
				'slug'     => $menu->slug,
				'location' => false === $assigned ? '' : (string) $assigned,
			);
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute get menu items.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_menu_items( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$menu_id = isset( $input['menu_id'] ) ? (int) $input['menu_id'] : 0;

		if ( ! get_term( $menu_id, 'nav_menu' ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Menu not found.', 'mpc-clearvibe-wp' ) );
		}

		$raw_items = wp_get_nav_menu_items( $menu_id );
		$items     = array();

		if ( ! empty( $raw_items ) && ! is_wp_error( $raw_items ) ) {
			foreach ( $raw_items as $item ) {
				$items[] = self::format_menu_item( $item );
			}
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Format a menu item.
	 *
	 * @param object $item Menu item object.
	 * @return array
	 */
	private static function format_menu_item( object $item ): array {
		return array(
			'id'        => (int) $item->ID,
			'title'     => $item->title,
			'url'       => $item->url,
			'type'      => $item->type,
			'object_id' => (int) $item->object_id,
			'parent'    => (int) $item->menu_item_parent,
			'position'  => (int) $item->menu_order,
		);
	}

	/**
	 * Execute create menu.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_menu( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$name  = sanitize_text_field( $input['name'] ?? '' );

		if ( '' === $name ) {
			return new \WP_Error( 'simple_press_mpc_missing_name', __( 'Menu name is required.', 'mpc-clearvibe-wp' ) );
		}

		$menu_id = wp_create_nav_menu( $name );
		if ( is_wp_error( $menu_id ) ) {
			return $menu_id;
		}

		$menu = get_term( $menu_id, 'nav_menu' );
		return array(
			'success' => true,
			'id'      => (int) $menu_id,
			'name'    => $menu ? $menu->name : $name,
			'message' => __( 'Menu created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete menu.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_menu( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$menu_id = isset( $input['menu_id'] ) ? (int) $input['menu_id'] : 0;

		$menu = get_term( $menu_id, 'nav_menu' );
		if ( ! $menu || is_wp_error( $menu ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Menu not found.', 'mpc-clearvibe-wp' ) );
		}

		$result = wp_delete_nav_menu( $menu_id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( false === $result ) {
			return new \WP_Error( 'simple_press_mpc_delete_failed', __( 'Could not delete menu.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'message' => __( 'Menu deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Build menu item args.
	 *
	 * @param array $input Input data.
	 * @return array
	 */
	private static function build_menu_item_args( array $input ): array {
		$args = array(
			'menu-item-title'  => $input['title'] ?? '',
			'menu-item-type'   => $input['type'] ?? 'custom',
			'menu-item-object' => $input['object'] ?? 'custom',
			'menu-item-object-id' => isset( $input['object_id'] ) ? (int) $input['object_id'] : 0,
			'menu-item-parent-id' => isset( $input['parent'] ) ? (int) $input['parent'] : 0,
			'menu-item-url'    => $input['url'] ?? '',
			'menu-item-status' => 'publish',
		);

		if ( ! empty( $input['menu_item_id'] ) ) {
			$args['menu-item-db-id'] = (int) $input['menu_item_id'];
		}

		return $args;
	}

	/**
	 * Execute add menu item.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function add_menu_item( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$menu_id = isset( $input['menu_id'] ) ? (int) $input['menu_id'] : 0;

		if ( ! get_term( $menu_id, 'nav_menu' ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Menu not found.', 'mpc-clearvibe-wp' ) );
		}

		$item_ids = wp_update_nav_menu_item( $menu_id, 0, self::build_menu_item_args( $input ) );
		if ( is_wp_error( $item_ids ) ) {
			return $item_ids;
		}

		$item = get_post( $item_ids );
		return array(
			'success' => true,
			'id'      => (int) $item_ids,
			'menu_id' => $menu_id,
			'title'   => $item ? $item->post_title : '',
			'url'     => $input['url'] ?? '',
			'message' => __( 'Menu item added.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute update menu item.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_menu_item( $input = null ): array|\WP_Error {
		$input        = is_array( $input ) ? $input : array();
		$menu_id      = isset( $input['menu_id'] ) ? (int) $input['menu_id'] : 0;
		$menu_item_id = isset( $input['menu_item_id'] ) ? (int) $input['menu_item_id'] : 0;

		if ( ! get_term( $menu_id, 'nav_menu' ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Menu not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! get_post( $menu_item_id ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Menu item not found.', 'mpc-clearvibe-wp' ) );
		}

		$args = self::build_menu_item_args( $input );

		$item_ids = wp_update_nav_menu_item( $menu_id, $menu_item_id, $args );
		if ( is_wp_error( $item_ids ) ) {
			return $item_ids;
		}

		$item = get_post( $item_ids );
		return array(
			'success' => true,
			'id'      => (int) $item_ids,
			'menu_id' => $menu_id,
			'title'   => $item ? $item->post_title : '',
			'url'     => $input['url'] ?? '',
			'message' => __( 'Menu item updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute upsert menu item.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function upsert_menu_item( $input = null ): array|\WP_Error {
		$input        = is_array( $input ) ? $input : array();
		$menu_item_id = isset( $input['menu_item_id'] ) ? (int) $input['menu_item_id'] : 0;

		if ( $menu_item_id && get_post( $menu_item_id ) ) {
			return self::update_menu_item( $input );
		}

		return self::add_menu_item( $input );
	}

	/**
	 * Execute delete menu item.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_menu_item( $input = null ): array|\WP_Error {
		$input        = is_array( $input ) ? $input : array();
		$menu_id      = isset( $input['menu_id'] ) ? (int) $input['menu_id'] : 0;
		$menu_item_id = isset( $input['menu_item_id'] ) ? (int) $input['menu_item_id'] : 0;

		if ( ! get_term( $menu_id, 'nav_menu' ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Menu not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! get_post( $menu_item_id ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Menu item not found.', 'mpc-clearvibe-wp' ) );
		}

		wp_delete_post( $menu_item_id, true );

		return array(
			'success' => true,
			'id'      => $menu_item_id,
			'menu_id' => $menu_id,
			'title'   => '',
			'url'     => '',
			'message' => __( 'Menu item deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute assign location.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function assign_location( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$location = $input['location'] ?? '';
		$menu_id  = $input['menu_id'] ?? null;

		$locations = get_theme_mod( 'nav_menu_locations' );
		if ( ! is_array( $locations ) ) {
			$locations = array();
		}

		if ( null === $menu_id ) {
			unset( $locations[ $location ] );
			$message = __( 'Menu location cleared.', 'mpc-clearvibe-wp' );
		} else {
			$locations[ $location ] = (int) $menu_id;
			$message = __( 'Menu location assigned.', 'mpc-clearvibe-wp' );
		}

		set_theme_mod( 'nav_menu_locations', $locations );

		return array(
			'success' => true,
			'message' => $message,
		);
	}
}
