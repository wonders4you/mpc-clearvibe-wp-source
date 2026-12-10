<?php
/**
 * Options abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Options abilities.
 */
class MPC_ClearVibe_WP_Options {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/options-get'             => self::get_ability(),
			'mpc-clearvibe-wp/options-update'          => self::update_ability(),
			'mpc-clearvibe-wp/options-list'            => self::list_ability(),
			'mpc-clearvibe-wp/options-add'             => self::add_ability(),
			'mpc-clearvibe-wp/options-delete'          => self::delete_ability(),
			'mpc-clearvibe-wp/options-set-autoload'    => self::set_autoload_ability(),
			'mpc-clearvibe-wp/options-list-autoloaded' => self::list_autoloaded_ability(),
			'mpc-clearvibe-wp/options-pluck'           => self::pluck_ability(),
			'mpc-clearvibe-wp/options-patch'          => self::patch_ability(),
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
	 * Get option.
	 *
	 * @return array
	 */
	private static function get_ability(): array {
		return array(
			'label'               => __( 'Get Option', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Retrieves a WordPress option value.', 'mpc-clearvibe-wp' ),
			'category'            => 'options',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'option' => array(
						'type'        => 'string',
						'description' => __( 'Option name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'default' => array(
						'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
						'description' => __( 'Default value if option does not exist.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'option' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'option'  => array( 'type' => 'string' ),
					'value'   => array( 'description' => __( 'Option value.', 'mpc-clearvibe-wp' ) ),
				),
				'required'   => array( 'success', 'option' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_option' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update option.
	 *
	 * @return array
	 */
	private static function update_ability(): array {
		return array(
			'label'               => __( 'Update Option', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates a WordPress option value.', 'mpc-clearvibe-wp' ),
			'category'            => 'options',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'option' => array(
						'type'        => 'string',
						'description' => __( 'Option name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'value'  => array(
						'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
						'description' => __( 'New option value.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'option', 'value' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'option'  => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'update_option' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true, true ),
		);
	}

	/**
	 * List options.
	 *
	 * @return array
	 */
	private static function list_ability(): array {
		return array(
			'label'               => __( 'List Options', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists WordPress options whose names start with a required prefix.', 'mpc-clearvibe-wp' ),
			'category'            => 'options',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'prefix'   => array(
						'type'        => 'string',
						'description' => __( 'Required option name prefix. Empty prefix is not allowed.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'per_page' => array(
						'type'        => 'integer',
						'description' => __( 'Number of options to return.', 'mpc-clearvibe-wp' ),
						'default'     => 100,
						'minimum'     => 1,
						'maximum'     => 1000,
					),
					'page'     => array(
						'type'        => 'integer',
						'description' => __( 'Page number.', 'mpc-clearvibe-wp' ),
						'default'     => 1,
						'minimum'     => 1,
					),
				),
				'required'             => array( 'prefix' ),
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
								'option' => array( 'type' => 'string' ),
								'value'  => array( 'description' => __( 'Option value.', 'mpc-clearvibe-wp' ) ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_options' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Check if option is safe.
	 *
	 * @param string $option Option name.
	 * @return bool
	 */
	public static function is_option_safe( string $option ): bool {
		return MPC_ClearVibe_WP_Security::is_option_safe( $option );
	}

	/**
	 * Check if option can be updated safely.
	 *
	 * @param string $option Option name.
	 * @return bool
	 */
	public static function is_option_updatable( string $option ): bool {
		return MPC_ClearVibe_WP_Security::is_option_updatable( $option );
	}

	/**
	 * Execute get option.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_option( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$option = trim( (string) ( $input['option'] ?? '' ) );

		if ( ! $option ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_option', __( 'Option name is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! self::is_option_safe( $option ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_option_blocked', __( 'This option cannot be accessed.', 'mpc-clearvibe-wp' ) );
		}

		$value = \get_option( $option, $input['default'] ?? false );

		return array(
			'success' => true,
			'option'  => $option,
			'value'   => $value,
		);
	}

	/**
	 * Execute update option.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_option( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$option = trim( (string) ( $input['option'] ?? '' ) );
		$value  = $input['value'] ?? null;

		if ( ! $option ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_option', __( 'Option name is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! self::is_option_updatable( $option ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_option_blocked', __( 'This option cannot be updated.', 'mpc-clearvibe-wp' ) );
		}

		\update_option( $option, $value );

		return array(
			'success' => true,
			'option'  => $option,
			'message' => __( 'Option updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute list options.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function list_options( $input = null ): array|\WP_Error {
		global $wpdb;

		$input  = is_array( $input ) ? $input : array();
		$prefix = isset( $input['prefix'] ) && is_string( $input['prefix'] ) ? trim( $input['prefix'] ) : '';
		if ( '' === $prefix ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_missing_prefix',
				__( 'A non-empty option prefix is required.', 'mpc-clearvibe-wp' )
			);
		}

		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 100;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;
		$offset   = ( $page - 1 ) * $per_page;

		$like  = $wpdb->esc_like( $prefix ) . '%';
		$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name ASC", $like ) );
		$names = is_array( $names ) ? $names : array();
		$names = array_values(
			array_filter(
				$names,
				static function ( $name ) {
					return MPC_ClearVibe_WP_Security::is_option_safe( (string) $name );
				}
			)
		);

		$total = count( $names );
		$slice = array_slice( $names, $offset, $per_page );
		$items = array();

		foreach ( $slice as $name ) {
			$items[] = array(
				'option' => $name,
				'value'  => \get_option( $name ),
			);
		}

		return array(
			'success' => true,
			'total'   => $total,
			'items'   => $items,
		);
	}

	/**
	 * Add option ability.
	 *
	 * @return array
	 */
	private static function add_ability(): array {
		return array(
			'label'               => __( 'Add Option', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Adds a new WordPress option. Fails if the option already exists.', 'mpc-clearvibe-wp' ),
			'category'            => 'options',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'option'   => array(
						'type'        => 'string',
						'description' => __( 'Option name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'value'    => array(
						'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
						'description' => __( 'Option value.', 'mpc-clearvibe-wp' ),
					),
					'autoload' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether the option should be autoloaded.', 'mpc-clearvibe-wp' ),
						'default'     => true,
					),
				),
				'required'             => array( 'option', 'value' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'option'  => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'add_option' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Delete option ability.
	 *
	 * @return array
	 */
	private static function delete_ability(): array {
		return array(
			'label'               => __( 'Delete Option', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a WordPress option.', 'mpc-clearvibe-wp' ),
			'category'            => 'options',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'option' => array(
						'type'        => 'string',
						'description' => __( 'Option name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'option' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'option'  => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'delete_option' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Set autoload ability.
	 *
	 * @return array
	 */
	private static function set_autoload_ability(): array {
		return array(
			'label'               => __( 'Set Option Autoload', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Changes whether an option is autoloaded on every request. Use carefully with large options.', 'mpc-clearvibe-wp' ),
			'category'            => 'options',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'option'   => array(
						'type'        => 'string',
						'description' => __( 'Option name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'autoload' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether to autoload the option.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'option', 'autoload' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'option'  => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'set_autoload' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * List autoloaded options ability.
	 *
	 * @return array
	 */
	private static function list_autoloaded_ability(): array {
		return array(
			'label'               => __( 'List Autoloaded Options', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists all autoloaded options. Large autoloaded options can slow down the site.', 'mpc-clearvibe-wp' ),
			'category'            => 'options',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'per_page' => array(
						'type'        => 'integer',
						'description' => __( 'Number of options to return.', 'mpc-clearvibe-wp' ),
						'default'     => 100,
						'minimum'     => 1,
						'maximum'     => 1000,
					),
					'page'     => array(
						'type'        => 'integer',
						'description' => __( 'Page number.', 'mpc-clearvibe-wp' ),
						'default'     => 1,
						'minimum'     => 1,
					),
					'prefix'   => array(
						'type'        => 'string',
						'description' => __( 'Optional name prefix filter.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
				),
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
								'option' => array( 'type' => 'string' ),
								'length' => array( 'type' => 'integer' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_autoloaded' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Execute add option.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function add_option( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$option = trim( (string) ( $input['option'] ?? '' ) );
		$value  = $input['value'] ?? null;
		$auto   = $input['autoload'] ?? true;

		if ( ! $option ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_option', __( 'Option name is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! MPC_ClearVibe_WP_Security::is_option_safe( $option ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_option_blocked', __( 'This option cannot be added.', 'mpc-clearvibe-wp' ) );
		}

		$autoload = (bool) $auto;

		$result = \add_option( $option, $value, '', $autoload ? 'yes' : 'no' );
		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_add_failed', __( 'Failed to add option. It may already exist.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'option'  => $option,
			'message' => __( 'Option added.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete option.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_option( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$option = trim( (string) ( $input['option'] ?? '' ) );

		if ( ! $option ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_option', __( 'Option name is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! MPC_ClearVibe_WP_Security::is_option_updatable( $option ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_option_blocked', __( 'This option cannot be deleted.', 'mpc-clearvibe-wp' ) );
		}

		$result = \delete_option( $option );
		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_delete_failed', __( 'Failed to delete option.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'option'  => $option,
			'message' => __( 'Option deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute set option autoload.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function set_autoload( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$option = trim( (string) ( $input['option'] ?? '' ) );
		$auto   = $input['autoload'] ?? true;

		if ( ! $option ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_option', __( 'Option name is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! MPC_ClearVibe_WP_Security::is_option_updatable( $option ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_option_blocked', __( 'This option cannot be updated.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! function_exists( 'wp_set_option_autoload' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_unsupported', __( 'wp_set_option_autoload is not available. WordPress 6.7+ is required.', 'mpc-clearvibe-wp' ) );
		}

		$result = \wp_set_option_autoload( $option, (bool) $auto );
		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_autoload_failed', __( 'Failed to update option autoload.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'option'  => $option,
			'message' => __( 'Option autoload updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute list autoloaded options.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_autoloaded( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 100;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;
		$prefix   = isset( $input['prefix'] ) ? trim( $input['prefix'] ) : '';
		$offset   = ( $page - 1 ) * $per_page;

		$all = wp_load_alloptions();
		if ( ! is_array( $all ) ) {
			$all = array();
		}

		$names = array_keys( $all );
		if ( '' !== $prefix ) {
			$names = array_filter(
				$names,
				static function ( $name ) use ( $prefix ) {
					return str_starts_with( $name, $prefix );
				}
			);
		}

		$names = array_values(
			array_filter(
				$names,
				static function ( $name ) {
					return MPC_ClearVibe_WP_Security::is_option_safe( (string) $name );
				}
			)
		);

		sort( $names );

		$total = count( $names );
		$slice = array_slice( $names, $offset, $per_page );
		$items = array();

		foreach ( $slice as $name ) {
			$raw = $all[ $name ];
			$items[] = array(
				'option' => $name,
				'length' => is_string( $raw ) ? strlen( $raw ) : 0,
			);
		}

		return array(
			'success' => true,
			'total'   => $total,
			'items'   => $items,
		);
	}

	/**
	 * Pluck a nested key from an option.
	 *
	 * @return array
	 */
	private static function pluck_ability(): array {
		return array(
			'label'               => __( 'Pluck Option Key', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Extracts a nested key from a scalar, array, or object option value using dot-notation.', 'mpc-clearvibe-wp' ),
			'category'            => 'options',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'option' => array(
						'type'        => 'string',
						'description' => __( 'Option name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'key'    => array(
						'type'        => 'string',
						'description' => __( 'Dot-notation key path, e.g. "section.field" or "0.name".', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'option', 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'option'  => array( 'type' => 'string' ),
					'key'     => array( 'type' => 'string' ),
					'value'   => array(
						'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
						'description' => __( 'Plucked value, or null if the key path does not exist.', 'mpc-clearvibe-wp' ),
					),
					'found'   => array( 'type' => 'boolean' ),
				),
				'required'   => array( 'success', 'found' ),
			),
			'execute_callback'    => array( __CLASS__, 'pluck_option' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Patch (surgical find-and-replace) an option value.
	 *
	 * @return array
	 */
	private static function patch_ability(): array {
		return array(
			'label'               => __( 'Patch Option', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Performs a surgical find-and-replace inside an option value without round-tripping the entire option. Strings, arrays, and objects are walked recursively.', 'mpc-clearvibe-wp' ),
			'category'            => 'options',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'option' => array(
						'type'        => 'string',
						'description' => __( 'Option name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'find'   => array(
						'type'        => 'string',
						'description' => __( 'String to find.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'replace' => array(
						'type'        => 'string',
						'description' => __( 'Replacement string.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
				),
				'required'             => array( 'option', 'find' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'    => array( 'type' => 'boolean' ),
					'option'     => array( 'type' => 'string' ),
					'replacements' => array( 'type' => 'integer' ),
					'message'    => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'patch_option' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true, true ),
		);
	}

	/**
	 * Execute pluck option.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function pluck_option( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$option = trim( (string) ( $input['option'] ?? '' ) );
		$key    = isset( $input['key'] ) ? (string) $input['key'] : '';

		if ( ! $option ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_option', __( 'Option name is required.', 'mpc-clearvibe-wp' ) );
		}
		if ( '' === $key ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_key', __( 'Key path is required.', 'mpc-clearvibe-wp' ) );
		}
		if ( ! self::is_option_safe( $option ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_option_blocked', __( 'This option cannot be accessed.', 'mpc-clearvibe-wp' ) );
		}

		$value = \get_option( $option, null );
		$found = false;

		$keys   = explode( '.', $key );
		$current = $value;

		foreach ( $keys as $k ) {
			if ( is_array( $current ) ) {
				if ( array_key_exists( $k, $current ) ) {
					$current = $current[ $k ];
					$found   = true;
					continue;
				}
				$found = false;
				break;
			}
			if ( is_object( $current ) ) {
				if ( property_exists( $current, $k ) ) {
					$current = $current->{$k};
					$found   = true;
					continue;
				}
				$found = false;
				break;
			}
			$found = false;
			break;
		}

		return array(
			'success' => true,
			'option'  => $option,
			'key'     => $key,
			'value'   => $found ? $current : null,
			'found'   => $found,
		);
	}

	/**
	 * Execute patch option.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function patch_option( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$option  = trim( (string) ( $input['option'] ?? '' ) );
		$find    = isset( $input['find'] ) ? (string) $input['find'] : '';
		$replace = isset( $input['replace'] ) ? (string) $input['replace'] : '';

		if ( ! $option ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_option', __( 'Option name is required.', 'mpc-clearvibe-wp' ) );
		}
		if ( '' === $find ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_find', __( 'Find string is required.', 'mpc-clearvibe-wp' ) );
		}
		if ( ! self::is_option_updatable( $option ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_option_blocked', __( 'This option cannot be updated.', 'mpc-clearvibe-wp' ) );
		}

		$value = \get_option( $option, null );
		$count = 0;

		$patched = self::recursive_replace( $value, $find, $replace, $count );

		if ( 0 === $count ) {
			return array(
				'success'      => true,
				'option'        => $option,
				'replacements'  => 0,
				'message'       => __( 'No matches found. Option was not modified.', 'mpc-clearvibe-wp' ),
			);
		}

		\update_option( $option, $patched );

		return array(
			'success'      => true,
			'option'        => $option,
			'replacements'  => $count,
			'message'       => sprintf(
				/* translators: %d: number of replacements. */
				_n( 'Replaced %d occurrence.', 'Replaced %d occurrences.', $count, 'mpc-clearvibe-wp' ),
				$count
			),
		);
	}

	/**
	 * Recursively find-and-replace in a value.
	 *
	 * @param mixed  $value   Current value.
	 * @param string $find    String to find.
	 * @param string $replace Replacement string.
	 * @param int    $count   Replacement counter (passed by reference).
	 * @return mixed Patched value.
	 */
	private static function recursive_replace( $value, string $find, string $replace, int &$count ) {
		if ( is_string( $value ) ) {
			if ( false !== strpos( $value, $find ) ) {
				$count  += substr_count( $value, $find );
				$value   = str_replace( $find, $replace, $value );
			}
			return $value;
		}

		if ( is_array( $value ) ) {
			foreach ( $value as $k => $v ) {
				$value[ $k ] = self::recursive_replace( $v, $find, $replace, $count );
			}
			return $value;
		}

		if ( is_object( $value ) ) {
			foreach ( get_object_vars( $value ) as $k => $v ) {
				$value->{$k} = self::recursive_replace( $v, $find, $replace, $count );
			}
			return $value;
		}

		return $value;
	}
}
