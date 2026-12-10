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
	 * Route an ability call to the detected engine.
	 *
	 * @param string $method Action name.
	 * @param array  $input  Ability input.
	 * @return mixed
	 */
	private static function dispatch( string $method, array $input ) {
		$engine = self::detect_engine();
		if ( '' === $engine ) {
			return self::engine_missing_error();
		}
		if ( 'wpcode' === $engine ) {
			return MPC_ClearVibe_WP_Snippets_Engine_WPCode::call( $method, $input );
		}
		if ( 'code_snippets' === $engine ) {
			return MPC_ClearVibe_WP_Snippets_Engine_CS::call( $method, $input );
		}
		return MPC_ClearVibe_WP_Snippets_Engine_WPCB::call( $method, $input );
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
			'meta'                => self::meta( false, true, true ),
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
				'mpc_clearvibe_wp_invalid_snippet_type',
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
				'mpc_clearvibe_wp_invalid_snippet_type',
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
				'mpc_clearvibe_wp_invalid_snippet_location',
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
				'mpc_clearvibe_wp_invalid_snippet_code',
				__( 'Snippet code is empty.', 'mpc-clearvibe-wp' )
			);
		}

		// PHP snippets (php and universal) must not include the <?php opening tag.
		if ( in_array( $type, self::SERVER_EXEC_TYPES, true ) && preg_match( '/^\s*<\?(php\b|=)?/i', $code ) ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_invalid_snippet_code',
				__( 'PHP snippets must not include the <?php opening tag — the engine adds the execution context. Resubmit the code without it.', 'mpc-clearvibe-wp' )
			);
		}

		$title = isset( $params['title'] ) ? sanitize_text_field( (string) $params['title'] ) : '';

		// On update, preserve the existing title if not provided.
		if ( '' === $title && null !== $existing ) {
			$title = sanitize_text_field( (string) $existing->post_title );
		}

		if ( '' === $title ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_invalid_snippet_code',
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
	protected static function check_php_syntax( array $data ) {
		if ( ! in_array( $data['code_type'], self::SERVER_EXEC_TYPES, true ) ) {
			return true;
		}

		// Prepend <?php for server-executed types (php and universal) so
		// token_get_all parses the code as PHP, not inline HTML. Without
		// this, universal snippets are treated as HTML and always pass
		// validation — syntax errors surface as fatal errors at runtime.
		$source = in_array( $data['code_type'], self::SERVER_EXEC_TYPES, true )
			? "<?php\n" . $data['code']
			: $data['code'];

		try {
			// phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.NoSilencedErrors.Discouraged -- Suppress E_COMPILE_WARNING; we rely on the thrown ParseError below.
			@token_get_all( $source, TOKEN_PARSE );
		} catch ( \Error $e ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_php_syntax',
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
	protected static function is_snippet_active( \WPCode_Snippet $snippet ): bool {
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
	protected static function get_edit_url( \WPCode_Snippet $snippet, int $id ): string {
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
	protected static function engine_missing_error(): \WP_Error {
		return new \WP_Error(
			'mpc_clearvibe_wp_snippets_missing',
			__( 'No supported snippets plugin is active. Install WPCode, Code Snippets, or WPCodeBox 2.', 'mpc-clearvibe-wp' )
		);
	}

}
