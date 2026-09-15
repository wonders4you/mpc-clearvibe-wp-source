<?php
/**
 * Snippets engine: WPCodeBox 2.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WPCodeBox 2 backend — runtime-introspected {prefix}wpcb_snippets table.
 */
class MPC_ClearVibe_WP_Snippets_Engine_WPCB extends MPC_ClearVibe_WP_Snippets {

	/**
	 * Invoke an engine method by ability action name.
	 *
	 * @param string $method Action name (e.g. list_snippets).
	 * @param array  $input  Ability input.
	 * @return mixed
	 */
	public static function call( string $method, array $input ) {
		return call_user_func( array( __CLASS__, 'wpcb_' . $method ), $input );
	}


	/**
	 * Introspect wpcb_snippets and map our generic fields to its columns.
	 *
	 * @return array<string, string> Field name => actual column name.
	 */
	private static function wpcb_schema(): array {
		if ( null !== self::$wpcb_columns ) {
			return self::$wpcb_columns;
		}
		global $wpdb;
		$table   = $wpdb->prefix . 'wpcb_snippets';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 );
		$map     = array();
		foreach ( (array) $columns as $col ) {
			$c = strtolower( (string) $col );
			foreach ( array(
				'id'        => array( 'id' ),
				'title'     => array( 'title', 'name' ),
				'code'      => array( 'code' ),
				'code_type' => array( 'code_type', 'type', 'snippet_type' ),
				'location'  => array( 'location', 'hook', 'insert_location' ),
				'active'    => array( 'enabled', 'active' ),
				'priority'  => array( 'priority' ),
				'folder'    => array( 'folder_id', 'folder' ),
			) as $field => $candidates ) {
				if ( in_array( $c, $candidates, true ) && ! isset( $map[ $field ] ) ) {
					$map[ $field ] = $c;
				}
			}
		}
		self::$wpcb_columns = $map;
		return $map;
	}

	/**
	 * The wpcb_snippets table name.
	 *
	 * @return string
	 */
	private static function wpcb_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'wpcb_snippets';
	}

	/**
	 * Normalize a wpcb_snippets row to our output shape.
	 *
	 * @param object               $row Database row.
	 * @param array<string,string> $map Column map.
	 * @return array<string, mixed>
	 */
	private static function wpcb_row( $row, array $map ): array {
		$get = function ( string $f ) use ( $row, $map ) {
			$col = $map[ $f ] ?? null;
			return $col && isset( $row->{$col} ) ? $row->{$col} : null;
		};
		return array(
			'id'        => (int) $get( 'id' ),
			'title'     => (string) $get( 'title' ),
			'code'      => (string) $get( 'code' ),
			'code_type' => (string) $get( 'code_type' ),
			'location'  => (string) $get( 'location' ),
			'active'    => (bool) $get( 'active' ),
			'method'    => 'auto',
			'edit_url'  => admin_url( 'admin.php?page=wpcodebox2&snippet_id=' . (int) $get( 'id' ) ),
		);
	}

	/**
	 * List snippets via WPCodeBox.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcb_list_snippets( array $input ) {
		global $wpdb;
		$map   = self::wpcb_schema();
		$table = self::wpcb_table();
		$idcol = sanitize_key( $map['id'] ?? 'id' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table/$idcol come from introspected schema, not user input.
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY {$idcol} DESC" );
		$items = array_map( fn( $r ) => self::wpcb_row( $r, $map ), (array) $rows );
		return array( 'success' => true, 'items' => $items, 'total' => count( $items ), 'pages' => 1 );
	}

	/**
	 * Get a snippet via WPCodeBox.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcb_get_snippet( array $input ) {
		global $wpdb;
		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
		}
		$map   = self::wpcb_schema();
		$table = self::wpcb_table();
		$idcol = sanitize_key( $map['id'] ?? 'id' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table/$idcol come from introspected schema, not user input.
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$idcol} = %d", $id ) );
		if ( ! $row ) {
			return new \WP_Error(
				'simple_press_mpc_not_found',
				/* translators: %d: snippet ID */
				sprintf( __( 'No snippet with id %d.', 'mpc-clearvibe-wp' ), $id )
			);
		}
		return array( 'success' => true, 'snippet' => self::wpcb_row( $row, $map ) );
	}

	/**
	 * List WPCodeBox hook/location options.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>
	 */
	private static function wpcb_list_locations( array $input ) {
		return array(
			'success'   => true,
			'locations' => array( 'plugins_loaded', 'init', 'wp', 'admin_init', 'wp_head', 'wp_footer', 'admin_head', 'admin_footer' ),
		);
	}

	/**
	 * List WPCodeBox code types.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>
	 */
	private static function wpcb_list_types( array $input ) {
		return array( 'success' => true, 'types' => array( 'php', 'html', 'js', 'css', 'scss', 'text' ) );
	}

	/**
	 * Create a snippet via WPCodeBox. Always saved INACTIVE.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcb_create_snippet( array $input ) {
		$map = self::wpcb_schema();
		if ( ! isset( $map['title'], $map['code'] ) ) {
			return new \WP_Error( 'simple_press_mpc_wpcb_schema', __( 'WPCodeBox table schema is unrecognized — cannot write safely.', 'mpc-clearvibe-wp' ) );
		}
		$data = self::wpcb_validate( $input, null );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$syntax_error = self::check_php_syntax( array( 'code_type' => $data['code_type'], 'code' => $data['code'] ) );
		if ( is_wp_error( $syntax_error ) ) {
			return $syntax_error;
		}

		$row = array(
			$map['title'] => $data['title'],
			$map['code']  => $data['code'],
		);
		if ( isset( $map['code_type'] ) ) {
			$row[ $map['code_type'] ] = $data['code_type'];
		}
		if ( isset( $map['location'] ) ) {
			$row[ $map['location'] ] = $data['location'];
		}
		if ( isset( $map['active'] ) ) {
			$row[ $map['active'] ] = 0;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$ok = $wpdb->insert( self::wpcb_table(), $row );
		if ( ! $ok ) {
			return new \WP_Error( 'simple_press_mpc_wpcb_save_failed', __( 'WPCodeBox did not save the snippet.', 'mpc-clearvibe-wp' ) );
		}
		$id = (int) $wpdb->insert_id;

		return array(
			'success'     => true,
			'id'          => $id,
			'active'      => false,
			'enable_url'  => admin_url( 'admin.php?page=wpcodebox2&snippet_id=' . $id ),
			'shortcode'   => null,
			'stored_code' => $data['code'],
			'next_step'   => __( 'The snippet is saved but OFF. Review and activate it in wp-admin, or call the snippets-activate ability.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Update a snippet via WPCodeBox. Server-exec types are deactivated.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcb_update_snippet( array $input ) {
		global $wpdb;
		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
		}
		$map   = self::wpcb_schema();
		$table = self::wpcb_table();
		if ( ! isset( $map['title'], $map['code'] ) ) {
			return new \WP_Error( 'simple_press_mpc_wpcb_schema', __( 'WPCodeBox table schema is unrecognized — cannot write safely.', 'mpc-clearvibe-wp' ) );
		}
		$idcol = sanitize_key( $map['id'] ?? 'id' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table/$idcol come from introspected schema, not user input.
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$idcol} = %d", $id ) );
		if ( ! $existing ) {
			return new \WP_Error(
				'simple_press_mpc_not_found',
				/* translators: %d: snippet ID */
				sprintf( __( 'No snippet with id %d.', 'mpc-clearvibe-wp' ), $id )
			);
		}
		$data = self::wpcb_validate( $input, $existing );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$syntax_error = self::check_php_syntax( array( 'code_type' => $data['code_type'], 'code' => $data['code'] ) );
		if ( is_wp_error( $syntax_error ) ) {
			return $syntax_error;
		}

		$row = array(
			$map['title'] => $data['title'],
			$map['code']  => $data['code'],
		);
		if ( isset( $map['code_type'] ) ) {
			$row[ $map['code_type'] ] = $data['code_type'];
		}
		if ( isset( $map['location'] ) ) {
			$row[ $map['location'] ] = $data['location'];
		}
		$server_exec = in_array( $data['code_type'], self::SERVER_EXEC_TYPES, true );
		if ( isset( $map['active'] ) && $server_exec ) {
			$row[ $map['active'] ] = 0;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->update( $table, $row, array( ( $map['id'] ?? 'id' ) => $id ) );

		$was_active = isset( $map['active'], $existing->{$map['active']} ) ? (bool) $existing->{$map['active']} : false;

		return array(
			'success'     => true,
			'id'          => $id,
			'active'      => $was_active && ! $server_exec,
			'enable_url'  => admin_url( 'admin.php?page=wpcodebox2&snippet_id=' . $id ),
			'shortcode'   => null,
			'stored_code' => $data['code'],
			'next_step'   => in_array( $data['code_type'], self::SERVER_EXEC_TYPES, true )
				? __( 'Server-executed code was updated and the snippet was turned OFF — re-activate in wp-admin or via snippets-activate.', 'mpc-clearvibe-wp' )
				: __( 'The snippet was updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Delete a snippet via WPCodeBox.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcb_delete_snippet( array $input ) {
		global $wpdb;
		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
		}
		$map = self::wpcb_schema();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->delete( self::wpcb_table(), array( ( $map['id'] ?? 'id' ) => $id ) );
		return array( 'success' => true, 'message' => __( 'Snippet deleted.', 'mpc-clearvibe-wp' ) );
	}

	/**
	 * Activate a snippet via WPCodeBox.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcb_activate_snippet( array $input ) {
		return self::wpcb_set_active( $input, 1 );
	}

	/**
	 * Deactivate a snippet via WPCodeBox.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcb_deactivate_snippet( array $input ) {
		return self::wpcb_set_active( $input, 0 );
	}

	/**
	 * Set enabled/active flag on a WPCodeBox snippet.
	 *
	 * @param array<string, mixed> $input  Input parameters.
	 * @param int                  $active 1 or 0.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcb_set_active( array $input, int $active ) {
		global $wpdb;
		$id = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( $id <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
		}
		$map = self::wpcb_schema();
		if ( ! isset( $map['active'] ) ) {
			return new \WP_Error( 'simple_press_mpc_wpcb_schema', __( 'WPCodeBox table has no enabled/active column — cannot toggle.', 'mpc-clearvibe-wp' ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->update( self::wpcb_table(), array( $map['active'] => $active ), array( ( $map['id'] ?? 'id' ) => $id ) );
		return array( 'success' => true, 'active' => (bool) $active, 'message' => $active ? __( 'Snippet activated successfully.', 'mpc-clearvibe-wp' ) : __( 'Snippet deactivated successfully.', 'mpc-clearvibe-wp' ) );
	}

	/**
	 * Validate input for the WPCodeBox backend.
	 *
	 * @param array<string, mixed> $params   Input parameters.
	 * @param object|null          $existing Existing row (update).
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function wpcb_validate( array $params, $existing = null ) {
		$map = self::wpcb_schema();
		$get = function ( string $f ) use ( $existing, $map ) {
			$col = $map[ $f ] ?? null;
			return $existing && $col && isset( $existing->{$col} ) ? $existing->{$col} : null;
		};

		$type = isset( $params['code_type'] ) ? sanitize_key( (string) $params['code_type'] ) : ( (string) $get( 'code_type' ) ?: 'php' );
		if ( ! in_array( $type, self::LITE_TYPES, true ) ) {
			return new \WP_Error(
				'simple_press_mpc_invalid_snippet_type',
				/* translators: 1: code_type value, 2: comma-separated valid values */
				sprintf( __( 'Unknown code_type "%1$s". Valid: %2$s.', 'mpc-clearvibe-wp' ), $type, implode( ', ', self::LITE_TYPES ) )
			);
		}
		$location = isset( $params['location'] ) ? sanitize_key( (string) $params['location'] ) : ( (string) $get( 'location' ) ?: 'plugins_loaded' );
		$code     = isset( $params['code'] ) ? (string) $params['code'] : (string) $get( 'code' );
		if ( '' === trim( $code ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_snippet_code', __( 'Snippet code is empty.', 'mpc-clearvibe-wp' ) );
		}
		if ( 'php' === $type && preg_match( '/^\s*<\?(php\b|=)?/i', $code ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_snippet_code', __( 'PHP snippets must not include the <?php opening tag — the engine adds the execution context.', 'mpc-clearvibe-wp' ) );
		}
		$title = isset( $params['title'] ) ? sanitize_text_field( (string) $params['title'] ) : ( (string) $get( 'title' ) );
		if ( '' === $title ) {
			return new \WP_Error( 'simple_press_mpc_invalid_snippet_code', __( 'Snippet title is required.', 'mpc-clearvibe-wp' ) );
		}
		return array( 'title' => $title, 'code' => $code, 'code_type' => $type, 'location' => $location );
	}

}
