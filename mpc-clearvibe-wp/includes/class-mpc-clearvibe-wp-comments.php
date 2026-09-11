<?php
/**
 * Comment abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Comments abilities.
 */
class MPC_ClearVibe_WP_Comments {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/comments-list'              => self::list_ability(),
			'mpc-clearvibe-wp/comments-get'               => self::get_ability(),
			'mpc-clearvibe-wp/comments-create'            => self::create_ability(),
			'mpc-clearvibe-wp/comments-reply'             => self::reply_ability(),
			'mpc-clearvibe-wp/comments-delete'            => self::delete_ability(),
			'mpc-clearvibe-wp/comments-update-author-url' => self::update_author_url_ability(),
			'mpc-clearvibe-wp/comments-update-status'     => self::update_status_ability(),
			'mpc-clearvibe-wp/comments-bulk-update-status' => self::bulk_update_status_ability(),
			'mpc-clearvibe-wp/comments-bulk-delete'       => self::bulk_delete_ability(),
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
	 * List comments.
	 *
	 * @return array
	 */
	private static function list_ability(): array {
		return array(
			'label'               => __( 'List Comments', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists comments with pagination and filters.', 'mpc-clearvibe-wp' ),
			'category'            => 'comments',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'per_page'   => array(
						'type'        => 'integer',
						'description' => __( 'Comments per page.', 'mpc-clearvibe-wp' ),
						'default'     => 20,
						'minimum'     => 1,
						'maximum'     => 100,
					),
					'page'       => array(
						'type'        => 'integer',
						'description' => __( 'Page number.', 'mpc-clearvibe-wp' ),
						'default'     => 1,
						'minimum'     => 1,
					),
					'status'     => array(
						'type'        => 'string',
						'description' => __( 'Comment status.', 'mpc-clearvibe-wp' ),
						'default'     => 'all',
					),
					'post_id'    => array(
						'type'        => array( 'integer', 'null' ),
						'description' => __( 'Filter by post ID.', 'mpc-clearvibe-wp' ),
						'default'     => null,
					),
					'parent_id'  => array(
						'type'        => array( 'integer', 'null' ),
						'description' => __( 'Filter by parent comment ID.', 'mpc-clearvibe-wp' ),
						'default'     => null,
					),
					'orderby'    => array(
						'type'        => 'string',
						'description' => __( 'Order by field.', 'mpc-clearvibe-wp' ),
						'default'     => 'comment_date_gmt',
					),
					'order'      => array(
						'type'        => 'string',
						'description' => __( 'Sort order.', 'mpc-clearvibe-wp' ),
						'default'     => 'DESC',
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
								'post_id'      => array( 'type' => 'integer' ),
								'author'       => array( 'type' => 'string' ),
								'author_email' => array( 'type' => 'string' ),
								'author_url'   => array( 'type' => 'string' ),
								'content'      => array( 'type' => 'string' ),
								'status'       => array( 'type' => 'string' ),
								'date'         => array( 'type' => 'string' ),
								'parent'       => array( 'type' => 'integer' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_comments' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get comment.
	 *
	 * @return array
	 */
	private static function get_ability(): array {
		return array(
			'label'               => __( 'Get Comment', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Retrieves a single comment by ID.', 'mpc-clearvibe-wp' ),
			'category'            => 'comments',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Comment ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::comment_output_schema(),
			'execute_callback'    => array( __CLASS__, 'get_comment' ),
			'permission_callback' => function ( $input = null ) {
				$input = is_array( $input ) ? $input : array();
				$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
				return current_user_can( 'moderate_comments' ) || current_user_can( 'edit_comment', $id );
			},
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create comment.
	 *
	 * @return array
	 */
	private static function create_ability(): array {
		return array(
			'label'               => __( 'Create Comment', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a comment on a post.', 'mpc-clearvibe-wp' ),
			'category'            => 'comments',
			'input_schema'        => self::comment_input_schema(),
			'output_schema'       => self::comment_output_schema(),
			'execute_callback'    => array( __CLASS__, 'create_comment' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Reply to a comment.
	 *
	 * @return array
	 */
	private static function reply_ability(): array {
		return array(
			'label'               => __( 'Reply to Comment', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Adds a reply to an existing comment.', 'mpc-clearvibe-wp' ),
			'category'            => 'comments',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'parent_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the parent comment.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'author'    => array(
						'type'        => 'string',
						'description' => __( 'Author name.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
					'email'     => array(
						'type'        => 'string',
						'description' => __( 'Author email.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
					'url'       => array(
						'type'        => 'string',
						'description' => __( 'Author URL.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
					'content'   => array(
						'type'        => 'string',
						'description' => __( 'Comment content.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'parent_id', 'content' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::comment_output_schema(),
			'execute_callback'    => array( __CLASS__, 'reply_comment' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete comment.
	 *
	 * @return array
	 */
	private static function delete_ability(): array {
		return array(
			'label'               => __( 'Delete Comment', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a comment.', 'mpc-clearvibe-wp' ),
			'category'            => 'comments',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Comment ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::comment_output_schema(),
			'execute_callback'    => array( __CLASS__, 'delete_comment' ),
			'permission_callback' => function ( $input = null ) {
				$input = is_array( $input ) ? $input : array();
				$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
				return current_user_can( 'moderate_comments' ) || current_user_can( 'edit_comment', $id );
			},
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Update comment author URL.
	 *
	 * @return array
	 */
	private static function update_author_url_ability(): array {
		return array(
			'label'               => __( 'Update Comment Author URL', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates the author URL of a comment.', 'mpc-clearvibe-wp' ),
			'category'            => 'comments',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'  => array(
						'type'        => 'integer',
						'description' => __( 'Comment ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'url' => array(
						'type'        => 'string',
						'description' => __( 'New author URL.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::comment_output_schema(),
			'execute_callback'    => array( __CLASS__, 'update_author_url' ),
			'permission_callback' => function ( $input = null ) {
				$input = is_array( $input ) ? $input : array();
				$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
				return current_user_can( 'moderate_comments' ) || current_user_can( 'edit_comment', $id );
			},
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update comment status.
	 *
	 * @return array
	 */
	private static function update_status_ability(): array {
		return array(
			'label'               => __( 'Update Comment Status', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Approves, holds, or marks a comment as spam.', 'mpc-clearvibe-wp' ),
			'category'            => 'comments',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'     => array(
						'type'        => 'integer',
						'description' => __( 'Comment ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'status' => array(
						'type'        => 'string',
						'description' => __( 'New status.', 'mpc-clearvibe-wp' ),
						'enum'        => array( 'approved', 'hold', 'spam', 'trash' ),
					),
				),
				'required'             => array( 'id', 'status' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::comment_output_schema(),
			'execute_callback'    => array( __CLASS__, 'update_status' ),
			'permission_callback' => function ( $input = null ) {
				$input = is_array( $input ) ? $input : array();
				$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
				return current_user_can( 'moderate_comments' ) || current_user_can( 'edit_comment', $id );
			},
			'meta'                => self::meta(),
		);
	}

	/**
	 * Bulk update comment status.
	 *
	 * @return array
	 */
	private static function bulk_update_status_ability(): array {
		return array(
			'label'               => __( 'Bulk Update Comment Status', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates the status of multiple comments.', 'mpc-clearvibe-wp' ),
			'category'            => 'comments',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'ids'    => array(
						'type'        => 'array',
						'description' => __( 'Comment IDs.', 'mpc-clearvibe-wp' ),
						'items'       => array( 'type' => 'integer' ),
						'minItems'    => 1,
					),
					'status' => array(
						'type'        => 'string',
						'description' => __( 'New status.', 'mpc-clearvibe-wp' ),
						'enum'        => array( 'approved', 'hold', 'spam', 'trash' ),
					),
				),
				'required'             => array( 'ids', 'status' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::comment_output_schema(),
			'execute_callback'    => array( __CLASS__, 'bulk_update_status' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'moderate_comments' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Bulk delete comments.
	 *
	 * @return array
	 */
	private static function bulk_delete_ability(): array {
		return array(
			'label'               => __( 'Bulk Delete Comments', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes multiple comments.', 'mpc-clearvibe-wp' ),
			'category'            => 'comments',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'ids' => array(
						'type'        => 'array',
						'description' => __( 'Comment IDs.', 'mpc-clearvibe-wp' ),
						'items'       => array( 'type' => 'integer' ),
						'minItems'    => 1,
					),
				),
				'required'             => array( 'ids' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::comment_output_schema(),
			'execute_callback'    => array( __CLASS__, 'bulk_delete' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'moderate_comments' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Comment input schema.
	 *
	 * @return array
	 */
	private static function comment_input_schema(): array {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'post_id'   => array(
					'type'        => 'integer',
					'description' => __( 'ID of the post or page.', 'mpc-clearvibe-wp' ),
					'minimum'     => 1,
				),
				'parent_id' => array(
					'type'        => 'integer',
					'description' => __( 'Parent comment ID.', 'mpc-clearvibe-wp' ),
					'default'     => 0,
				),
				'author'    => array(
					'type'        => 'string',
					'description' => __( 'Author name.', 'mpc-clearvibe-wp' ),
					'default'     => '',
				),
				'email'     => array(
					'type'        => 'string',
					'description' => __( 'Author email.', 'mpc-clearvibe-wp' ),
					'default'     => '',
				),
				'url'       => array(
					'type'        => 'string',
					'description' => __( 'Author URL.', 'mpc-clearvibe-wp' ),
					'default'     => '',
				),
				'content'   => array(
					'type'        => 'string',
					'description' => __( 'Comment content.', 'mpc-clearvibe-wp' ),
					'minLength'   => 1,
				),
				'status'    => array(
					'type'        => 'string',
					'description' => __( 'Comment status. Applied only when the current user can moderate comments.', 'mpc-clearvibe-wp' ),
					'default'     => 'approved',
					'enum'        => array( 'approved', 'hold', 'spam', 'trash' ),
				),
			),
			'required'             => array( 'post_id', 'content' ),
			'additionalProperties' => false,
		);
	}

	/**
	 * Comment output schema.
	 *
	 * @return array
	 */
	private static function comment_output_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'success'      => array( 'type' => 'boolean' ),
				'id'           => array( 'type' => 'integer' ),
				'post_id'      => array( 'type' => 'integer' ),
				'author'       => array( 'type' => 'string' ),
				'author_email' => array( 'type' => 'string' ),
				'author_url'   => array( 'type' => 'string' ),
				'content'      => array( 'type' => 'string' ),
				'status'       => array( 'type' => 'string' ),
				'date'         => array( 'type' => 'string' ),
				'parent'       => array( 'type' => 'integer' ),
				'message'      => array( 'type' => 'string' ),
			),
			'required'   => array( 'success' ),
		);
	}

	/**
	 * Format a comment.
	 *
	 * @param \WP_Comment $comment Comment object.
	 * @return array
	 */
	private static function format_comment( \WP_Comment $comment ): array {
		return array(
			'id'           => (int) $comment->comment_ID,
			'post_id'      => (int) $comment->comment_post_ID,
			'author'       => $comment->comment_author,
			'author_email' => $comment->comment_author_email,
			'author_url'   => $comment->comment_author_url,
			'content'      => $comment->comment_content,
			'status'       => $comment->comment_approved,
			'date'         => $comment->comment_date,
			'parent'       => (int) $comment->comment_parent,
		);
	}

	/**
	 * Execute list comments.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_comments( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 20;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;

		$args = array(
			'number'        => $per_page,
			'offset'        => ( $page - 1 ) * $per_page,
			'orderby'       => isset( $input['orderby'] ) ? sanitize_text_field( $input['orderby'] ) : 'comment_date_gmt',
			'order'         => isset( $input['order'] ) ? sanitize_text_field( $input['order'] ) : 'DESC',
			'status'        => isset( $input['status'] ) ? sanitize_text_field( $input['status'] ) : 'all',
			'no_found_rows' => false,
		);

		if ( isset( $input['post_id'] ) && null !== $input['post_id'] ) {
			$args['post_id'] = (int) $input['post_id'];
		}
		if ( isset( $input['parent_id'] ) && null !== $input['parent_id'] ) {
			$args['parent__in'] = array( (int) $input['parent_id'] );
		}

		$query  = new \WP_Comment_Query( $args );
		$total  = (int) $query->found_comments;
		$items  = array();

		foreach ( $query->comments as $comment ) {
			$items[] = self::format_comment( $comment );
		}

		return array(
			'success' => true,
			'total'   => $total,
			'items'   => $items,
		);
	}

	/**
	 * Execute get comment.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_comment( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$comment = get_comment( $id );
		if ( ! $comment ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Comment not found.', 'mpc-clearvibe-wp' ) );
		}

		return array_merge(
			array( 'success' => true ),
			self::format_comment( $comment ),
			array( 'message' => '' )
		);
	}

	/**
	 * Execute create comment.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_comment( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;

		if ( ! get_post( $post_id ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Post not found.', 'mpc-clearvibe-wp' ) );
		}

		$commentdata = self::commentdata_from_input( $input, $post_id, isset( $input['parent_id'] ) ? (int) $input['parent_id'] : 0 );

		$comment_id = wp_new_comment( $commentdata, true );
		if ( is_wp_error( $comment_id ) ) {
			return $comment_id;
		}
		if ( ! $comment_id ) {
			return new \WP_Error( 'simple_press_mpc_create_failed', __( 'Failed to create comment.', 'mpc-clearvibe-wp' ) );
		}

		self::maybe_set_comment_status( (int) $comment_id, $input['status'] ?? '' );

		$comment = get_comment( $comment_id );
		return array_merge(
			array( 'success' => true ),
			self::format_comment( $comment ),
			array( 'message' => __( 'Comment created.', 'mpc-clearvibe-wp' ) )
		);
	}

	/**
	 * Execute reply to a comment.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function reply_comment( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$parent_id = isset( $input['parent_id'] ) ? (int) $input['parent_id'] : 0;

		$parent = get_comment( $parent_id );
		if ( ! $parent ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Parent comment not found.', 'mpc-clearvibe-wp' ) );
		}

		$commentdata = self::commentdata_from_input( $input, (int) $parent->comment_post_ID, $parent_id );

		$comment_id = wp_new_comment( $commentdata, true );
		if ( is_wp_error( $comment_id ) ) {
			return $comment_id;
		}
		if ( ! $comment_id ) {
			return new \WP_Error( 'simple_press_mpc_create_failed', __( 'Failed to create reply.', 'mpc-clearvibe-wp' ) );
		}

		$comment = get_comment( $comment_id );
		return array_merge(
			array( 'success' => true ),
			self::format_comment( $comment ),
			array( 'message' => __( 'Reply created.', 'mpc-clearvibe-wp' ) )
		);
	}

	/**
	 * Execute delete comment.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_comment( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$comment = get_comment( $id );
		if ( ! $comment ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Comment not found.', 'mpc-clearvibe-wp' ) );
		}

		$result = wp_delete_comment( $id, true );
		if ( false === $result ) {
			return new \WP_Error( 'simple_press_mpc_delete_failed', __( 'Failed to delete comment.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'id'      => $id,
			'post_id' => (int) $comment->comment_post_ID,
			'message' => __( 'Comment deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute update author URL.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_author_url( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$url   = $input['url'] ?? '';

		$comment = get_comment( $id );
		if ( ! $comment ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Comment not found.', 'mpc-clearvibe-wp' ) );
		}

		$safe_url = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( '' !== $url && '' === $safe_url ) {
			return new \WP_Error( 'simple_press_mpc_invalid_url', __( 'The author URL is not valid.', 'mpc-clearvibe-wp' ) );
		}

		$updated = wp_update_comment(
			array(
				'comment_ID'         => $id,
				'comment_author_url' => $safe_url,
			)
		);

		if ( is_wp_error( $updated ) ) {
			return $updated;
		}
		if ( 0 === $updated ) {
			return new \WP_Error( 'simple_press_mpc_update_failed', __( 'Failed to update comment URL.', 'mpc-clearvibe-wp' ) );
		}

		$comment = get_comment( $id );
		return array_merge(
			array( 'success' => true ),
			self::format_comment( $comment ),
			array( 'message' => __( 'Comment author URL updated.', 'mpc-clearvibe-wp' ) )
		);
	}

	/**
	 * Execute update comment status.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_status( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$id     = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$status = $input['status'] ?? '';

		$comment = get_comment( $id );
		if ( ! $comment ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Comment not found.', 'mpc-clearvibe-wp' ) );
		}

		$approved = 'approved' === $status ? 1 : ( 'hold' === $status ? 0 : $status );
		$updated  = wp_set_comment_status( $id, $approved );

		if ( is_wp_error( $updated ) ) {
			return $updated;
		}
		if ( false === $updated ) {
			return new \WP_Error( 'simple_press_mpc_update_failed', __( 'Failed to update comment status.', 'mpc-clearvibe-wp' ) );
		}

		$comment = get_comment( $id );
		return array_merge(
			array( 'success' => true ),
			self::format_comment( $comment ),
			array( 'message' => __( 'Comment status updated.', 'mpc-clearvibe-wp' ) )
		);
	}

	/**
	 * Execute bulk update status.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function bulk_update_status( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$ids    = isset( $input['ids'] ) ? (array) $input['ids'] : array();
		$status = $input['status'] ?? '';

		$approved = 'approved' === $status ? 1 : ( 'hold' === $status ? 0 : $status );
		$processed = 0;

		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( $id <= 0 ) {
				continue;
			}
			if ( ! current_user_can( 'moderate_comments' ) && ! current_user_can( 'edit_comment', $id ) ) {
				continue;
			}
			if ( is_wp_error( wp_set_comment_status( $id, $approved ) ) ) {
				continue;
			}
			++$processed;
		}

		return array(
			'success'   => true,
			'processed' => $processed,
			'message'   => sprintf(
				/* translators: %d: Number of comments updated. */
				__( 'Updated %d comments.', 'mpc-clearvibe-wp' ),
				$processed
			),
		);
	}

	/**
	 * Execute bulk delete.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function bulk_delete( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$ids   = isset( $input['ids'] ) ? (array) $input['ids'] : array();

		$processed = 0;
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( $id <= 0 ) {
				continue;
			}
			if ( ! current_user_can( 'moderate_comments' ) && ! current_user_can( 'edit_comment', $id ) ) {
				continue;
			}
			if ( wp_delete_comment( $id, true ) ) {
				++$processed;
			}
		}

		return array(
			'success'   => true,
			'processed' => $processed,
			'message'   => sprintf(
				/* translators: %d: Number of comments deleted. */
				__( 'Deleted %d comments.', 'mpc-clearvibe-wp' ),
				$processed
			),
		);
	}

	/**
	 * Build commentdata, forcing the current user identity unless they can moderate.
	 *
	 * @param array $input    Input data.
	 * @param int   $post_id  Post ID.
	 * @param int   $parent_id Parent comment ID.
	 * @return array
	 */
	private static function commentdata_from_input( array $input, int $post_id, int $parent_id ): array {
		$user = wp_get_current_user();
		$can_impersonate = current_user_can( 'moderate_comments' );

		$author = $can_impersonate ? ( $input['author'] ?? '' ) : ( $user->display_name ?? '' );
		$email  = $can_impersonate ? ( $input['email'] ?? '' ) : ( $user->user_email ?? '' );
		$url    = $can_impersonate ? ( $input['url'] ?? '' ) : ( $user->user_url ?? '' );

		if ( '' === $author && $user && $user->exists() ) {
			$author = $user->display_name;
		}
		if ( '' === $email && $user && $user->exists() ) {
			$email = $user->user_email;
		}

		return array(
			'comment_post_ID'      => $post_id,
			'comment_author'       => $author,
			'comment_author_email' => $email,
			'comment_author_url'   => $url,
			'comment_content'      => $input['content'] ?? '',
			'comment_parent'       => $parent_id,
			'comment_type'         => 'comment',
			'user_id'              => get_current_user_id(),
		);
	}

	/**
	 * Apply an explicit comment status when the user can moderate.
	 *
	 * @param int    $comment_id Comment ID.
	 * @param string $status     Requested status.
	 * @return void
	 */
	private static function maybe_set_comment_status( int $comment_id, string $status ): void {
		if ( '' === $status || ! current_user_can( 'moderate_comments' ) ) {
			return;
		}

		$map = array(
			'approved' => 'approve',
			'approve'  => 'approve',
			'hold'     => 'hold',
			'spam'     => 'spam',
			'trash'    => 'trash',
		);

		if ( ! isset( $map[ $status ] ) ) {
			return;
		}

		wp_set_comment_status( $comment_id, $map[ $status ] );
	}
}
