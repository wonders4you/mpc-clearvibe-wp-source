<?php
/**
 * Snippets engine: WPCode.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WPCode Lite/Pro backend — WPCode_Snippet API.
 */
class MPC_ClearVibe_WP_Snippets_Engine_WPCode extends MPC_ClearVibe_WP_Snippets {

	/**
	 * Invoke an engine method by ability action name.
	 *
	 * @param string $method Action name (e.g. list_snippets).
	 * @param array  $input  Ability input.
	 * @return mixed
	 */
	public static function call( string $method, array $input ) {
		return call_user_func( array( __CLASS__, 'wpcode_' . $method ), $input );
	}


	/* ============================================================
	 * Execution callbacks
	 * ============================================================ */

	/**
	 * List WPCode snippets.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcode_list_snippets( array $input ) {

		$status   = isset( $input['status'] ) ? sanitize_key( (string) $input['status'] ) : 'any';
		$per_page = isset( $input['per_page'] ) ? max( 1, min( 100, (int) $input['per_page'] ) ) : 20;
		$page     = isset( $input['page'] ) ? max( 1, (int) $input['page'] ) : 1;
		$search   = isset( $input['search'] ) ? sanitize_text_field( (string) $input['search'] ) : '';
		$type     = isset( $input['code_type'] ) ? sanitize_key( (string) $input['code_type'] ) : '';

		$post_status = 'any';
		if ( 'active' === $status ) {
			$post_status = 'publish';
		} elseif ( 'inactive' === $status ) {
			$post_status = 'draft';
		} elseif ( 'trash' === $status ) {
			$post_status = 'trash';
		}

		$args = array(
			'post_type'      => 'wpcode',
			'post_status'    => $post_status,
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'ID',
			'order'          => 'DESC',
		);
		if ( '' !== $search ) {
			$args['s'] = $search;
		}

		$query = new \WP_Query( $args );

		$items = array();
		foreach ( $query->posts as $post ) {
			$snippet = new \WPCode_Snippet( $post->ID );
			$method  = $snippet->get_auto_insert_method();
			$items[] = array(
				'id'        => (int) $post->ID,
				'title'     => (string) $post->post_title,
				'code_type' => (string) $snippet->get_code_type(),
				'location'  => (string) $snippet->get_location(),
				'active'    => self::is_snippet_active( $snippet ),
				'method'    => is_string( $method ) ? $method : '',
				'edit_url'  => self::get_edit_url( $snippet, (int) $post->ID ),
			);
		}

		return array(
			'success' => true,
			'items'   => $items,
			'total'   => (int) $query->found_posts,
			'pages'   => (int) $query->max_num_pages,
		);
	}

	/**
	 * Get a single WPCode snippet.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcode_get_snippet( array $input ) {

		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error(
				'simple_press_mpc_missing_id',
				__( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' )
			);
		}

		$post = get_post( $id );
		if ( ! $post || 'wpcode' !== $post->post_type ) {
			return new \WP_Error(
				'simple_press_mpc_not_found',
				sprintf(
					/* translators: %d: snippet ID */
					__( 'No WPCode snippet with id %d.', 'mpc-clearvibe-wp' ),
					$id
				)
			);
		}

		$snippet = new \WPCode_Snippet( $id );
		$method  = $snippet->get_auto_insert_method();

		return array(
			'success' => true,
			'snippet' => array(
				'id'        => $id,
				'title'     => (string) $post->post_title,
				'code'      => (string) $post->post_content,
				'code_type' => (string) $snippet->get_code_type(),
				'location'  => (string) $snippet->get_location(),
				'active'    => self::is_snippet_active( $snippet ),
				'method'    => is_string( $method ) ? $method : '',
				'edit_url'  => self::get_edit_url( $snippet, $id ),
			),
		);
	}

	/**
	 * List available auto-insert locations.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>
	 */
	private static function wpcode_list_locations( array $input ) {
		return array(
			'success'   => true,
			'locations' => self::registered_locations(),
		);
	}

	/**
	 * List supported code types.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>
	 */
	private static function wpcode_list_types( array $input ) {
		return array(
			'success' => true,
			'types'   => self::LITE_TYPES,
		);
	}

	/**
	 * Create a new WPCode snippet.
	 *
	 * The snippet is always saved INACTIVE.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcode_create_snippet( array $input ) {

		$data = self::validate_snippet_data( $input, null );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		// PHP syntax check before save.
		$syntax_error = self::check_php_syntax( $data );
		if ( is_wp_error( $syntax_error ) ) {
			return $syntax_error;
		}

		$save          = $data;
		$save['title'] = wp_slash( $save['title'] );
		$save['code']  = wp_slash( $save['code'] );

		$snippet = new \WPCode_Snippet( $save );
		$id      = (int) $snippet->save();
		if ( $id <= 0 ) {
			return new \WP_Error(
				'simple_press_mpc_wpcode_save_failed',
				__( 'WPCode did not save the snippet.', 'mpc-clearvibe-wp' )
			);
		}

		$saved = new \WPCode_Snippet( $id );

		return array(
			'success'     => true,
			'id'          => $id,
			'active'      => false,
			'enable_url'  => self::get_edit_url( $saved, $id ),
			'shortcode'   => $data['auto_insert'] ? null : sprintf( '[wpcode id="%d"]', $id ),
			'stored_code' => (string) get_post_field( 'post_content', $id, 'raw' ),
			'next_step'   => __( 'The snippet is saved but OFF. Give the user the enable_url — they review and activate it in wp-admin (WPCode runs a fatal-error check when they do). Alternatively, call the snippets-activate ability.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Update an existing WPCode snippet.
	 *
	 * For server-executed types (php, universal), the snippet is always
	 * deactivated on update. For markup types, the activation state is
	 * preserved.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcode_update_snippet( array $input ) {

		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error(
				'simple_press_mpc_missing_id',
				__( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' )
			);
		}

		$existing = get_post( $id );
		if ( ! $existing || 'wpcode' !== $existing->post_type ) {
			return new \WP_Error(
				'simple_press_mpc_not_found',
				sprintf(
					/* translators: %d: snippet ID */
					__( 'No WPCode snippet with id %d.', 'mpc-clearvibe-wp' ),
					$id
				)
			);
		}

		$data = self::validate_snippet_data( $input, $existing );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		// PHP syntax check before save.
		$syntax_error = self::check_php_syntax( $data );
		if ( is_wp_error( $syntax_error ) ) {
			return $syntax_error;
		}

		$save          = $data;
		$save['title'] = wp_slash( $save['title'] );
		$save['code']  = wp_slash( $save['code'] );

		$snippet = new \WPCode_Snippet( $save );
		$saved_id = (int) $snippet->save();
		if ( $saved_id <= 0 ) {
			return new \WP_Error(
				'simple_press_mpc_wpcode_save_failed',
				__( 'WPCode did not save the snippet.', 'mpc-clearvibe-wp' )
			);
		}

		$saved      = new \WPCode_Snippet( $saved_id );
		$active     = self::is_snippet_active( $saved );
		$was_active = 'publish' === $existing->post_status;

		$next_step = '';
		if ( $active ) {
			$next_step = __( 'The snippet was updated and stays enabled (the human enabled it previously).', 'mpc-clearvibe-wp' );
		} elseif ( $was_active ) {
			$next_step = __( 'This update turned the snippet OFF: edited server-executed code must pass WPCode\'s activation check under a fresh human enable. Give the user the enable_url so they can re-activate it in wp-admin, or call the snippets-activate ability.', 'mpc-clearvibe-wp' );
		} else {
			$next_step = __( 'The snippet is saved but OFF. Give the user the enable_url — they review and activate it in wp-admin, or call the snippets-activate ability.', 'mpc-clearvibe-wp' );
		}

		return array(
			'success'     => true,
			'id'          => $saved_id,
			'active'      => $active,
			'enable_url'  => self::get_edit_url( $saved, $saved_id ),
			'shortcode'   => $data['auto_insert'] ? null : sprintf( '[wpcode id="%d"]', $saved_id ),
			'stored_code' => (string) get_post_field( 'post_content', $saved_id, 'raw' ),
			'next_step'   => $next_step,
		);
	}

	/**
	 * Delete a WPCode snippet.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcode_delete_snippet( array $input ) {

		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$force = ! empty( $input['force'] );

		if ( $id <= 0 ) {
			return new \WP_Error(
				'simple_press_mpc_missing_id',
				__( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' )
			);
		}

		$post = get_post( $id );
		if ( ! $post || 'wpcode' !== $post->post_type ) {
			return new \WP_Error(
				'simple_press_mpc_not_found',
				sprintf(
					/* translators: %d: snippet ID */
					__( 'No WPCode snippet with id %d.', 'mpc-clearvibe-wp' ),
					$id
				)
			);
		}

		$deleted = wp_delete_post( $id, $force );
		if ( ! $deleted ) {
			return new \WP_Error(
				'simple_press_mpc_delete_failed',
				__( 'Failed to delete the snippet.', 'mpc-clearvibe-wp' )
			);
		}

		return array(
			'success' => true,
			'message' => $force
				? __( 'Snippet permanently deleted.', 'mpc-clearvibe-wp' )
				: __( 'Snippet moved to trash.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Activate a WPCode snippet.
	 *
	 * WPCode runs its own fatal-error check during activation.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcode_activate_snippet( array $input ) {

		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error(
				'simple_press_mpc_missing_id',
				__( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' )
			);
		}

		$post = get_post( $id );
		if ( ! $post || 'wpcode' !== $post->post_type ) {
			return new \WP_Error(
				'simple_press_mpc_not_found',
				sprintf(
					/* translators: %d: snippet ID */
					__( 'No WPCode snippet with id %d.', 'mpc-clearvibe-wp' ),
					$id
				)
			);
		}

		$snippet = new \WPCode_Snippet( $id );
		$snippet->activate();

		$saved   = new \WPCode_Snippet( $id );
		$active  = self::is_snippet_active( $saved );

		return array(
			'success' => true,
			'active'  => $active,
			'message'  => $active
				? __( 'Snippet activated successfully.', 'mpc-clearvibe-wp' )
				: __( 'Snippet activation failed — WPCode may have detected a fatal error and deactivated it. Check the code for syntax errors.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Deactivate a WPCode snippet.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcode_deactivate_snippet( array $input ) {

		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error(
				'simple_press_mpc_missing_id',
				__( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' )
			);
		}

		$post = get_post( $id );
		if ( ! $post || 'wpcode' !== $post->post_type ) {
			return new \WP_Error(
				'simple_press_mpc_not_found',
				sprintf(
					/* translators: %d: snippet ID */
					__( 'No WPCode snippet with id %d.', 'mpc-clearvibe-wp' ),
					$id
				)
			);
		}

		$snippet = new \WPCode_Snippet( $id );
		$snippet->deactivate();

		return array(
			'success' => true,
			'active'  => false,
			'message'  => __( 'Snippet deactivated successfully.', 'mpc-clearvibe-wp' ),
		);
	}

}
