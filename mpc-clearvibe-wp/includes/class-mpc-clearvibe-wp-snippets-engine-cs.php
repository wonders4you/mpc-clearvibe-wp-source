<?php
/**
 * Snippets engine: Code Snippets.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Code Snippets backend — Code_Snippets\Model API.
 */
class MPC_ClearVibe_WP_Snippets_Engine_CS extends MPC_ClearVibe_WP_Snippets {

	/**
	 * Invoke an engine method by ability action name.
	 *
	 * @param string $method Action name (e.g. list_snippets).
	 * @param array  $input  Ability input.
	 * @return mixed
	 */
	public static function call( string $method, array $input ) {
		return call_user_func( array( __CLASS__, 'cs_' . $method ), $input );
	}


	/* ============================================================
	 * Code Snippets backend
	 * ============================================================ */

	/**
	 * Code Snippets stores rows in {prefix}snippets. Public API functions
	 * (Code_Snippets\get_snippets / save_snippet / activate_snippet /
	 * deactivate_snippet / delete_snippet) are used when present; raw $wpdb
	 * is the fallback for reads. Scope maps to our `location` field.
	 */

	/**
	 * List snippets via Code Snippets.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function cs_list_snippets( array $input ) {
		$snippets = \Code_Snippets\get_snippets();
		$items    = array();
		foreach ( $snippets as $s ) {
			$items[] = array(
				'id'        => (int) $s->id,
				'title'     => (string) $s->name,
				'code_type' => self::cs_scope_to_type( (string) $s->scope ),
				'location'  => (string) $s->scope,
				'active'    => (bool) $s->active,
				'method'    => 'auto',
				'edit_url'  => admin_url( 'admin.php?page=snippets&action=edit&id=' . (int) $s->id ),
			);
		}
		return array( 'success' => true, 'items' => $items, 'total' => count( $items ), 'pages' => 1 );
	}

	/**
	 * Get a snippet via Code Snippets.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function cs_get_snippet( array $input ) {
		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
		}
		$snippet = \Code_Snippets\get_snippet( $id );
		if ( ! $snippet || 0 === (int) $snippet->id ) {
			return new \WP_Error(
				'simple_press_mpc_not_found',
				/* translators: %d: snippet ID */
				sprintf( __( 'No snippet with id %d.', 'mpc-clearvibe-wp' ), $id )
			);
		}
		return array(
			'success' => true,
			'snippet' => array(
				'id'        => (int) $snippet->id,
				'title'     => (string) $snippet->name,
				'code'      => (string) $snippet->code,
				'code_type' => self::cs_scope_to_type( (string) $snippet->scope ),
				'location'  => (string) $snippet->scope,
				'active'    => (bool) $snippet->active,
				'method'    => 'auto',
				'edit_url'  => admin_url( 'admin.php?page=snippets&action=edit&id=' . (int) $snippet->id ),
			),
		);
	}

	/**
	 * List Code Snippets scopes as locations.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>
	 */
	private static function cs_list_locations( array $input ) {
		return array(
			'success'   => true,
			'locations' => array(
				'global', 'admin', 'front-end', 'single-use', 'condition',
				'content', 'head-content', 'body-content', 'footer-content',
				'site-css', 'admin-css',
				'site-head-js', 'site-footer-js',
			),
		);
	}

	/**
	 * List Code Snippets code types.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>
	 */
	private static function cs_list_types( array $input ) {
		return array( 'success' => true, 'types' => array( 'php', 'html', 'js', 'css' ) );
	}

	/**
	 * Create a snippet via Code Snippets. Always saved INACTIVE.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function cs_create_snippet( array $input ) {
		$data = self::cs_validate( $input, null );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$syntax_error = self::check_php_syntax( array( 'code_type' => $data['code_type'], 'code' => $data['code'] ) );
		if ( is_wp_error( $syntax_error ) ) {
			return $syntax_error;
		}

		$snippet = new \Code_Snippets\Model\Snippet(
			array(
				'name'   => $data['title'],
				'code'   => $data['code'],
				'scope'  => $data['location'],
				'tags'   => array(),
				'active' => false,
			)
		);
		$saved = \Code_Snippets\save_snippet( $snippet );
		if ( ! $saved || 0 === (int) $saved->id ) {
			return new \WP_Error( 'simple_press_mpc_cs_save_failed', __( 'Code Snippets did not save the snippet.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success'     => true,
			'id'          => (int) $saved->id,
			'active'      => false,
			'enable_url'  => admin_url( 'admin.php?page=snippets&action=edit&id=' . (int) $saved->id ),
			'shortcode'   => null,
			'stored_code' => (string) $saved->code,
			'next_step'   => __( 'The snippet is saved but OFF. Review and activate it in wp-admin, or call the snippets-activate ability.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Update a snippet via Code Snippets. Server-exec types are deactivated.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function cs_update_snippet( array $input ) {
		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
		}
		$existing = \Code_Snippets\get_snippet( $id );
		if ( ! $existing || 0 === (int) $existing->id ) {
			return new \WP_Error(
				'simple_press_mpc_not_found',
				/* translators: %d: snippet ID */
				sprintf( __( 'No snippet with id %d.', 'mpc-clearvibe-wp' ), $id )
			);
		}

		$data = self::cs_validate( $input, $existing );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$syntax_error = self::check_php_syntax( array( 'code_type' => $data['code_type'], 'code' => $data['code'] ) );
		if ( is_wp_error( $syntax_error ) ) {
			return $syntax_error;
		}

		$server_exec = in_array( $data['code_type'], self::SERVER_EXEC_TYPES, true );
		$snippet     = new \Code_Snippets\Model\Snippet(
			array(
				'id'     => $id,
				'name'   => $data['title'],
				'code'   => $data['code'],
				'scope'  => $data['location'],
				'tags'   => is_array( $existing->tags ) ? $existing->tags : array(),
				// Preserve activation for markup types; server-exec goes back OFF.
				'active' => ( (bool) $existing->active ) && ! $server_exec,
			)
		);
		$saved = \Code_Snippets\save_snippet( $snippet );

		return array(
			'success'     => true,
			'id'          => $id,
			'active'      => (bool) $saved->active,
			'enable_url'  => admin_url( 'admin.php?page=snippets&action=edit&id=' . $id ),
			'shortcode'   => null,
			'stored_code' => (string) $saved->code,
			'next_step'   => $server_exec
				? __( 'Server-executed code was updated and the snippet was turned OFF — re-activate in wp-admin or via snippets-activate.', 'mpc-clearvibe-wp' )
				: __( 'The snippet was updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Delete a snippet via Code Snippets.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function cs_delete_snippet( array $input ) {
		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
		}
		\Code_Snippets\delete_snippet( $id );
		return array( 'success' => true, 'message' => __( 'Snippet deleted.', 'mpc-clearvibe-wp' ) );
	}

	/**
	 * Activate a snippet via Code Snippets.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function cs_activate_snippet( array $input ) {
		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
		}
		\Code_Snippets\activate_snippet( $id );
		return array( 'success' => true, 'active' => true, 'message' => __( 'Snippet activated successfully.', 'mpc-clearvibe-wp' ) );
	}

	/**
	 * Deactivate a snippet via Code Snippets.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function cs_deactivate_snippet( array $input ) {
		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
		}
		\Code_Snippets\deactivate_snippet( $id );
		return array( 'success' => true, 'active' => false, 'message' => __( 'Snippet deactivated successfully.', 'mpc-clearvibe-wp' ) );
	}

	/**
	 * Validate input for the Code Snippets backend.
	 *
	 * @param array<string, mixed>        $params   Input parameters.
	 * @param \Code_Snippets\Model\Snippet|null $existing Existing snippet (update).
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function cs_validate( array $params, $existing = null ) {
		$type = isset( $params['code_type'] ) ? sanitize_key( (string) $params['code_type'] ) : ( $existing ? self::cs_scope_to_type( (string) $existing->scope ) : 'php' );
		if ( ! in_array( $type, array( 'php', 'html', 'js', 'css' ), true ) ) {
			return new \WP_Error(
				'simple_press_mpc_invalid_snippet_type',
				/* translators: %s: code_type value */
				sprintf( __( 'Unknown code_type "%s". Code Snippets supports: php, html, js, css.', 'mpc-clearvibe-wp' ), $type )
			);
		}
		// In Code Snippets the scope IS the type — css requires site-css etc.
		$scope_for = array(
			'php'  => array( 'global', 'admin', 'front-end', 'single-use', 'condition' ),
			'css'  => array( 'site-css', 'admin-css' ),
			'js'   => array( 'site-head-js', 'site-footer-js' ),
			'html' => array( 'content', 'head-content', 'body-content', 'footer-content' ),
		);
		$default   = $scope_for[ $type ][0];
		$location  = isset( $params['location'] ) ? sanitize_key( (string) $params['location'] ) : ( $existing ? (string) $existing->scope : $default );
		if ( ! in_array( $location, $scope_for[ $type ], true ) ) {
			return new \WP_Error(
				'simple_press_mpc_invalid_snippet_location',
				/* translators: 1: location value, 2: code_type, 3: comma-separated valid scopes */
				sprintf( __( 'Location "%1$s" is not valid for code_type "%2$s". Valid: %3$s.', 'mpc-clearvibe-wp' ), $location, $type, implode( ', ', $scope_for[ $type ] ) )
			);
		}
		$code = isset( $params['code'] ) ? (string) $params['code'] : ( $existing ? (string) $existing->code : '' );
		if ( '' === trim( $code ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_snippet_code', __( 'Snippet code is empty.', 'mpc-clearvibe-wp' ) );
		}
		if ( in_array( $type, self::SERVER_EXEC_TYPES, true ) && preg_match( '/^\s*<\?(php\b|=)?/i', $code ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_snippet_code', __( 'PHP snippets must not include the <?php opening tag — the engine adds the execution context.', 'mpc-clearvibe-wp' ) );
		}
		$title = isset( $params['title'] ) ? sanitize_text_field( (string) $params['title'] ) : ( $existing ? (string) $existing->name : '' );
		if ( '' === $title ) {
			return new \WP_Error( 'simple_press_mpc_invalid_snippet_code', __( 'Snippet title is required.', 'mpc-clearvibe-wp' ) );
		}
		return array( 'title' => $title, 'code' => $code, 'code_type' => $type, 'location' => $location );
	}

	/**
	 * Map a Code Snippets scope to our generic code_type.
	 *
	 * @param string $scope Scope slug.
	 * @return string
	 */
	private static function cs_scope_to_type( string $scope ): string {
		if ( false !== strpos( $scope, '-css' ) ) {
			return 'css';
		}
		if ( false !== strpos( $scope, '-js' ) ) {
			return 'js';
		}
		if ( in_array( $scope, array( 'content', 'head-content', 'body-content', 'footer-content' ), true ) ) {
			return 'html';
		}
		return 'php';
	}

}
