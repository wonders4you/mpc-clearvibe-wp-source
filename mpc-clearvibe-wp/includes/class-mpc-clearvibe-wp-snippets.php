<?php
/**
 * Snippets abilities: WPCode / Code Snippets / WPCodeBox integration.
 *
 * Creates, updates, activates, deactivates, and deletes code snippets through
 * whichever snippet engine is installed. The provider auto-detects the engine
 * at call time (WPCode first, then Code Snippets, then WPCodeBox) and drives
 * that engine's own API — this provider contains zero eval. Two invariants,
 * server-enforced on every engine:
 *
 * 1. A snippet is always written INACTIVE on create, and an update never
 *    raises activation for server-executed types (php/universal). A request
 *    `active` field is ignored entirely on create/update — activation happens
 *    only through the dedicated snippets-activate ability.
 * 2. PHP snippets must not include the <?php opening tag (the engine adds the
 *    execution context). PHP syntax is validated before save using
 *    token_get_all() with TOKEN_PARSE so errors surface at write time, not at
 *    the human's activation click.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Snippets abilities: WPCode / Code Snippets / WPCodeBox 2 integration.
 */
class MPC_ClearVibe_WP_Snippets {

	/**
	 * Code types supported by WPCode Lite.
	 *
	 * @var array<int, string>
	 */
	const LITE_TYPES = array( 'php', 'html', 'js', 'css', 'universal', 'text' );

	/**
	 * Code types that require WPCode Pro (not supported).
	 *
	 * @var array<int, string>
	 */
	const PRO_TYPES = array( 'blocks', 'scss' );

	/**
	 * Code types that are server-executed and must be saved inactive on update.
	 *
	 * @var array<int, string>
	 */
	const SERVER_EXEC_TYPES = array( 'php', 'universal' );

	/**
	 * Fallback auto-insert locations when WPCode's registry cannot be introspected.
	 * Verified against WPCode Lite 2.3.7 includes/auto-insert/*.php.
	 *
	 * @var array<int, string>
	 */
	const KNOWN_LITE_LOCATIONS = array(
		'everywhere', 'frontend_only', 'admin_only', 'frontend_cl', 'on_demand',
		'site_wide_header', 'site_wide_body', 'site_wide_footer',
		'before_post', 'after_post', 'before_content', 'after_content',
		'before_paragraph', 'after_paragraph',
		'before_excerpt', 'after_excerpt', 'between_posts',
		'archive_before_post', 'archive_after_post',
		'admin_head', 'admin_footer',
	);

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'plugins_loaded', array( __CLASS__, 'load_wpcode_file_cache' ), 20 );
	}

	/**
	 * WPCode requires WPCode_File_Cache only under is_admin(), but its
	 * always-loaded logger calls it statically on REST/ability requests.
	 *
	 * @return bool
	 */
	public static function load_wpcode_file_cache(): bool {
		if ( is_admin() || class_exists( 'WPCode_File_Cache', false ) || ! defined( 'WPCODE_PLUGIN_PATH' ) ) {
			return false;
		}

		$file = WPCODE_PLUGIN_PATH . 'includes/class-wpcode-file-cache.php';
		if ( ! is_readable( $file ) ) {
			return false;
		}

		require_once $file;
		return class_exists( 'WPCode_File_Cache', false );
	}

	/**
	 * Whether WPCode's snippet API is available on this site.
	 *
	 * Feature-detects the shape we drive and fails closed if it drifted.
	 *
	 * @return bool
	 */
	public static function wpcode_available(): bool {
		return class_exists( 'WPCode_Snippet' ) && method_exists( 'WPCode_Snippet', 'save' );
	}

	/**
	 * Whether the Code Snippets plugin's API is available on this site.
	 *
	 * @return bool
	 */
	public static function code_snippets_available(): bool {
		return function_exists( 'Code_Snippets\\get_snippets' ) && function_exists( 'Code_Snippets\\save_snippet' );
	}

	/**
	 * Whether WPCodeBox 2 is installed (its snippets table exists).
	 *
	 * @return bool
	 */
	public static function wpcodebox_available(): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		return (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'wpcb_snippets' ) ) === $wpdb->prefix . 'wpcb_snippets';
	}

	/**
	 * Detect which snippet engine backs the abilities on this site.
	 *
	 * @return string 'wpcode'|'code_snippets'|'wpcodebox'|'' when none.
	 */
	public static function detect_engine(): string {
		if ( self::wpcode_available() ) {
			return 'wpcode';
		}
		if ( self::code_snippets_available() ) {
			return 'code_snippets';
		}
		if ( self::wpcodebox_available() ) {
			return 'wpcodebox';
		}
		return '';
	}

	/**
	 * Whether any supported snippet engine is available.
	 *
	 * @return bool
	 */
	public static function engine_available(): bool {
		return '' !== self::detect_engine();
	}

	/**
	 * Dispatch an execute callback to the detected engine's implementation.
	 *
	 * @param string               $method Engine-specific method suffix, e.g. 'list_snippets'.
	 * @param array<string, mixed> $input  Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function dispatch( string $method, array $input ) {
		$engine = self::detect_engine();
		if ( '' === $engine ) {
			return self::engine_missing_error();
		}
		if ( 'wpcode' === $engine ) {
			return call_user_func( array( __CLASS__, 'wpcode_' . $method ), $input );
		}
		if ( 'code_snippets' === $engine ) {
			return call_user_func( array( __CLASS__, 'cs_' . $method ), $input );
		}
		return call_user_func( array( __CLASS__, 'wpcb_' . $method ), $input );
	}

	/**
	 * Get ability definitions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/snippets-list'            => self::list_ability(),
			'mpc-clearvibe-wp/snippets-get'             => self::get_ability(),
			'mpc-clearvibe-wp/snippets-list-locations'  => self::list_locations_ability(),
			'mpc-clearvibe-wp/snippets-list-types'      => self::list_types_ability(),
			'mpc-clearvibe-wp/snippets-create'          => self::create_ability(),
			'mpc-clearvibe-wp/snippets-update'          => self::update_ability(),
			'mpc-clearvibe-wp/snippets-delete'          => self::delete_ability(),
			'mpc-clearvibe-wp/snippets-activate'        => self::activate_ability(),
			'mpc-clearvibe-wp/snippets-deactivate'      => self::deactivate_ability(),
		);
	}

	/**
	 * Common meta.
	 *
	 * @param bool $readonly    Whether the ability is read-only.
	 * @param bool $destructive Whether the ability is destructive.
	 * @param bool $idempotent  Whether the ability is idempotent.
	 * @return array<string, mixed>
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

	/* ============================================================
	 * Ability definitions
	 * ============================================================ */

	/**
	 * List snippets ability.
	 *
	 * @return array<string, mixed>
	 */
	private static function list_ability(): array {
		return array(
			'label'               => __( 'List Snippets', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists code snippets on this site via the detected engine (WPCode, Code Snippets, or WPCodeBox 2).', 'mpc-clearvibe-wp' ),
			'category'            => 'snippets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'status'   => array(
						'type'        => 'string',
						'description' => __( 'Filter by snippet status.', 'mpc-clearvibe-wp' ),
						'default'     => 'any',
						'enum'        => array( 'any', 'active', 'inactive', 'trash' ),
					),
					'code_type' => array(
						'type'        => 'string',
						'description' => __( 'Filter by code type (php, html, js, css, universal, text).', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
					'per_page'  => array(
						'type'        => 'integer',
						'description' => __( 'Number of items per page.', 'mpc-clearvibe-wp' ),
						'default'     => 20,
						'minimum'     => 1,
						'maximum'     => 100,
					),
					'page'      => array(
						'type'        => 'integer',
						'description' => __( 'Page number (1-based).', 'mpc-clearvibe-wp' ),
						'default'     => 1,
						'minimum'     => 1,
					),
					'search'    => array(
						'type'        => 'string',
						'description' => __( 'Search snippet titles and code.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
				),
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
								'code_type' => array( 'type' => 'string' ),
								'location'  => array( 'type' => 'string' ),
								'active'    => array( 'type' => 'boolean' ),
								'method'    => array( 'type' => 'string' ),
								'edit_url'  => array( 'type' => 'string' ),
							),
						),
					),
					'total'   => array( 'type' => 'integer' ),
					'pages'   => array( 'type' => 'integer' ),
				),
				'required'   => array( 'success', 'items', 'total', 'pages' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_snippets' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get snippet ability.
	 *
	 * @return array<string, mixed>
	 */
	private static function get_ability(): array {
		return array(
			'label'               => __( 'Get Snippet', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Retrieves a single snippet by ID, including its code and settings.', 'mpc-clearvibe-wp' ),
			'category'            => 'snippets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Snippet ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'snippet' => array(
						'type'       => 'object',
						'properties' => array(
							'id'        => array( 'type' => 'integer' ),
							'title'     => array( 'type' => 'string' ),
							'code'      => array( 'type' => 'string' ),
							'code_type' => array( 'type' => 'string' ),
							'location'  => array( 'type' => 'string' ),
							'active'    => array( 'type' => 'boolean' ),
							'method'    => array( 'type' => 'string' ),
							'edit_url'  => array( 'type' => 'string' ),
						),
					),
				),
				'required'   => array( 'success', 'snippet' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_snippet' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * List locations ability.
	 *
	 * @return array<string, mixed>
	 */
	private static function list_locations_ability(): array {
		return array(
			'label'               => __( 'List Snippet Locations', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists the locations/scopes available on the detected snippet engine. Use these slugs when creating or updating snippets.', 'mpc-clearvibe-wp' ),
			'category'            => 'snippets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'locations' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				),
				'required'   => array( 'success', 'locations' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_locations' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * List code types ability.
	 *
	 * @return array<string, mixed>
	 */
	private static function list_types_ability(): array {
		return array(
			'label'               => __( 'List Snippet Code Types', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists the code types supported by the detected snippet engine (php, html, js, css, plus engine-specific extras).', 'mpc-clearvibe-wp' ),
			'category'            => 'snippets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'types'   => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				),
				'required'   => array( 'success', 'types' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_types' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create snippet ability.
	 *
	 * The snippet is always saved INACTIVE. The human must activate it in
	 * wp-admin (or via the snippets-activate ability) where WPCode runs its
	 * own fatal-error check.
	 *
	 * @return array<string, mixed>
	 */
	private static function create_ability(): array {
		return array(
			'label'               => __( 'Create Snippet', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a new snippet. The snippet is always saved INACTIVE — the user must review and activate it in wp-admin or via snippets-activate.', 'mpc-clearvibe-wp' ),
			'category'            => 'snippets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'title'         => array(
						'type'        => 'string',
						'description' => __( 'Snippet title.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'code'          => array(
						'type'        => 'string',
						'description' => __( 'Snippet code. For PHP snippets, do NOT include the <?php opening tag — the snippet engine adds the execution context.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'code_type'     => array(
						'type'        => 'string',
						'description' => __( 'Code type.', 'mpc-clearvibe-wp' ),
						'default'     => 'php',
						'enum'        => self::LITE_TYPES,
					),
					'location'      => array(
						'type'        => 'string',
						'description' => __( 'Auto-insert location. Use snippets-list-locations to discover available slugs.', 'mpc-clearvibe-wp' ),
						'default'     => 'everywhere',
					),
					'insert_method' => array(
						'type'        => 'string',
						'description' => __( 'Insert method: "auto" for auto-insert at the location, "shortcode" for a [wpcode] shortcode.', 'mpc-clearvibe-wp' ),
						'default'     => 'auto',
						'enum'        => array( 'auto', 'shortcode' ),
					),
					'note'          => array(
						'type'        => 'string',
						'description' => __( 'Optional note describing what the snippet does.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
				),
				'required'             => array( 'title', 'code', 'code_type', 'location' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'     => array( 'type' => 'boolean' ),
					'id'          => array( 'type' => 'integer' ),
					'active'      => array( 'type' => 'boolean' ),
					'enable_url'  => array( 'type' => 'string' ),
					'shortcode'   => array( 'type' => array( 'string', 'null' ) ),
					'stored_code' => array( 'type' => 'string' ),
					'next_step'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'id', 'active', 'enable_url', 'next_step' ),
			),
			'execute_callback'    => array( __CLASS__, 'create_snippet' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Update snippet ability.
	 *
	 * Updates an existing snippet. For server-executed types (php, universal),
	 * the snippet is always deactivated on update — the human must re-activate
	 * it in wp-admin where WPCode runs a fresh fatal-error check. For markup
	 * types (html, js, css, text), the human's activation state is preserved.
	 *
	 * @return array<string, mixed>
	 */
	private static function update_ability(): array {
		return array(
			'label'               => __( 'Update Snippet', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates an existing snippet. For PHP/server-executed types, the snippet is deactivated on update and must be re-activated. For markup types, the activation state is preserved.', 'mpc-clearvibe-wp' ),
			'category'            => 'snippets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'            => array(
						'type'        => 'integer',
						'description' => __( 'Snippet ID to update.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'title'         => array(
						'type'        => 'string',
						'description' => __( 'New snippet title.', 'mpc-clearvibe-wp' ),
					),
					'code'          => array(
						'type'        => 'string',
						'description' => __( 'New snippet code. For PHP snippets, do NOT include the <?php opening tag.', 'mpc-clearvibe-wp' ),
					),
					'code_type'     => array(
						'type'        => 'string',
						'description' => __( 'New code type. If omitted, the existing type is preserved.', 'mpc-clearvibe-wp' ),
						'enum'        => self::LITE_TYPES,
					),
					'location'      => array(
						'type'        => 'string',
						'description' => __( 'New auto-insert location.', 'mpc-clearvibe-wp' ),
					),
					'insert_method' => array(
						'type'        => 'string',
						'description' => __( 'Insert method: "auto" or "shortcode".', 'mpc-clearvibe-wp' ),
						'enum'        => array( 'auto', 'shortcode' ),
					),
					'note'          => array(
						'type'        => 'string',
						'description' => __( 'Optional note.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'     => array( 'type' => 'boolean' ),
					'id'          => array( 'type' => 'integer' ),
					'active'      => array( 'type' => 'boolean' ),
					'enable_url'  => array( 'type' => 'string' ),
					'shortcode'   => array( 'type' => array( 'string', 'null' ) ),
					'stored_code' => array( 'type' => 'string' ),
					'next_step'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'id', 'active', 'enable_url', 'next_step' ),
			),
			'execute_callback'    => array( __CLASS__, 'update_snippet' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Delete snippet ability.
	 *
	 * @return array<string, mixed>
	 */
	private static function delete_ability(): array {
		return array(
			'label'               => __( 'Delete Snippet', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a snippet.', 'mpc-clearvibe-wp' ),
			'category'            => 'snippets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'    => array(
						'type'        => 'integer',
						'description' => __( 'Snippet ID to delete.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'force' => array(
						'type'        => 'boolean',
						'description' => __( 'If true, permanently delete instead of moving to trash.', 'mpc-clearvibe-wp' ),
						'default'     => false,
					),
				),
				'required'             => array( 'id' ),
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
			'execute_callback'    => array( __CLASS__, 'delete_snippet' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Activate snippet ability.
	 *
	 * Activates a snippet. WPCode runs its own fatal-error check during
	 * activation; if the code fatals, the snippet is automatically deactivated.
	 *
	 * @return array<string, mixed>
	 */
	private static function activate_ability(): array {
		return array(
			'label'               => __( 'Activate Snippet', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Activates a snippet on the detected engine. WPCode runs a fatal-error check during activation — if the code fatals, the snippet is automatically deactivated.', 'mpc-clearvibe-wp' ),
			'category'            => 'snippets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Snippet ID to activate.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'active'  => array( 'type' => 'boolean' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'active', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'activate_snippet' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Deactivate snippet ability.
	 *
	 * @return array<string, mixed>
	 */
	private static function deactivate_ability(): array {
		return array(
			'label'               => __( 'Deactivate Snippet', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deactivates a snippet.', 'mpc-clearvibe-wp' ),
			'category'            => 'snippets',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Snippet ID to deactivate.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'active'  => array( 'type' => 'boolean' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'active', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'deactivate_snippet' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}


	/* ============================================================
	 * Public dispatch (engine-aware)
	 * ============================================================ */

	/**
	 * List snippets through the detected engine.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function list_snippets( array $input ) {
		return self::dispatch( 'list_snippets', $input );
	}

	/**
	 * Get a single snippet through the detected engine.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function get_snippet( array $input ) {
		return self::dispatch( 'get_snippet', $input );
	}

	/**
	 * List locations/scopes for the detected engine.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function list_locations( array $input ) {
		return self::dispatch( 'list_locations', $input );
	}

	/**
	 * List code types for the detected engine.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function list_types( array $input ) {
		return self::dispatch( 'list_types', $input );
	}

	/**
	 * Create a snippet through the detected engine.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function create_snippet( array $input ) {
		return self::dispatch( 'create_snippet', $input );
	}

	/**
	 * Update a snippet through the detected engine.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function update_snippet( array $input ) {
		return self::dispatch( 'update_snippet', $input );
	}

	/**
	 * Delete a snippet through the detected engine.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function delete_snippet( array $input ) {
		return self::dispatch( 'delete_snippet', $input );
	}

	/**
	 * Activate a snippet through the detected engine.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function activate_snippet( array $input ) {
		return self::dispatch( 'activate_snippet', $input );
	}

	/**
	 * Deactivate a snippet through the detected engine.
	 *
	 * @param array<string, mixed> $input Input parameters.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function deactivate_snippet( array $input ) {
		return self::dispatch( 'deactivate_snippet', $input );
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

	/* ============================================================
	 * Helpers
	 * ============================================================ */

	/**
	 * Validate the request and build the WPCode_Snippet constructor data.
	 *
	 * Pure of WPCode itself so the activation invariant is testable.
	 *
	 * @param array<string, mixed> $params   Input parameters.
	 * @param \WP_Post|null        $existing The snippet post being updated (null on create).
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function validate_snippet_data( array $params, $existing = null ) {
		$type = isset( $params['code_type'] ) ? sanitize_key( (string) $params['code_type'] ) : '';

		// On update, preserve the existing code_type if not provided.
		if ( '' === $type && null !== $existing ) {
			$existing_snippet = new \WPCode_Snippet( $existing->ID );
			$type = sanitize_key( (string) $existing_snippet->get_code_type() );
		}

		if ( in_array( $type, self::PRO_TYPES, true ) ) {
			return new \WP_Error(
				'simple_press_mpc_invalid_snippet_type',
				sprintf(
					/* translators: 1: code type, 2: valid types */
					__( 'Code type "%1$s" requires WPCode Pro and is not supported. Valid types: %2$s.', 'mpc-clearvibe-wp' ),
					$type,
					implode( ', ', self::LITE_TYPES )
				)
			);
		}

		if ( ! in_array( $type, self::LITE_TYPES, true ) ) {
			return new \WP_Error(
				'simple_press_mpc_invalid_snippet_type',
				sprintf(
					/* translators: 1: code type, 2: valid types */
					__( 'Unknown code_type "%1$s". Valid types: %2$s.', 'mpc-clearvibe-wp' ),
					$type,
					implode( ', ', self::LITE_TYPES )
				)
			);
		}

		$location = isset( $params['location'] ) ? sanitize_key( (string) $params['location'] ) : '';

		// On update, preserve the existing location if not provided.
		if ( '' === $location && null !== $existing ) {
			$existing_snippet = new \WPCode_Snippet( $existing->ID );
			$location = sanitize_key( (string) $existing_snippet->get_location() );
		}

		$valid = self::registered_locations();
		if ( ! in_array( $location, $valid, true ) ) {
			return new \WP_Error(
				'simple_press_mpc_invalid_snippet_location',
				sprintf(
					/* translators: 1: location slug, 2: valid slugs */
					__( 'Unknown location "%1$s". Locations registered on this site: %2$s.', 'mpc-clearvibe-wp' ),
					$location,
					implode( ', ', $valid )
				)
			);
		}

		$code = isset( $params['code'] ) ? (string) $params['code'] : '';

		// On update, preserve the existing code if not provided.
		if ( '' === trim( $code ) && null !== $existing ) {
			$code = (string) $existing->post_content;
		}

		if ( '' === trim( $code ) ) {
			return new \WP_Error(
				'simple_press_mpc_invalid_snippet_code',
				__( 'Snippet code is empty.', 'mpc-clearvibe-wp' )
			);
		}

		// PHP snippets must not include the <?php opening tag.
		if ( 'php' === $type && preg_match( '/^\s*<\?(php\b|=)?/i', $code ) ) {
			return new \WP_Error(
				'simple_press_mpc_invalid_snippet_code',
				__( 'PHP snippets must not include the <?php opening tag — WPCode adds the execution context. Resubmit the code without it.', 'mpc-clearvibe-wp' )
			);
		}

		$title = isset( $params['title'] ) ? sanitize_text_field( (string) $params['title'] ) : '';

		// On update, preserve the existing title if not provided.
		if ( '' === $title && null !== $existing ) {
			$title = sanitize_text_field( (string) $existing->post_title );
		}

		if ( '' === $title ) {
			return new \WP_Error(
				'simple_press_mpc_invalid_snippet_code',
				__( 'Snippet title is required.', 'mpc-clearvibe-wp' )
			);
		}

		$insert_method = isset( $params['insert_method'] ) ? (string) $params['insert_method'] : 'auto';
		$auto_insert   = ( 'shortcode' === $insert_method ) ? 0 : 1;

		$data = array(
			'title'       => $title,
			'code'        => $code,
			'code_type'   => $type,
			'location'    => $location,
			'auto_insert' => $auto_insert,
			'active'      => false,
		);

		if ( null !== $existing ) {
			$data['id'] = (int) $existing->ID;

			// Preserve the human's activation for markup types, never raise it.
			// Server-executed types go back to disabled on update: WPCode's
			// activation check evals $this->code pre-unslash (it only unslashes
			// when its own admin $_POST is present), so re-activating here would
			// fail on any quoted code — and a fresh human enable re-runs that
			// check on the stored form anyway, which is the safer loop.
			$data['active'] = ( 'publish' === $existing->post_status )
				&& ! in_array( $type, self::SERVER_EXEC_TYPES, true );
		}

		return $data;
	}

	/**
	 * Check PHP syntax for server-executed snippet types.
	 *
	 * Uses token_get_all() with TOKEN_PARSE so PHP throws ParseError on
	 * invalid syntax. Runs in-process — no shell exec or temp binaries.
	 *
	 * @param array<string, mixed> $data Validated snippet data.
	 * @return true|\WP_Error
	 */
	private static function check_php_syntax( array $data ) {
		if ( ! in_array( $data['code_type'], self::SERVER_EXEC_TYPES, true ) ) {
			return true;
		}

		$source = 'php' === $data['code_type'] ? "<?php\n" . $data['code'] : $data['code'];

		try {
			// phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.NoSilencedErrors.Discouraged -- Suppress E_COMPILE_WARNING; we rely on the thrown ParseError below.
			@token_get_all( $source, TOKEN_PARSE );
		} catch ( \Error $e ) {
			return new \WP_Error(
				'simple_press_mpc_php_syntax',
				sprintf(
					/* translators: 1: error details */
					__( 'Syntax error in snippet: %1$s', 'mpc-clearvibe-wp' ),
					$e->getMessage()
				)
			);
		}

		return true;
	}

	/**
	 * Location slugs valid on THIS site: WPCode's registered auto-insert
	 * locations at runtime, unioned with the known Lite set as a floor.
	 *
	 * @return array<int, string>
	 */
	public static function registered_locations(): array {
		$locations = array();
		if ( function_exists( 'wpcode' ) && isset( wpcode()->auto_insert ) && is_object( wpcode()->auto_insert ) && method_exists( wpcode()->auto_insert, 'get_types' ) ) {
			foreach ( (array) wpcode()->auto_insert->get_types() as $type ) {
				if ( ! is_object( $type ) ) {
					continue;
				}
				$locs = method_exists( $type, 'get_locations' ) ? $type->get_locations() : ( isset( $type->locations ) ? $type->locations : array() );
				foreach ( array_keys( (array) $locs ) as $slug ) {
					if ( is_string( $slug ) && '' !== $slug ) {
						$locations[] = $slug;
					}
				}
			}
		}

		return array_values( array_unique( array_merge( $locations, self::KNOWN_LITE_LOCATIONS ) ) );
	}

	/**
	 * Whether a snippet is active.
	 *
	 * @param \WPCode_Snippet $snippet The snippet object.
	 * @return bool
	 */
	private static function is_snippet_active( \WPCode_Snippet $snippet ): bool {
		if ( method_exists( $snippet, 'is_active' ) ) {
			return (bool) $snippet->is_active();
		}
		return 'publish' === get_post_status( $snippet->get_id() );
	}

	/**
	 * Get the edit URL for a snippet.
	 *
	 * @param \WPCode_Snippet $snippet The snippet object.
	 * @param int             $id      The snippet ID.
	 * @return string
	 */
	private static function get_edit_url( \WPCode_Snippet $snippet, int $id ): string {
		if ( method_exists( $snippet, 'get_edit_url' ) ) {
			return (string) $snippet->get_edit_url();
		}
		return admin_url( 'admin.php?page=wpcode-snippet-manager&snippet_id=' . $id );
	}

	/**
	 * Return a WP_Error indicating no snippet engine is available.
	 *
	 * @return \WP_Error
	 */
	private static function engine_missing_error(): \WP_Error {
		return new \WP_Error(
			'simple_press_mpc_snippets_missing',
			__( 'No supported snippets plugin is active. Install WPCode, Code Snippets, or WPCodeBox 2.', 'mpc-clearvibe-wp' )
		);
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
		if ( 'php' === $type && preg_match( '/^\s*<\?(php\b|=)?/i', $code ) ) {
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

	/* ============================================================
	 * WPCodeBox 2 backend
	 * ============================================================ */

	/**
	 * WPCodeBox 2 stores snippets in {prefix}wpcb_snippets. The plugin has no
	 * public PHP API stable enough to rely on, so we introspect the table
	 * schema once and write rows directly with the columns that exist.
	 */

	/**
	 * Cached column map for the wpcb_snippets table.
	 *
	 * @var array<string, string>|null
	 */
	private static $wpcb_columns = null;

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
