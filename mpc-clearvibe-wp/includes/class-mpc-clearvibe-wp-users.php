<?php
/**
 * User abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Users abilities.
 */
class MPC_ClearVibe_WP_Users {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/users-list'                              => self::list_ability(),
			'mpc-clearvibe-wp/users-get'                               => self::get_ability(),
			'mpc-clearvibe-wp/users-create'                            => self::create_ability(),
			'mpc-clearvibe-wp/users-update'                            => self::update_ability(),
			'mpc-clearvibe-wp/users-delete'                            => self::delete_ability(),
			'mpc-clearvibe-wp/users-list-roles'                        => self::list_roles_ability(),
			'mpc-clearvibe-wp/users-get-role'                          => self::get_role_ability(),
			'mpc-clearvibe-wp/users-create-role'                       => self::create_role_ability(),
			'mpc-clearvibe-wp/users-delete-role'                       => self::delete_role_ability(),
			'mpc-clearvibe-wp/users-add-role-cap'                      => self::add_role_cap_ability(),
			'mpc-clearvibe-wp/users-remove-role-cap'                   => self::remove_role_cap_ability(),
			'mpc-clearvibe-wp/users-list-user-caps'                    => self::list_user_caps_ability(),
			'mpc-clearvibe-wp/users-create-restricted-application-password' => self::create_app_password_ability(),
			'mpc-clearvibe-wp/users-revoke-current-application-password'    => self::revoke_app_password_ability(),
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
	 * List users.
	 *
	 * @return array
	 */
	private static function list_ability(): array {
		return array(
			'label'               => __( 'List Users', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists WordPress users.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'per_page' => array(
						'type'        => 'integer',
						'description' => __( 'Number of users per page.', 'mpc-clearvibe-wp' ),
						'default'     => 20,
						'minimum'     => 1,
						'maximum'     => 100,
					),
					'page'     => array(
						'type'        => 'integer',
						'description' => __( 'Page number.', 'mpc-clearvibe-wp' ),
						'default'     => 1,
						'minimum'     => 1,
					),
					'role'     => array(
						'type'        => 'string',
						'description' => __( 'Filter by role.', 'mpc-clearvibe-wp' ),
					),
					'orderby'  => array(
						'type'        => 'string',
						'description' => __( 'Order by field.', 'mpc-clearvibe-wp' ),
						'default'     => 'ID',
					),
					'order'    => array(
						'type'        => 'string',
						'description' => __( 'Sort order.', 'mpc-clearvibe-wp' ),
						'default'     => 'ASC',
						'enum'        => array( 'ASC', 'DESC' ),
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
								'id'           => array( 'type' => 'integer' ),
								'login'        => array( 'type' => 'string' ),
								'email'        => array( 'type' => 'string' ),
								'display_name' => array( 'type' => 'string' ),
								'roles'        => array(
									'type'  => 'array',
									'items' => array( 'type' => 'string' ),
								),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_users' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'list_users' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get user.
	 *
	 * @return array
	 */
	private static function get_ability(): array {
		return array(
			'label'               => __( 'Get User', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Retrieves a single user by ID or login.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'    => array(
						'type'        => 'integer',
						'description' => __( 'User ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'login' => array(
						'type'        => 'string',
						'description' => __( 'User login.', 'mpc-clearvibe-wp' ),
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => self::user_output_schema(),
			'execute_callback'    => array( __CLASS__, 'get_user' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'list_users' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create user.
	 *
	 * @return array
	 */
	private static function create_ability(): array {
		return array(
			'label'               => __( 'Create User', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a new WordPress user.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => self::user_input_schema( true ),
			'output_schema'       => self::user_output_schema(),
			'execute_callback'    => array( __CLASS__, 'create_user' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'create_users' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update user.
	 *
	 * @return array
	 */
	private static function update_ability(): array {
		return array(
			'label'               => __( 'Update User', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates an existing WordPress user.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => self::user_input_schema( false ),
			'output_schema'       => self::user_output_schema(),
			'execute_callback'    => array( __CLASS__, 'update_user' ),
			'permission_callback' => function ( $input = null ) {
				$input = is_array( $input ) ? $input : array();
				$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
				return current_user_can( 'edit_user', $id );
			},
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete user.
	 *
	 * @return array
	 */
	private static function delete_ability(): array {
		return array(
			'label'               => __( 'Delete User', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a WordPress user and optionally reassigns content.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'       => array(
						'type'        => 'integer',
						'description' => __( 'User ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'reassign' => array(
						'type'        => array( 'integer', 'null' ),
						'description' => __( 'User ID to reassign content to, or null to delete content.', 'mpc-clearvibe-wp' ),
						'default'     => null,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::user_output_schema(),
			'execute_callback'    => array( __CLASS__, 'delete_user' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'delete_users' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Create restricted application password.
	 *
	 * @return array
	 */
	private static function create_app_password_ability(): array {
		return array(
			'label'               => __( 'Create Restricted Application Password', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates an application password limited to the given ability categories or names. Those scopes are enforced on later MCP calls.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name'   => array(
						'type'        => 'string',
						'description' => __( 'Name of the application.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'scopes' => array(
						'type'        => 'array',
						'description' => __( 'Allowed categories (content), ability names (mpc-clearvibe-wp/content-list-posts), the plugin namespace, or *.', 'mpc-clearvibe-wp' ),
						'items'       => array( 'type' => 'string' ),
						'minItems'    => 1,
					),
					'recipient_public_key' => array(
						'type'        => 'string',
						'description' => __( 'Optional base64-encoded libsodium public key. If provided, the password is returned as a sealed box and can only be decrypted with the matching private key.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'name', 'scopes' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'user_id' => array( 'type' => 'integer' ),
					'uuid'    => array( 'type' => 'string' ),
					'name'    => array( 'type' => 'string' ),
					'password' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'create_app_password' ),
			'permission_callback' => function () {
				$user_id = get_current_user_id();
				return wp_is_application_passwords_available() && current_user_can( 'edit_user', $user_id );
			},
			'meta'                => self::meta(),
		);
	}

	/**
	 * Revoke current application password.
	 *
	 * @return array
	 */
	private static function revoke_app_password_ability(): array {
		return array(
			'label'               => __( 'Revoke Current Application Password', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Revokes the application password used for the current request.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'uuid'    => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'revoke_app_password' ),
			'permission_callback' => function () {
				$user_id = get_current_user_id();
				return wp_is_application_passwords_available() && current_user_can( 'edit_user', $user_id );
			},
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List roles.
	 *
	 * @return array
	 */
	private static function list_roles_ability(): array {
		return array(
			'label'               => __( 'List Roles', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists all WordPress roles and their capabilities.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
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
								'name'          => array( 'type' => 'string' ),
								'display_name'  => array( 'type' => 'string' ),
								'capabilities'  => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_roles' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_users' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get role.
	 *
	 * @return array
	 */
	private static function get_role_ability(): array {
		return array(
			'label'               => __( 'Get Role', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns capabilities for a specific role.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'role' => array(
						'type'        => 'string',
						'description' => __( 'Role slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'role' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'      => array( 'type' => 'boolean' ),
					'name'         => array( 'type' => 'string' ),
					'display_name' => array( 'type' => 'string' ),
					'capabilities' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_role' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_users' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create role.
	 *
	 * @return array
	 */
	private static function create_role_ability(): array {
		return array(
			'label'               => __( 'Create Role', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a new role with the given capabilities.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'role'         => array(
						'type'        => 'string',
						'description' => __( 'New role slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'display_name' => array(
						'type'        => 'string',
						'description' => __( 'Human-readable role name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'capabilities' => array(
						'type'        => 'array',
						'description' => __( 'Initial capabilities.', 'mpc-clearvibe-wp' ),
						'items'       => array( 'type' => 'string' ),
						'default'     => array(),
					),
				),
				'required'             => array( 'role', 'display_name' ),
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
			'execute_callback'    => array( __CLASS__, 'create_role' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_users' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete role.
	 *
	 * @return array
	 */
	private static function delete_role_ability(): array {
		return array(
			'label'               => __( 'Delete Role', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a custom role.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'role' => array(
						'type'        => 'string',
						'description' => __( 'Role slug to delete.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'role' ),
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
			'execute_callback'    => array( __CLASS__, 'delete_role' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_users' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Add role capability.
	 *
	 * @return array
	 */
	private static function add_role_cap_ability(): array {
		return array(
			'label'               => __( 'Add Role Capability', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Adds a capability to a role.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'role' => array(
						'type'        => 'string',
						'description' => __( 'Role slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'cap'  => array(
						'type'        => 'string',
						'description' => __( 'Capability to add.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'role', 'cap' ),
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
			'execute_callback'    => array( __CLASS__, 'add_role_cap' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_users' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Remove role capability.
	 *
	 * @return array
	 */
	private static function remove_role_cap_ability(): array {
		return array(
			'label'               => __( 'Remove Role Capability', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Removes a capability from a role.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'role' => array(
						'type'        => 'string',
						'description' => __( 'Role slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'cap'  => array(
						'type'        => 'string',
						'description' => __( 'Capability to remove.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'role', 'cap' ),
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
			'execute_callback'    => array( __CLASS__, 'remove_role_cap' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_users' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List user capabilities.
	 *
	 * @return array
	 */
	private static function list_user_caps_ability(): array {
		return array(
			'label'               => __( 'List User Capabilities', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns all capabilities a user has, including those from roles.', 'mpc-clearvibe-wp' ),
			'category'            => 'users',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'User ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'      => array( 'type' => 'boolean' ),
					'id'           => array( 'type' => 'integer' ),
					'capabilities' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_user_caps' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'list_users' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * User output schema.
	 *
	 * @return array
	 */
	private static function user_output_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'success'      => array( 'type' => 'boolean' ),
				'id'           => array( 'type' => 'integer' ),
				'login'        => array( 'type' => 'string' ),
				'email'        => array( 'type' => 'string' ),
				'display_name' => array( 'type' => 'string' ),
				'roles'        => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
				'message'      => array( 'type' => 'string' ),
			),
			'required'   => array( 'success' ),
		);
	}

	/**
	 * User input schema.
	 *
	 * @param boolean $create Whether creating.
	 * @return array
	 */
	private static function user_input_schema( bool $create ): array {
		$properties = array(
			'id'           => array(
				'type'        => 'integer',
				'description' => __( 'User ID.', 'mpc-clearvibe-wp' ),
				'minimum'     => 1,
			),
			'user_login'   => array(
				'type'        => 'string',
				'description' => __( 'Username.', 'mpc-clearvibe-wp' ),
			),
			'user_email'   => array(
				'type'        => 'string',
				'description' => __( 'Email address.', 'mpc-clearvibe-wp' ),
				'format'      => 'email',
			),
			'user_pass'    => array(
				'type'        => 'string',
				'description' => __( 'Password.', 'mpc-clearvibe-wp' ),
			),
			'display_name' => array(
				'type'        => 'string',
				'description' => __( 'Display name.', 'mpc-clearvibe-wp' ),
			),
			'role'         => array(
				'type'        => 'string',
				'description' => __( 'User role.', 'mpc-clearvibe-wp' ),
			),
			'first_name'   => array(
				'type'        => 'string',
				'description' => __( 'First name.', 'mpc-clearvibe-wp' ),
			),
			'last_name'    => array(
				'type'        => 'string',
				'description' => __( 'Last name.', 'mpc-clearvibe-wp' ),
			),
		);

		if ( $create ) {
			unset( $properties['id'] );
			$required = array( 'user_login', 'user_email' );
		} else {
			$required = array( 'id' );
		}

		return array(
			'type'                 => 'object',
			'properties'           => $properties,
			'required'             => $required,
			'additionalProperties' => false,
		);
	}

	/**
	 * Format user data.
	 *
	 * @param \WP_User $user User object.
	 * @return array
	 */
	private static function format_user( \WP_User $user ): array {
		return array(
			'id'           => (int) $user->ID,
			'login'        => $user->user_login,
			'email'        => $user->user_email,
			'display_name' => $user->display_name,
			'roles'        => $user->roles,
		);
	}

	/**
	 * Execute list users.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_users( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 20;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;
		$role     = isset( $input['role'] ) ? sanitize_text_field( $input['role'] ) : '';

		$args = array(
			'number'  => $per_page,
			'offset'  => ( $page - 1 ) * $per_page,
			'orderby' => isset( $input['orderby'] ) ? sanitize_text_field( $input['orderby'] ) : 'ID',
			'order'   => isset( $input['order'] ) ? sanitize_text_field( $input['order'] ) : 'ASC',
		);

		if ( $role ) {
			$args['role'] = $role;
		}

		$query = new \WP_User_Query( $args );
		$items = array();

		foreach ( $query->get_results() as $user ) {
			$items[] = self::format_user( $user );
		}

		return array(
			'success' => true,
			'total'   => (int) $query->get_total(),
			'items'   => $items,
		);
	}

	/**
	 * Execute get user.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_user( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();

		if ( ! empty( $input['id'] ) ) {
			$user = get_userdata( (int) $input['id'] );
		} elseif ( ! empty( $input['login'] ) ) {
			$user = get_user_by( 'login', sanitize_text_field( $input['login'] ) );
		} else {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_id', __( 'User ID or login is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! $user ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'User not found.', 'mpc-clearvibe-wp' ) );
		}

		return array_merge(
			array( 'success' => true ),
			self::format_user( $user ),
			array( 'message' => '' )
		);
	}

	/**
	 * Execute create user.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_user( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();

		if ( ! empty( $input['role'] ) ) {
			$role_check = MPC_ClearVibe_WP_Security::assert_can_assign_role( (string) $input['role'] );
			if ( is_wp_error( $role_check ) ) {
				return $role_check;
			}
		}

		// A scoped bot must not choose the new account's password — that
		// would mint a credential the bot could use on wp-login, outside
		// its scope. It gets a generated password it never learns instead.
		if ( MPC_ClearVibe_WP_Security::current_app_password_is_scoped() && ! empty( $input['user_pass'] ) ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_scoped_identity_denied',
				__( 'Scoped bot passwords cannot set passwords on created accounts.', 'mpc-clearvibe-wp' )
			);
		}

		$userdata = array(
			'user_login'   => $input['user_login'] ?? '',
			'user_email'   => $input['user_email'] ?? '',
			'user_pass'    => $input['user_pass'] ?? wp_generate_password(),
			'display_name' => $input['display_name'] ?? '',
			'first_name'   => $input['first_name'] ?? '',
			'last_name'    => $input['last_name'] ?? '',
		);

		if ( ! empty( $input['role'] ) ) {
			$userdata['role'] = $input['role'];
		}

		$user_id = wp_insert_user( $userdata );
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		$user = get_userdata( $user_id );
		return array_merge(
			array( 'success' => true ),
			self::format_user( $user ),
			array( 'message' => __( 'User created.', 'mpc-clearvibe-wp' ) )
		);
	}

	/**
	 * Execute update user.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_user( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		if ( ! get_userdata( $id ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'User not found.', 'mpc-clearvibe-wp' ) );
		}

		// Scoped bot passwords may manage profiles but never identity or
		// credentials — changing user_pass/user_email/role would let the
		// bot take over the owner's account and escape its scope entirely
		// through regular wp-login authentication.
		if ( MPC_ClearVibe_WP_Security::current_app_password_is_scoped() ) {
			foreach ( array( 'user_pass', 'user_email', 'role' ) as $sensitive ) {
				if ( ! empty( $input[ $sensitive ] ) ) {
					return new \WP_Error(
						'mpc_clearvibe_wp_scoped_identity_denied',
						__( 'Scoped bot passwords cannot change user credentials, email addresses, or roles.', 'mpc-clearvibe-wp' )
					);
				}
			}
		}

		$userdata = array( 'ID' => $id );
		$fields   = array( 'user_email', 'user_pass', 'display_name', 'first_name', 'last_name' );
		foreach ( $fields as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$userdata[ $field ] = $input[ $field ];
			}
		}

		if ( ! empty( $input['role'] ) ) {
			$role_check = MPC_ClearVibe_WP_Security::assert_can_assign_role( (string) $input['role'] );
			if ( is_wp_error( $role_check ) ) {
				return $role_check;
			}
			$userdata['role'] = $input['role'];
		}

		$user_id = wp_update_user( $userdata );
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		$user = get_userdata( $user_id );
		return array_merge(
			array( 'success' => true ),
			self::format_user( $user ),
			array( 'message' => __( 'User updated.', 'mpc-clearvibe-wp' ) )
		);
	}

	/**
	 * Execute delete user.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_user( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$id       = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$reassign = $input['reassign'] ?? null;

		if ( ! get_userdata( $id ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'User not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( $id === get_current_user_id() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cannot_delete_self', __( 'You cannot delete your own user account.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! current_user_can( 'delete_user', $id ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_forbidden', __( 'You cannot delete this user.', 'mpc-clearvibe-wp' ) );
		}

		$reassign_id = null !== $reassign ? (int) $reassign : null;

		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}

		$result = wp_delete_user( $id, $reassign_id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_delete_failed', __( 'Failed to delete user.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'id'      => $id,
			'login'   => '',
			'email'   => '',
			'message' => __( 'User deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute create app password.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_app_password( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();

		return self::create_app_password_for_user(
			get_current_user_id(),
			(string) ( $input['name'] ?? '' ),
			$input['scopes'] ?? array(),
			(string) ( $input['recipient_public_key'] ?? '' )
		);
	}

	/**
	 * Create a scoped application password for a user.
	 *
	 * @param int                  $user_id    User ID.
	 * @param string               $name       Password label.
	 * @param mixed                $scopes     Raw scopes.
	 * @param string               $public_key Optional seal key.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function create_app_password_for_user( int $user_id, string $name, $scopes, string $public_key = '' ): array|\WP_Error {
		if ( $user_id < 1 || ! get_userdata( $user_id ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_user_not_found', __( 'User not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! class_exists( 'WP_Application_Passwords' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_app_passwords_unavailable', __( 'Application passwords are not available.', 'mpc-clearvibe-wp' ) );
		}

		$name = sanitize_text_field( $name );
		if ( '' === $name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_name', __( 'A bot name is required.', 'mpc-clearvibe-wp' ) );
		}

		$scopes = MPC_ClearVibe_WP_Security::sanitize_scopes( $scopes );
		if ( is_wp_error( $scopes ) ) {
			return $scopes;
		}

		// A scoped bot may only mint passwords inside its own scope —
		// otherwise it could request '*' and escape.
		$scope_check = MPC_ClearVibe_WP_Security::assert_scopes_within_current( $scopes );
		if ( is_wp_error( $scope_check ) ) {
			return $scope_check;
		}

		$args = array(
			'name'   => $name,
			'app_id' => 'mpc-clearvibe-wp:' . implode( ',', $scopes ),
		);

		$result = \WP_Application_Passwords::create_new_application_password( $user_id, $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$password = $result[0] ?? '';
		$uuid     = $result[1]['uuid'] ?? '';

		if ( '' !== $public_key ) {
			$sealed = MPC_ClearVibe_WP_Security::seal_application_password( (string) $password, $public_key );
			if ( is_wp_error( $sealed ) ) {
				if ( '' !== $uuid ) {
					\WP_Application_Passwords::delete_application_password( $user_id, $uuid );
				}
				return $sealed;
			}
			$password = $sealed;
		}

		return array(
			'success'  => true,
			'user_id'  => $user_id,
			'uuid'     => $uuid,
			'name'     => $result[1]['name'] ?? $name,
			'scopes'   => $scopes,
			'password' => $password,
		);
	}

	/**
	 * Execute revoke current app password.
	 *
	 * @return array|\WP_Error
	 */
	public static function revoke_app_password(): array|\WP_Error {
		if ( ! class_exists( 'WP_Application_Passwords' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_app_passwords_unavailable', __( 'Application passwords are not available.', 'mpc-clearvibe-wp' ) );
		}

		$user_id = get_current_user_id();
		$uuid    = MPC_ClearVibe_WP_Security::current_application_password_uuid();

		if ( ! $uuid && isset( $_SERVER['HTTP_X_APPLICATION_PASSWORD_UUID'] ) ) {
			$uuid = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_APPLICATION_PASSWORD_UUID'] ) );
		}

		if ( ! $uuid ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_no_app_password',
				__( 'This request is not authenticated with an application password.', 'mpc-clearvibe-wp' )
			);
		}

		$deleted = \WP_Application_Passwords::delete_application_password( $user_id, $uuid );
		if ( is_wp_error( $deleted ) ) {
			return $deleted;
		}

		MPC_ClearVibe_WP_Security::clear_current_application_password();

		return array(
			'success' => true,
			'uuid'    => $uuid,
			'message' => __( 'Application password revoked.', 'mpc-clearvibe-wp' ),
		);
	}

	/* ============================================================
	 * Role and capability callbacks
	 * ============================================================ */

	/**
	 * Execute list roles.
	 *
	 * @return array
	 */
	public static function list_roles(): array {
		$roles = wp_roles()->roles;
		$items = array();

		foreach ( $roles as $name => $role ) {
			$items[] = array(
				'name'         => $name,
				'display_name' => $role['name'] ?? $name,
				'capabilities' => array_keys( array_filter( (array) ( $role['capabilities'] ?? array() ) ) ),
			);
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute get role.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_role( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$role  = $input['role'] ?? '';

		$roles = wp_roles()->roles;
		if ( ! isset( $roles[ $role ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_role_not_found', __( 'Role not found.', 'mpc-clearvibe-wp' ) );
		}

		$data = $roles[ $role ];
		return array(
			'success'      => true,
			'name'         => $role,
			'display_name' => $data['name'] ?? $role,
			'capabilities' => array_keys( array_filter( (array) ( $data['capabilities'] ?? array() ) ) ),
		);
	}

	/**
	 * Execute create role.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_role( $input = null ): array|\WP_Error {
		$input        = is_array( $input ) ? $input : array();
		$role         = $input['role'] ?? '';
		$display_name = $input['display_name'] ?? '';
		$caps         = $input['capabilities'] ?? array();

		if ( ! $role || ! $display_name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_args', __( 'Role and display name are required.', 'mpc-clearvibe-wp' ) );
		}

		$capabilities = array();
		foreach ( (array) $caps as $cap ) {
			$cap = sanitize_key( (string) $cap );
			if ( '' === $cap ) {
				continue;
			}
			$cap_check = MPC_ClearVibe_WP_Security::assert_can_grant_cap( $cap );
			if ( is_wp_error( $cap_check ) ) {
				return $cap_check;
			}
			$capabilities[ $cap ] = true;
		}

		$result = add_role( sanitize_key( $role ), $display_name, $capabilities );
		if ( is_null( $result ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_role_exists', __( 'Role already exists.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'message' => __( 'Role created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete role.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_role( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$role  = $input['role'] ?? '';

		if ( ! $role ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_role', __( 'Role is required.', 'mpc-clearvibe-wp' ) );
		}

		$roles = wp_roles()->roles;
		if ( ! isset( $roles[ $role ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_role_not_found', __( 'Role not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( MPC_ClearVibe_WP_Security::is_builtin_role( $role ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_protected_role', __( 'Built-in roles cannot be deleted.', 'mpc-clearvibe-wp' ) );
		}

		remove_role( $role );

		return array(
			'success' => true,
			'message' => __( 'Role deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute add role capability.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function add_role_cap( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$role  = $input['role'] ?? '';
		$cap   = $input['cap'] ?? $input['capability'] ?? '';

		if ( ! $role || ! $cap ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_args', __( 'Role and capability are required.', 'mpc-clearvibe-wp' ) );
		}

		$role_obj = get_role( $role );
		if ( ! $role_obj ) {
			return new \WP_Error( 'mpc_clearvibe_wp_role_not_found', __( 'Role not found.', 'mpc-clearvibe-wp' ) );
		}

		$cap_check = MPC_ClearVibe_WP_Security::assert_can_grant_cap( (string) $cap );
		if ( is_wp_error( $cap_check ) ) {
			return $cap_check;
		}

		$role_obj->add_cap( sanitize_key( (string) $cap ) );

		return array(
			'success' => true,
			'message' => __( 'Capability added to role.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute remove role capability.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function remove_role_cap( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$role  = $input['role'] ?? '';
		$cap   = $input['cap'] ?? $input['capability'] ?? '';

		if ( ! $role || ! $cap ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_args', __( 'Role and capability are required.', 'mpc-clearvibe-wp' ) );
		}

		if ( 'administrator' === $role ) {
			return new \WP_Error( 'mpc_clearvibe_wp_protected_role', __( 'The administrator role cannot be modified this way.', 'mpc-clearvibe-wp' ) );
		}

		$role_obj = get_role( $role );
		if ( ! $role_obj ) {
			return new \WP_Error( 'mpc_clearvibe_wp_role_not_found', __( 'Role not found.', 'mpc-clearvibe-wp' ) );
		}

		$role_obj->remove_cap( sanitize_key( (string) $cap ) );

		return array(
			'success' => true,
			'message' => __( 'Capability removed from role.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute list user capabilities.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function list_user_caps( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$user_id = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return new \WP_Error( 'mpc_clearvibe_wp_user_not_found', __( 'User not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success'      => true,
			'id'           => $user_id,
			'capabilities' => array_keys( array_filter( (array) $user->allcaps ) ),
		);
	}
}
