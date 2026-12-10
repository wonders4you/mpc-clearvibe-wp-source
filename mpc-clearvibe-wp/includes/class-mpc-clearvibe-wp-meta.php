<?php
/**
 * Meta abilities for posts, users, terms and comments.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta abilities.
 */
class MPC_ClearVibe_WP_Meta {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/meta-get-post-meta'      => self::meta_ability( 'get', 'post' ),
			'mpc-clearvibe-wp/meta-update-post-meta'   => self::meta_ability( 'update', 'post' ),
			'mpc-clearvibe-wp/meta-delete-post-meta'   => self::meta_ability( 'delete', 'post' ),
			'mpc-clearvibe-wp/meta-get-user-meta'      => self::meta_ability( 'get', 'user' ),
			'mpc-clearvibe-wp/meta-update-user-meta'   => self::meta_ability( 'update', 'user' ),
			'mpc-clearvibe-wp/meta-delete-user-meta'   => self::meta_ability( 'delete', 'user' ),
			'mpc-clearvibe-wp/meta-get-term-meta'      => self::meta_ability( 'get', 'term' ),
			'mpc-clearvibe-wp/meta-update-term-meta'   => self::meta_ability( 'update', 'term' ),
			'mpc-clearvibe-wp/meta-delete-term-meta'   => self::meta_ability( 'delete', 'term' ),
			'mpc-clearvibe-wp/meta-get-comment-meta'   => self::meta_ability( 'get', 'comment' ),
			'mpc-clearvibe-wp/meta-update-comment-meta' => self::meta_ability( 'update', 'comment' ),
			'mpc-clearvibe-wp/meta-delete-comment-meta' => self::meta_ability( 'delete', 'comment' ),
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
				'public'      => true,
				'annotations' => array(
					'readonly'    => $readonly,
					'destructive' => $destructive,
					'idempotent'  => $idempotent,
				),
			),
		);
	}

	/**
	 * Per-object-type configuration.
	 *
	 * @param string $object_type Object type: post, user, term or comment.
	 * @return array
	 */
	private static function object_config( string $object_type ): array {
		$configs = array(
			'post'    => array(
				'id_key'     => 'post_id',
				'id_desc'    => __( 'ID of the post.', 'mpc-clearvibe-wp' ),
				'cap'        => 'edit_post',
				'getter'     => 'get_post_meta',
				'updater'    => 'update_post_meta',
				'deleter'    => 'delete_post_meta',
				'object'     => __( 'Post', 'mpc-clearvibe-wp' ),
				'not_found'  => __( 'Post not found.', 'mpc-clearvibe-wp' ),
				'meta_label' => __( 'Post Meta', 'mpc-clearvibe-wp' ),
			),
			'user'    => array(
				'id_key'     => 'user_id',
				'id_desc'    => __( 'ID of the user.', 'mpc-clearvibe-wp' ),
				'cap'        => 'edit_user',
				'getter'     => 'get_user_meta',
				'updater'    => 'update_user_meta',
				'deleter'    => 'delete_user_meta',
				'object'     => __( 'User', 'mpc-clearvibe-wp' ),
				'not_found'  => __( 'User not found.', 'mpc-clearvibe-wp' ),
				'meta_label' => __( 'User Meta', 'mpc-clearvibe-wp' ),
			),
			'term'    => array(
				'id_key'     => 'term_id',
				'id_desc'    => __( 'ID of the term.', 'mpc-clearvibe-wp' ),
				'cap'        => 'edit_term',
				'getter'     => 'get_term_meta',
				'updater'    => 'update_term_meta',
				'deleter'    => 'delete_term_meta',
				'object'     => __( 'Term', 'mpc-clearvibe-wp' ),
				'not_found'  => __( 'Term not found.', 'mpc-clearvibe-wp' ),
				'meta_label' => __( 'Term Meta', 'mpc-clearvibe-wp' ),
			),
			'comment' => array(
				'id_key'     => 'comment_id',
				'id_desc'    => __( 'ID of the comment.', 'mpc-clearvibe-wp' ),
				'cap'        => 'edit_comment',
				'getter'     => 'get_comment_meta',
				'updater'    => 'update_comment_meta',
				'deleter'    => 'delete_comment_meta',
				'object'     => __( 'Comment', 'mpc-clearvibe-wp' ),
				'not_found'  => __( 'Comment not found.', 'mpc-clearvibe-wp' ),
				'meta_label' => __( 'Comment Meta', 'mpc-clearvibe-wp' ),
			),
		);

		return $configs[ $object_type ];
	}

	/**
	 * Build a meta ability definition.
	 *
	 * @param string $action      One of get, update, delete.
	 * @param string $object_type One of post, user, term, comment.
	 * @return array
	 */
	private static function meta_ability( string $action, string $object_type ): array {
		$cfg    = self::object_config( $object_type );
		$id_key = $cfg['id_key'];

		$properties = array(
			$id_key => array(
				'type'        => 'integer',
				'description' => $cfg['id_desc'],
				'minimum'     => 1,
			),
			'key'   => array(
				'type'        => 'string',
				'description' => __( 'Meta key.', 'mpc-clearvibe-wp' ),
				'minLength'   => 1,
			),
		);

		if ( 'get' === $action ) {
			$properties['single'] = array(
				'type'        => 'boolean',
				'description' => __( 'Return a single value.', 'mpc-clearvibe-wp' ),
				'default'     => true,
			);
		} elseif ( 'update' === $action ) {
			$properties['value'] = array(
				'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
				'description' => __( 'Meta value.', 'mpc-clearvibe-wp' ),
			);
		} else {
			$properties['value'] = array(
				'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
				'description' => __( 'Optional specific value to delete.', 'mpc-clearvibe-wp' ),
			);
		}

		$verbs = array(
			'get'    => __( 'Retrieves', 'mpc-clearvibe-wp' ),
			'update' => __( 'Adds or updates', 'mpc-clearvibe-wp' ),
			'delete' => __( 'Deletes', 'mpc-clearvibe-wp' ),
		);
		$names = array(
			'get'    => __( 'Get', 'mpc-clearvibe-wp' ),
			'update' => __( 'Update', 'mpc-clearvibe-wp' ),
			'delete' => __( 'Delete', 'mpc-clearvibe-wp' ),
		);

		return array(
			'label'               => sprintf(
				/* translators: 1: action verb, 2: meta object label. */
				__( '%1$s %2$s', 'mpc-clearvibe-wp' ),
				$names[ $action ],
				$cfg['meta_label']
			),
			'description'         => sprintf(
				/* translators: 1: action verb, 2: object name. */
				__( '%1$s %2$s meta by key. Protected meta keys (prefixed with an underscore) are rejected.', 'mpc-clearvibe-wp' ),
				$verbs[ $action ],
				strtolower( $cfg['object'] )
			),
			'category'            => 'meta',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => $properties,
				'required'             => array( $id_key, 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'value'   => array(
						'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
						'description' => __( 'Meta value.', 'mpc-clearvibe-wp' ),
					),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => static function ( $input = null ) use ( $action, $object_type ) {
				return MPC_ClearVibe_WP_Meta::run_meta( $input, $action, $object_type );
			},
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( $cfg['cap'], $id_key ),
			'meta'                => self::meta( 'get' === $action, 'get' !== $action ),
		);
	}

	/**
	 * Execute a meta operation.
	 *
	 * @param mixed  $input       Input data.
	 * @param string $action      get, update or delete.
	 * @param string $object_type post, user, term or comment.
	 * @return array|\WP_Error
	 */
	public static function run_meta( $input = null, string $action = 'get', string $object_type = 'post' ) {
		$input  = is_array( $input ) ? $input : array();
		$cfg    = self::object_config( $object_type );
		$id_key = $cfg['id_key'];
		$id     = isset( $input[ $id_key ] ) ? (int) $input[ $id_key ] : 0;
		$key    = isset( $input['key'] ) ? (string) $input['key'] : '';

		if ( $id <= 0 || ! self::object_exists( $object_type, $id ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', $cfg['not_found'] );
		}

		if ( '' === $key ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_key', __( 'Meta key is required.', 'mpc-clearvibe-wp' ) );
		}

		$allowed = MPC_ClearVibe_WP_Security::assert_meta_key_allowed( $key, $object_type );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		// User meta holds the capability/session storage — capabilities and
		// user_level writes would bypass every cap check, session_tokens and
		// credential keys must not be written or read into the transcript.
		if ( 'user' === $object_type ) {
			if ( 'get' === $action ) {
				if ( MPC_ClearVibe_WP_Security::is_user_meta_read_sensitive( $key ) ) {
					return array(
						'success' => true,
						'value'   => '[redacted]',
						'message' => __( 'Value withheld: this user meta key may contain credentials.', 'mpc-clearvibe-wp' ),
					);
				}
			} elseif ( MPC_ClearVibe_WP_Security::is_user_meta_write_denied( $key ) ) {
				return new \WP_Error(
					'mpc_user_meta_hard_deny',
					__( 'This user meta key controls capabilities, sessions, or credentials and cannot be modified through this ability.', 'mpc-clearvibe-wp' )
				);
			}
		}

		if ( 'get' === $action ) {
			$single = ! ( $input['single'] ?? true ) ? false : true;
			$value  = call_user_func( $cfg['getter'], $id, $key, $single );

			return array(
				'success' => true,
				'value'   => $value,
			);
		}

		if ( 'update' === $action ) {
			$value  = $input['value'] ?? '';
			$result = call_user_func( $cfg['updater'], $id, $key, $value );
			if ( false === $result ) {
				return new \WP_Error( 'mpc_clearvibe_wp_meta_failed', __( 'Failed to update meta.', 'mpc-clearvibe-wp' ) );
			}

			return array(
				'success' => true,
				$id_key   => $id,
				'key'     => $key,
				'message' => __( 'Meta updated.', 'mpc-clearvibe-wp' ),
			);
		}

		$value = $input['value'] ?? '';
		if ( '' !== $value ) {
			$result = call_user_func( $cfg['deleter'], $id, $key, $value );
		} else {
			$result = call_user_func( $cfg['deleter'], $id, $key );
		}

		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_meta_failed', __( 'Failed to delete meta.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			$id_key   => $id,
			'key'     => $key,
			'message' => __( 'Meta deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Whether the target object exists.
	 *
	 * @param string $object_type Object type.
	 * @param int    $id          Object ID.
	 * @return bool
	 */
	private static function object_exists( string $object_type, int $id ): bool {
		switch ( $object_type ) {
			case 'user':
				return (bool) get_userdata( $id );
			case 'term':
				return (bool) get_term( $id );
			case 'comment':
				return (bool) get_comment( $id );
			default:
				return (bool) get_post( $id );
		}
	}
}
