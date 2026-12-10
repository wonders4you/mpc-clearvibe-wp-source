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
	 * Cached WPCB table column map (field name => actual column name).
	 * Null until first wpcb_schema() call.
	 *
	 * @var array<string, string>|null
	 */
	protected static ?array $wpcb_columns = null;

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
				'id'         => array( 'id' ),
				'title'      => array( 'title', 'name' ),
				'code'       => array( 'code' ),
				// WPCodeBox 2 uses camelCase: codeType, runType. After
				// strtolower: codetype, runtype. Include both snake_case
				// and camelCase-lowered candidates.
				'code_type'  => array( 'code_type', 'codetype', 'type', 'snippet_type' ),
				'run_type'   => array( 'run_type', 'runtype' ),
				// WPCodeBox uses a separate `hook` column (JSON) for the WP
				// hook, distinct from `location` (everywhere/specific). Keep
				// them separate so we can write both.
				'location'   => array( 'location', 'insert_location' ),
				'hook'       => array( 'hook' ),
				'conditions' => array( 'conditions' ),
				'active'     => array( 'enabled', 'active' ),
				'priority'   => array( 'priority' ),
				'folder'     => array( 'folder_id', 'folder' ),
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
	 * Map a ClearVibe location to a WPCodeBox hook name.
	 *
	 * WPCodeBox uses its own hook names (custom_frontend_header, etc.)
	 * that map to WP hooks via Snippet::mapCustomHookToWPHooks.
	 * Passing a raw WP hook name (wp_head) does not map — the snippet
	 * never fires.
	 *
	 * @param string $location ClearVibe location (wp_head, wp_footer, etc.).
	 * @return string WPCodeBox hook name (custom_frontend_header, etc.).
	 */
	private static function wpcb_map_hook( string $location ): string {
		$map = array(
			'wp_head'      => 'custom_frontend_header',
			'wp_footer'    => 'custom_frontend_footer',
			'admin_head'   => 'custom_admin_header',
			'admin_footer' => 'custom_admin_footer',
			'login_head'   => 'custom_login_header',
			'login_footer' => 'custom_login_footer',
			'plugins_loaded' => 'custom_plugins_loaded',
			'init'         => 'custom_plugins_loaded',
			'wp'           => 'custom_plugins_loaded',
			'admin_init'   => 'custom_plugins_loaded',
			'shortcode'    => 'custom_shortcode',
		);
		return $map[ $location ] ?? 'custom_plugins_loaded';
	}

	/**
	 * Build the WPCodeBox hook JSON for a given ClearVibe location.
	 *
	 * WPCodeBox stores the hook as a JSON array:
	 * [{"hook":{"value":"custom_frontend_header"},"priority":10}]
	 *
	 * @param string $location ClearVibe location.
	 * @return string JSON hook value.
	 */
	private static function wpcb_hook_json( string $location ): string {
		$hook = self::wpcb_map_hook( $location );
		return wp_json_encode( array(
			array(
				'hook'    => array( 'value' => $hook ),
				'priority' => 10,
			),
		) );
	}

	/**
	 * Build the row data for a WPCB create/update, including the
	 * camelCase columns (codeType, runType, hook, conditions) that
	 * WPCodeBox 2 requires for snippet execution.
	 *
	 * @param array  $map  Column map from wpcb_schema().
	 * @param array  $data  Validated snippet data.
	 * @param bool   $is_create Whether this is a create (vs update).
	 * @return array Row data for $wpdb->insert/update.
	 */
	private static function wpcb_build_row( array $map, array $data, bool $is_create ): array {
		$row = array(
			$map['title'] => $data['title'],
			$map['code']  => $data['code'],
		);
		if ( isset( $map['code_type'] ) ) {
			$row[ $map['code_type'] ] = $data['code_type'];
		}
		// WPCodeBox location column: 'everywhere' for global snippets.
		if ( isset( $map['location'] ) ) {
			$row[ $map['location'] ] = 'everywhere';
		}
		// WPCodeBox hook column: JSON with the mapped WP hook.
		// This is what PhpSnippet::getCode() reads to generate add_action().
		if ( isset( $map['hook'] ) ) {
			$row[ $map['hook'] ] = self::wpcb_hook_json( $data['location'] );
		}
		// runType: 'always' for server-exec types so the runner picks
		// them up. Without this, SnippetRepository::getSnippetsToExecute()
		// skips the snippet (requires runType='always').
		if ( isset( $map['run_type'] ) ) {
			$row[ $map['run_type'] ] = 'always';
		}
		// conditions: empty array JSON — no execution conditions.
		if ( isset( $map['conditions'] ) ) {
			$row[ $map['conditions'] ] = '[]';
		}
		// active: always 0 on create; on update, server-exec types go to 0.
		if ( isset( $map['active'] ) ) {
			if ( $is_create ) {
				$row[ $map['active'] ] = 0;
			} else {
				$server_exec = in_array( $data['code_type'], self::SERVER_EXEC_TYPES, true );
				if ( $server_exec ) {
					$row[ $map['active'] ] = 0;
				}
			}
		}
		return $row;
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
		// Decode the hook JSON to extract the WPCodeBox hook name, then
		// reverse-map to the ClearVibe location name for the output.
		$hook_raw = (string) $get( 'hook' );
		$location = (string) $get( 'location' );
		if ( $hook_raw ) {
			$decoded = json_decode( $hook_raw, true );
			if ( is_array( $decoded ) && isset( $decoded[0]['hook']['value'] ) ) {
				$wpcb_hook = $decoded[0]['hook']['value'];
				$location = self::wpcb_reverse_map_hook( $wpcb_hook );
			}
		}
		return array(
			'id'        => (int) $get( 'id' ),
			'title'     => (string) $get( 'title' ),
			'code'      => (string) $get( 'code' ),
			'code_type' => (string) $get( 'code_type' ),
			'location'  => $location,
			'run_type'  => (string) $get( 'run_type' ),
			'active'    => (bool) $get( 'active' ),
			'method'    => 'auto',
			'edit_url'  => admin_url( 'admin.php?page=wpcodebox2&snippet_id=' . (int) $get( 'id' ) ),
		);
	}

	/**
	 * Reverse-map a WPCodeBox hook name back to a ClearVibe location.
	 *
	 * @param string $wpcb_hook WPCodeBox hook name (custom_frontend_header, etc.).
	 * @return string ClearVibe location (wp_head, wp_footer, etc.).
	 */
	private static function wpcb_reverse_map_hook( string $wpcb_hook ): string {
		$map = array(
			'custom_frontend_header' => 'wp_head',
			'custom_frontend_footer' => 'wp_footer',
			'custom_admin_header'    => 'admin_head',
			'custom_admin_footer'    => 'admin_footer',
			'custom_login_header'    => 'login_head',
			'custom_login_footer'    => 'login_footer',
			'custom_plugins_loaded'  => 'plugins_loaded',
			'custom_shortcode'       => 'shortcode',
		);
		return $map[ $wpcb_hook ] ?? 'plugins_loaded';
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
			return new \WP_Error( 'mpc_clearvibe_wp_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
		}
		$map   = self::wpcb_schema();
		$table = self::wpcb_table();
		$idcol = sanitize_key( $map['id'] ?? 'id' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table/$idcol come from introspected schema, not user input.
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$idcol} = %d", $id ) );
		if ( ! $row ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_not_found',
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
			'locations' => array(
				'plugins_loaded',
				'init',
				'wp',
				'admin_init',
				'wp_head',
				'wp_footer',
				'admin_head',
				'admin_footer',
				'login_head',
				'login_footer',
				'shortcode',
			),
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
			return new \WP_Error( 'mpc_clearvibe_wp_wpcb_schema', __( 'WPCodeBox table schema is unrecognized — cannot write safely.', 'mpc-clearvibe-wp' ) );
		}
		$data = self::wpcb_validate( $input, null );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$syntax_error = self::check_php_syntax( array( 'code_type' => $data['code_type'], 'code' => $data['code'] ) );
		if ( is_wp_error( $syntax_error ) ) {
			return $syntax_error;
		}

		$row = self::wpcb_build_row( $map, $data, true );

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$ok = $wpdb->insert( self::wpcb_table(), $row );
		if ( ! $ok ) {
			return new \WP_Error( 'mpc_clearvibe_wp_wpcb_save_failed', __( 'WPCodeBox did not save the snippet.', 'mpc-clearvibe-wp' ) );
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
			return new \WP_Error( 'mpc_clearvibe_wp_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
		}
		$map   = self::wpcb_schema();
		$table = self::wpcb_table();
		if ( ! isset( $map['title'], $map['code'] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_wpcb_schema', __( 'WPCodeBox table schema is unrecognized — cannot write safely.', 'mpc-clearvibe-wp' ) );
		}
		$idcol = sanitize_key( $map['id'] ?? 'id' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table/$idcol come from introspected schema, not user input.
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$idcol} = %d", $id ) );
		if ( ! $existing ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_not_found',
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

		$row = self::wpcb_build_row( $map, $data, false );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->update( $table, $row, array( ( $map['id'] ?? 'id' ) => $id ) );

		$was_active = isset( $map['active'], $existing->{$map['active']} ) ? (bool) $existing->{$map['active']} : false;
		$server_exec = in_array( $data['code_type'], self::SERVER_EXEC_TYPES, true );

		return array(
			'success'     => true,
			'id'          => $id,
			'active'      => $was_active && ! $server_exec,
			'enable_url'  => admin_url( 'admin.php?page=wpcodebox2&snippet_id=' . $id ),
			'shortcode'   => null,
			'stored_code' => $data['code'],
			'next_step'   => $server_exec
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
			return new \WP_Error( 'mpc_clearvibe_wp_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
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
			return new \WP_Error( 'mpc_clearvibe_wp_missing_id', __( 'A valid snippet ID is required.', 'mpc-clearvibe-wp' ) );
		}
		$map = self::wpcb_schema();
		if ( ! isset( $map['active'] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_wpcb_schema', __( 'WPCodeBox table has no enabled/active column — cannot toggle.', 'mpc-clearvibe-wp' ) );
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

		if ( isset( $params['code_type'] ) ) {
			$type = sanitize_key( (string) $params['code_type'] );
		} elseif ( $existing ) {
			// Fail closed: an existing row with an empty/unknown stored type
			// must not be guessed as PHP — that would run token_get_all on
			// JS/CSS and reject valid code (or mis-flag the type).
			$type = sanitize_key( (string) $get( 'code_type' ) );
			if ( '' === $type ) {
				return new \WP_Error(
					'mpc_clearvibe_wp_invalid_snippet_type',
					/* translators: %s: comma-separated valid values */
					sprintf( __( 'The stored snippet has no code type. Pass code_type explicitly (one of: %s).', 'mpc-clearvibe-wp' ), implode( ', ', self::LITE_TYPES ) )
				);
			}
		} else {
			$type = 'php';
		}
		if ( ! in_array( $type, self::LITE_TYPES, true ) ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_invalid_snippet_type',
				/* translators: 1: code_type value, 2: comma-separated valid values */
				sprintf( __( 'Unknown code_type "%1$s". Valid: %2$s.', 'mpc-clearvibe-wp' ), $type, implode( ', ', self::LITE_TYPES ) )
			);
		}
		$location = isset( $params['location'] ) ? sanitize_key( (string) $params['location'] ) : '';
		// If no location was passed, read the existing hook column and
		// reverse-map it to a ClearVibe location. The `location` column in
		// WPCodeBox holds 'everywhere' (display scope), not the WP hook.
		if ( '' === $location ) {
			$existing_hook = (string) $get( 'hook' );
			if ( $existing_hook ) {
				$decoded = json_decode( $existing_hook, true );
				if ( is_array( $decoded ) && isset( $decoded[0]['hook']['value'] ) ) {
					$location = self::wpcb_reverse_map_hook( $decoded[0]['hook']['value'] );
				}
			}
			if ( '' === $location ) {
				$location = 'plugins_loaded';
			}
		}
		$code     = isset( $params['code'] ) ? (string) $params['code'] : (string) $get( 'code' );
		if ( '' === trim( $code ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_invalid_snippet_code', __( 'Snippet code is empty.', 'mpc-clearvibe-wp' ) );
		}
		if ( in_array( $type, self::SERVER_EXEC_TYPES, true ) && preg_match( '/^\s*<\?(php\b|=)?/i', $code ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_invalid_snippet_code', __( 'PHP snippets must not include the <?php opening tag — the engine adds the execution context.', 'mpc-clearvibe-wp' ) );
		}
		$title = isset( $params['title'] ) ? sanitize_text_field( (string) $params['title'] ) : ( (string) $get( 'title' ) );
		if ( '' === $title ) {
			return new \WP_Error( 'mpc_clearvibe_wp_invalid_snippet_code', __( 'Snippet title is required.', 'mpc-clearvibe-wp' ) );
		}
		return array( 'title' => $title, 'code' => $code, 'code_type' => $type, 'location' => $location );
	}

}
