<?php
/**
 * Widget abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widgets abilities.
 */
class MPC_ClearVibe_WP_Widgets {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/widgets-list-sidebars'    => self::list_sidebars_ability(),
			'mpc-clearvibe-wp/widgets-get-sidebar'      => self::get_sidebar_ability(),
			'mpc-clearvibe-wp/widgets-list-available'   => self::list_available_ability(),
			'mpc-clearvibe-wp/widgets-list-locations'   => self::list_locations_ability(),
			'mpc-clearvibe-wp/widgets-add-to-sidebar'   => self::add_to_sidebar_ability(),
			'mpc-clearvibe-wp/widgets-remove'           => self::remove_ability(),
			'mpc-clearvibe-wp/widgets-update'           => self::update_ability(),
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
	 * List sidebars.
	 *
	 * @return array
	 */
	private static function list_sidebars_ability(): array {
		return array(
			'label'               => __( 'List Sidebars', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists registered widget sidebars.', 'mpc-clearvibe-wp' ),
			'category'            => 'widgets',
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
								'id'          => array( 'type' => 'string' ),
								'name'        => array( 'type' => 'string' ),
								'description' => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_sidebars' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get sidebar.
	 *
	 * @return array
	 */
	private static function get_sidebar_ability(): array {
		return array(
			'label'               => __( 'Get Sidebar', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns widgets in a specific sidebar.', 'mpc-clearvibe-wp' ),
			'category'            => 'widgets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'string',
						'description' => __( 'Sidebar ID.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'string' ),
					'widgets' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				),
				'required'   => array( 'success', 'widgets' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_sidebar' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * List available widgets.
	 *
	 * @return array
	 */
	private static function list_available_ability(): array {
		return array(
			'label'               => __( 'List Available Widgets', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists all available widget types.', 'mpc-clearvibe-wp' ),
			'category'            => 'widgets',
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
								'id'          => array( 'type' => 'string' ),
								'name'        => array( 'type' => 'string' ),
								'description' => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_available_widgets' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * List widget locations.
	 *
	 * @return array
	 */
	private static function list_locations_ability(): array {
		return array(
			'label'               => __( 'List Widget Locations', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists registered widget locations (legacy sidebars).', 'mpc-clearvibe-wp' ),
			'category'            => 'widgets',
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
								'id'          => array( 'type' => 'string' ),
								'name'        => array( 'type' => 'string' ),
								'description' => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_sidebars' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Add widget to sidebar.
	 *
	 * @return array
	 */
	private static function add_to_sidebar_ability(): array {
		return array(
			'label'               => __( 'Add Widget to Sidebar', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Adds a widget instance to a sidebar.', 'mpc-clearvibe-wp' ),
			'category'            => 'widgets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'sidebar'       => array(
						'type'        => 'string',
						'description' => __( 'Sidebar ID.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'widget_base'   => array(
						'type'        => 'string',
						'description' => __( 'Widget base ID (e.g. text, recent-posts).', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'widget_data'   => array(
						'type'        => 'object',
						'description' => __( 'Widget instance settings.', 'mpc-clearvibe-wp' ),
						'default'     => array(),
					),
					'index'         => array(
						'type'        => 'integer',
						'description' => __( 'Optional instance index. If omitted, next available is used.', 'mpc-clearvibe-wp' ),
						'default'     => null,
					),
				),
				'required'             => array( 'sidebar', 'widget_base' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'widget_id' => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'add_to_sidebar' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( false ),
		);
	}

	/**
	 * Remove widget.
	 *
	 * @return array
	 */
	private static function remove_ability(): array {
		return array(
			'label'               => __( 'Remove Widget', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Removes a widget instance from a sidebar.', 'mpc-clearvibe-wp' ),
			'category'            => 'widgets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'sidebar'   => array(
						'type'        => 'string',
						'description' => __( 'Sidebar ID.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'widget_id' => array(
						'type'        => 'string',
						'description' => __( 'Widget instance ID.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'sidebar', 'widget_id' ),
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
			'execute_callback'    => array( __CLASS__, 'remove_widget' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Update widget.
	 *
	 * @return array
	 */
	private static function update_ability(): array {
		return array(
			'label'               => __( 'Update Widget', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates a widget instance settings.', 'mpc-clearvibe-wp' ),
			'category'            => 'widgets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'widget_id'   => array(
						'type'        => 'string',
						'description' => __( 'Widget instance ID.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'widget_data' => array(
						'type'        => 'object',
						'description' => __( 'New widget instance settings.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'widget_id', 'widget_data' ),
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
			'execute_callback'    => array( __CLASS__, 'update_widget' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Execute list sidebars.
	 *
	 * @return array
	 */
	public static function list_sidebars(): array {
		global $wp_registered_sidebars;

		$items = array();
		if ( is_array( $wp_registered_sidebars ) ) {
			foreach ( $wp_registered_sidebars as $id => $sidebar ) {
				$items[] = array(
					'id'          => $id,
					'name'        => $sidebar['name'] ?? $id,
					'description' => $sidebar['description'] ?? '',
				);
			}
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute get sidebar.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_sidebar( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = $input['id'] ?? '';

		$sidebars = get_option( 'sidebars_widgets' );
		if ( ! is_array( $sidebars ) ) {
			$sidebars = array();
		}

		$widgets = $sidebars[ $id ] ?? array();

		return array(
			'success' => true,
			'id'      => $id,
			'widgets' => array_values( (array) $widgets ),
		);
	}

	/**
	 * Execute list available widgets.
	 *
	 * @return array
	 */
	public static function list_available_widgets(): array {
		global $wp_registered_widgets;

		$items = array();
		if ( is_array( $wp_registered_widgets ) ) {
			foreach ( $wp_registered_widgets as $id => $widget ) {
				$items[] = array(
					'id'          => $id,
					'name'        => $widget['name'] ?? $id,
					'description' => '',
				);
			}
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute add widget to sidebar.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function add_to_sidebar( $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$sidebar     = $input['sidebar'] ?? '';
		$widget_base = $input['widget_base'] ?? '';
		$widget_data = $input['widget_data'] ?? array();
		$index       = isset( $input['index'] ) ? (int) $input['index'] : null;

		if ( ! $sidebar || ! $widget_base ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_args', __( 'Sidebar and widget base are required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! function_exists( 'retrieve_widgets' ) ) {
			require_once ABSPATH . 'wp-admin/includes/widgets.php';
		}

		global $wp_registered_sidebars;
		if ( empty( $wp_registered_sidebars[ $sidebar ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Sidebar not found.', 'mpc-clearvibe-wp' ) );
		}

		$widget_base = sanitize_key( $widget_base );
		if ( ! self::widget_base_exists( $widget_base ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Widget type not found.', 'mpc-clearvibe-wp' ) );
		}

		$sidebars = get_option( 'sidebars_widgets', array() );
		if ( ! is_array( $sidebars ) ) {
			$sidebars = array();
		}

		if ( ! isset( $sidebars[ $sidebar ] ) ) {
			$sidebars[ $sidebar ] = array();
		}

		$widget_option = get_option( 'widget_' . $widget_base, array() );
		if ( ! is_array( $widget_option ) ) {
			$widget_option = array();
		}

		if ( null === $index ) {
			$index = 1;
			while ( isset( $widget_option[ $index ] ) ) {
				++$index;
			}
		}

		$widget_option[ $index ] = $widget_data;
		$widget_id               = $widget_base . '-' . $index;

		$sidebars[ $sidebar ][] = $widget_id;

		update_option( 'sidebars_widgets', $sidebars );
		update_option( 'widget_' . $widget_base, $widget_option );

		return array(
			'success'   => true,
			'widget_id' => $widget_id,
			'message'   => __( 'Widget added.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute remove widget.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function remove_widget( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$sidebar   = $input['sidebar'] ?? '';
		$widget_id = $input['widget_id'] ?? '';

		if ( ! $sidebar || ! $widget_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_args', __( 'Sidebar and widget ID are required.', 'mpc-clearvibe-wp' ) );
		}

		$sidebars = get_option( 'sidebars_widgets', array() );
		if ( ! is_array( $sidebars ) || ! isset( $sidebars[ $sidebar ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Sidebar not found.', 'mpc-clearvibe-wp' ) );
		}

		$sidebars[ $sidebar ] = array_values( array_diff( $sidebars[ $sidebar ], array( $widget_id ) ) );
		update_option( 'sidebars_widgets', $sidebars );

		return array(
			'success' => true,
			'message' => __( 'Widget removed.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute update widget.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_widget( $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$widget_id   = $input['widget_id'] ?? '';
		$widget_data = $input['widget_data'] ?? array();

		if ( ! $widget_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_widget_id', __( 'Widget ID is required.', 'mpc-clearvibe-wp' ) );
		}

		$parts = explode( '-', $widget_id );
		$index = (int) array_pop( $parts );
		$base  = implode( '-', $parts );

		if ( ! $base || $index < 1 ) {
			return new \WP_Error( 'mpc_clearvibe_wp_invalid_widget_id', __( 'Invalid widget ID.', 'mpc-clearvibe-wp' ) );
		}

		$option = get_option( 'widget_' . $base, array() );
		if ( ! is_array( $option ) ) {
			$option = array();
		}

		$option[ $index ] = $widget_data;
		update_option( 'widget_' . $base, $option );

		return array(
			'success' => true,
			'message' => __( 'Widget updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Whether a widget id_base is registered.
	 *
	 * @param string $widget_base Widget id_base.
	 * @return bool
	 */
	private static function widget_base_exists( string $widget_base ): bool {
		global $wp_widget_factory;
		if ( isset( $wp_widget_factory ) && is_array( $wp_widget_factory->widgets ) ) {
			foreach ( $wp_widget_factory->widgets as $widget ) {
				if ( isset( $widget->id_base ) && $widget->id_base === $widget_base ) {
					return true;
				}
			}
		}

		return false;
	}
}
