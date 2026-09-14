<?php
/**
 * Breakdance provider for MPC-ClearVibe-WP.
 *
 * @package MPC_ClearVibe_WP_For_Breakdance
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Breakdance abilities provider.
 */
class MPC_ClearVibe_WP_For_Breakdance {

	const CATEGORY         = 'breakdance';
	const CATEGORY_TEMPLATES = 'breakdance-templates';
	const CATEGORY_CONTENT  = 'breakdance-content';
	const CATEGORY_GLOBAL   = 'breakdance-global';
	const CATEGORY_FORMS    = 'breakdance-forms';
	const CATEGORY_MAINT    = 'breakdance-maintenance';

	/**
	 * Initialize hooks.
	 */
	public static function init(): void {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_categories' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
		add_filter( 'mpc_clearvibe_wp_provider_groups', array( __CLASS__, 'register_provider' ) );
		add_filter( 'mpc_clearvibe_wp_default_disabled_categories', array( __CLASS__, 'disable_by_default' ) );
		add_filter( 'mpc_clearvibe_wp_category_warnings', array( __CLASS__, 'register_category_warnings' ) );
	}

	/**
	 * Add this class to the ClearVibe loader via filter (declarative, no
	 * side-effect mutation of MPC_ClearVibe_WP_Loader::$groups).
	 *
	 * @param array<int, class-string> $groups Provider classes.
	 * @return array<int, class-string>
	 */
	public static function register_provider( array $groups ): array {
		$groups[] = __CLASS__;
		return $groups;
	}

	/**
	 * Get categories.
	 */
	public static function get_categories(): array {
		return array(
			self::CATEGORY => array(
				'label'       => __( 'Breakdance', 'mpc-clearvibe-wp-for-breakdance' ),
				'description' => __( 'Breakdance general: version, info, global settings.', 'mpc-clearvibe-wp-for-breakdance' ),
			),
			self::CATEGORY_TEMPLATES => array(
				'label'       => __( 'Breakdance Templates', 'mpc-clearvibe-wp-for-breakdance' ),
				'description' => __( 'Breakdance templates: list, create, update, delete, conditions.', 'mpc-clearvibe-wp-for-breakdance' ),
			),
			self::CATEGORY_CONTENT => array(
				'label'       => __( 'Breakdance Content', 'mpc-clearvibe-wp-for-breakdance' ),
				'description' => __( 'Breakdance builder content: tree, nodes, render, cache.', 'mpc-clearvibe-wp-for-breakdance' ),
			),
			self::CATEGORY_GLOBAL => array(
				'label'       => __( 'Breakdance Global Design', 'mpc-clearvibe-wp-for-breakdance' ),
				'description' => __( 'Breakdance global settings, classes, presets, variables, custom CSS.', 'mpc-clearvibe-wp-for-breakdance' ),
			),
			self::CATEGORY_FORMS => array(
				'label'       => __( 'Breakdance Forms', 'mpc-clearvibe-wp-for-breakdance' ),
				'description' => __( 'Breakdance form submissions (read, export, delete). Contains personal data.', 'mpc-clearvibe-wp-for-breakdance' ),
			),
			self::CATEGORY_MAINT => array(
				'label'       => __( 'Breakdance Maintenance', 'mpc-clearvibe-wp-for-breakdance' ),
				'description' => __( 'Breakdance CSS cache, settings export/import.', 'mpc-clearvibe-wp-for-breakdance' ),
			),
		);
	}

	/**
	 * Register categories.
	 */
	public static function register_categories(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) { return; }
		foreach ( self::get_categories() as $slug => $args ) {
			if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( $slug ) ) { continue; }
			wp_register_ability_category( $slug, array( 'label' => $args['label'], 'description' => $args['description'] ) );
		}
	}

	/**
	 * Keep all Breakdance categories off until an administrator enables them.
	 *
	 * @param array<int, string> $categories Disabled category slugs.
	 * @return array<int, string>
	 */
	public static function disable_by_default( array $categories ): array {
		foreach ( self::get_categories() as $slug => $_ ) {
			$categories[] = $slug;
		}
		return $categories;
	}

	/**
	 * Warn that Breakdance categories expose builder and form data.
	 *
	 * @param array<string, string> $warnings Category warnings.
	 * @return array<string, string>
	 */
	public static function register_category_warnings( array $warnings ): array {
		$warnings[ self::CATEGORY ]        = __( 'An MCP client will be able to read and modify Breakdance global settings. Enable only if you trust the client.', 'mpc-clearvibe-wp-for-breakdance' );
		$warnings[ self::CATEGORY_CONTENT ] = __( 'An MCP client will be able to read and replace the builder element tree on posts. Incorrect tree JSON can break the page layout.', 'mpc-clearvibe-wp-for-breakdance' );
		$warnings[ self::CATEGORY_GLOBAL ]  = __( 'An MCP client will be able to modify global classes, presets, variables, and custom CSS. Changes affect the entire site.', 'mpc-clearvibe-wp-for-breakdance' );
		$warnings[ self::CATEGORY_FORMS ]   = __( 'Form submissions contain personal data (names, emails, IP addresses). Enable only if you accept the privacy risk (GDPR).', 'mpc-clearvibe-wp-for-breakdance' );
		return $warnings;
	}

	private static function prefix(): string { return 'mpc-clearvibe-wp/bd-'; }

	protected static function cap( string $capability ): callable {
		return function () use ( $capability ): bool|WP_Error {
			if ( ! current_user_can( $capability ) ) {
				return new WP_Error( 'insufficient_permissions', sprintf( 'Requires %s capability.', $capability ), array( 'status' => 403 ) );
			}
			return true;
		};
	}

	protected static function reg( string $name, string $label, string $description, string $category, array $input_props, callable $callback, string $cap = 'edit_posts' ): void {
		$schema = array( 'type' => 'object', 'properties' => array() );
		$required = array();
		foreach ( $input_props as $key => $args ) {
			$schema['properties'][ $key ] = array( 'type' => $args['type'] );
			if ( ! empty( $args['required'] ) ) { $required[] = $key; }
		}
		if ( empty( $schema['properties'] ) ) {
			$schema['properties'] = new stdClass();
			$schema['additionalProperties'] = false;
		}
		if ( ! empty( $required ) ) { $schema['required'] = $required; }
		MPC_ClearVibe_WP_Addon_Security::register_ability( $name, array(
			'label'               => __( $label, 'mpc-clearvibe-wp-for-breakdance' ),
			'description'         => __( $description, 'mpc-clearvibe-wp-for-breakdance' ),
			'category'            => $category,
			'permission_callback' => self::cap( $cap ),
			'input_schema'        => $schema,
			'output_schema'       => array( 'type' => 'object' ),
			'execute_callback'    => $callback,
		) );
	}

	// ═══════════════════════════════════════════════════════════
	// BREAKDANCE-SPECIFIC HELPERS
	// ═══════════════════════════════════════════════════════════

	/**
	 * Verify the post exists and the current user can edit it.
	 * Returns WP_Post on success, error array on failure.
	 *
	 * @param int   $post_id Post ID.
	 * @return \WP_Post|array{error: string}
	 */
	private static function check_post_access( int $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return array( 'error' => 'Post not found.' );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return array( 'error' => 'You do not have permission to edit this post.' );
		}
		return $post;
	}

	/**
	 * Option prefix used by Breakdance (also Oxygen 6 — same codebase).
	 */
	private static function option_prefix(): string {
		if ( function_exists( '\Breakdance\Data\get_global_option' ) ) {
			// Breakdance stores global options under the oxygen_ prefix.
			return 'oxygen_';
		}
		return 'oxygen_';
	}

	/**
	 * Read a Breakdance global option, preferring the Breakdance API.
	 */
	private static function get_global_option( string $field ) {
		if ( function_exists( '\Breakdance\Data\get_global_option' ) ) {
			return \Breakdance\Data\get_global_option( $field );
		}
		return get_option( self::option_prefix() . $field );
	}

	/**
	 * Write a Breakdance global option, preferring the Breakdance API.
	 */
	private static function set_global_option( string $field, $value ): void {
		if ( function_exists( '\Breakdance\Data\set_global_option' ) ) {
			\Breakdance\Data\set_global_option( $field, $value );
			return;
		}
		update_option( self::option_prefix() . $field, $value );
	}

	/**
	 * Get the Breakdance template CPT slug.
	 */
	private static function template_cpt(): string {
		return 'breakdance_template';
	}

	/**
	 * Get the form submissions CPT slug.
	 */
	private static function form_cpt(): string {
		return 'breakdance_form_res';
	}

	/**
	 * Check if Breakdance is active (or Oxygen 6 — same codebase).
	 */
	private static function is_active(): bool {
		return defined( 'BREAKDANCE_VERSION' ) || defined( '__BREAKDANCE_VERSION' )
			|| defined( 'BREAKDANCE_MODE' ) || defined( 'OXYGEN_VERSION' )
			|| class_exists( '\Breakdance\Render\Render' )
			|| function_exists( '\Breakdance\Render\render' );
	}

	/**
	 * Whitelisted element-type conversions: source type => target type =>
	 * config. NEVER a free-for-all "any type → any type" — a pair lands
	 * here only after both element schemas were compared and the
	 * conversion was smoke-tested on a throwaway page on dev.
	 *
	 * Pair config: 'label' (string), 'notes' (string[] warnings surfaced
	 * in the report), 'map' (optional callable( array $node ): string[]
	 * that may rewrite data.properties and returns descriptions of what
	 * it mapped).
	 *
	 * @return array<string, array<string, array{label:string, notes:string[], map:?callable}>>
	 */
	private static function conversion_pairs(): array {
		$pairs = array(
			// Verified on dev (2026-09-13, see Flow for Breakdance): the
			// type swap keeps id, meta.classes and children; renders as a
			// native <section> with the full Design panel.
			'EssentialElements\\Container' => array(
				'EssentialElements\\Section' => array(
					'label' => 'Container → Section',
					'notes' => array(
						'Native Section adds its own .section-container wrapper (max-width + padding). If the element wraps an inner max-width container already, add a CSS reset such as: .bde-section.your-class > .section-container { display:block; max-width:none; padding:0; }',
						'The auto-class changes from bde-f-container-* to bde-section-* — CSS scoped to the old auto-class stops applying.',
					),
					'map'   => null,
				),
			),
		);

		/**
		 * Extend/adjust the element-conversion whitelist. Receives the raw
		 * pair map: [ source_type => [ target_type => config ] ].
		 */
		$filtered = apply_filters( 'mpc_clearvibe_wp_bd_conversion_pairs', $pairs );
		return is_array( $filtered ) ? $filtered : $pairs;
	}

	// ═══════════════════════════════════════════════════════════
	// REGISTER ABILITIES
	// ═══════════════════════════════════════════════════════════

	/**
	 * Register all abilities.
	 */
	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) { return; }
		$p = self::prefix();

		// ─── General (4) ───────────────────────────────────────
		self::reg( $p . 'get-version', 'Get Breakdance version', 'Returns Breakdance version and brand mode (Breakdance or Oxygen 6).', self::CATEGORY, array(), array( __CLASS__, 'get_version' ) );
		self::reg( $p . 'get-info', 'Get Breakdance info', 'Returns post types, template types, and content counts.', self::CATEGORY, array(), array( __CLASS__, 'get_info' ) );
		self::reg( $p . 'get-settings', 'Get Breakdance settings', 'Returns Breakdance global settings.', self::CATEGORY, array(), array( __CLASS__, 'get_settings' ), 'manage_options' );
		self::reg( $p . 'update-settings', 'Update Breakdance settings', 'Updates Breakdance global settings (shallow merge).', self::CATEGORY, array( 'settings' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_settings' ), 'manage_options' );

		// ─── Templates (8) ──────────────────────────────────────
		self::reg( $p . 'list-templates', 'List Breakdance templates', 'Lists all Breakdance template posts.', self::CATEGORY_TEMPLATES, array( 'per_page' => array( 'type' => 'integer' ), 'page' => array( 'type' => 'integer' ) ), array( __CLASS__, 'list_templates' ) );
		self::reg( $p . 'get-template', 'Get Breakdance template', 'Gets a single Breakdance template by ID.', self::CATEGORY_TEMPLATES, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_template' ) );
		self::reg( $p . 'create-template', 'Create Breakdance template', 'Creates a new Breakdance template.', self::CATEGORY_TEMPLATES, array( 'title' => array( 'type' => 'string', 'required' => true ), 'type' => array( 'type' => 'string', 'description' => 'single, archive, 404, search, all-singles, header, footer, etc.' ) ), array( __CLASS__, 'create_template' ), 'edit_posts' );
		self::reg( $p . 'update-template', 'Update Breakdance template', 'Updates a Breakdance template post.', self::CATEGORY_TEMPLATES, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'title' => array( 'type' => 'string' ), 'status' => array( 'type' => 'string' ) ), array( __CLASS__, 'update_template' ), 'edit_posts' );
		self::reg( $p . 'delete-template', 'Delete Breakdance template', 'Deletes a Breakdance template. Templates are site-wide layouts — requires manage_options.', self::CATEGORY_TEMPLATES, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'force' => array( 'type' => 'boolean' ) ), array( __CLASS__, 'delete_template' ), 'manage_options' );
		self::reg( $p . 'get-template-settings', 'Get Breakdance template settings', 'Gets template conditions and type for a template.', self::CATEGORY_TEMPLATES, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_template_settings' ) );
		self::reg( $p . 'update-template-settings', 'Update Breakdance template settings', 'Updates template conditions and type.', self::CATEGORY_TEMPLATES, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'settings' => array( 'type' => 'object', 'required' => true, 'description' => 'type, ruleGroups, priority, fallback' ) ), array( __CLASS__, 'update_template_settings' ), 'edit_posts' );
		self::reg( $p . 'list-template-types', 'List Breakdance template types', 'Lists all available Breakdance template types.', self::CATEGORY_TEMPLATES, array(), array( __CLASS__, 'list_template_types' ) );

		// ─── Builder Content (10) ──────────────────────────────
		self::reg( $p . 'get-builder-tree', 'Get Breakdance builder tree', 'Reads and decodes the Breakdance element tree for a post.', self::CATEGORY_CONTENT, array( 'post_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_builder_tree' ) );
		self::reg( $p . 'list-nodes', 'List Breakdance nodes', 'Lists all element nodes as a flat list with breadcrumb paths, labels, classes and children counts — easier to navigate than the raw tree JSON.', self::CATEGORY_CONTENT, array( 'post_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'list_nodes' ) );
		self::reg( $p . 'update-builder-tree', 'Update Breakdance builder tree', 'Replaces the entire element tree for a post. Pass a JSON string of the tree. Set dry_run=true to validate without writing.', self::CATEGORY_CONTENT, array( 'post_id' => array( 'type' => 'integer', 'required' => true ), 'tree' => array( 'type' => 'string', 'required' => true, 'format' => 'raw', 'description' => 'JSON string of the Breakdance element tree' ), 'dry_run' => array( 'type' => 'boolean', 'description' => 'If true, validate the tree JSON and return a preview without writing.' ) ), array( __CLASS__, 'update_builder_tree' ), 'edit_posts' );
		self::reg( $p . 'get-node', 'Get Breakdance node', 'Gets a single element node by ID from the tree.', self::CATEGORY_CONTENT, array( 'post_id' => array( 'type' => 'integer', 'required' => true ), 'node_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_node' ) );
		self::reg( $p . 'update-node', 'Update Breakdance node', 'Updates a single element node by ID in the tree. Set dry_run=true to preview the replacement without writing.', self::CATEGORY_CONTENT, array( 'post_id' => array( 'type' => 'integer', 'required' => true ), 'node_id' => array( 'type' => 'integer', 'required' => true ), 'node' => array( 'type' => 'object', 'required' => true, 'description' => 'Replacement node data' ), 'dry_run' => array( 'type' => 'boolean', 'description' => 'If true, return the would-be-saved node without writing.' ) ), array( __CLASS__, 'update_node' ), 'edit_posts' );
		self::reg( $p . 'add-node', 'Add Breakdance node', 'Adds a new element node to the tree as a child of the specified parent (0 for root).', self::CATEGORY_CONTENT, array( 'post_id' => array( 'type' => 'integer', 'required' => true ), 'parent_id' => array( 'type' => 'integer', 'required' => true, 'description' => 'Parent node ID, 0 for root' ), 'node' => array( 'type' => 'object', 'required' => true, 'description' => 'New node data (id will be auto-assigned)' ) ), array( __CLASS__, 'add_node' ), 'edit_posts' );
		self::reg( $p . 'delete-node', 'Delete Breakdance node', 'Removes an element node by ID from the tree.', self::CATEGORY_CONTENT, array( 'post_id' => array( 'type' => 'integer', 'required' => true ), 'node_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'delete_node' ), 'edit_posts' );
		self::reg( $p . 'convert-element', 'Convert Breakdance element type', 'Converts an element to a whitelisted native type in place, preserving id, classes and children (e.g. Fundamental Container → native Section). dry_run returns a report without writing. Extend the whitelist via the mpc_clearvibe_wp_bd_conversion_pairs filter.', self::CATEGORY_CONTENT, array( 'post_id' => array( 'type' => 'integer', 'required' => true ), 'node_id' => array( 'type' => 'integer', 'required' => true ), 'target_type' => array( 'type' => 'string', 'required' => true, 'description' => 'Target element type, e.g. EssentialElements\\Section' ), 'dry_run' => array( 'type' => 'boolean', 'description' => 'If true, return the conversion report without writing.' ) ), array( __CLASS__, 'convert_element' ), 'edit_posts' );
		self::reg( $p . 'render-post', 'Render Breakdance post', 'Server-side renders a post/template and returns the HTML.', self::CATEGORY_CONTENT, array( 'post_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'render_post' ) );
		self::reg( $p . 'clear-post-cache', 'Clear Breakdance post cache', 'Clears the CSS cache for a single post.', self::CATEGORY_CONTENT, array( 'post_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'clear_post_cache' ), 'edit_posts' );
		self::reg( $p . 'list-backups', 'List Breakdance tree backups', 'Lists recent _breakdance_data backups for a post (rotating 10). Each tree write (update-builder-tree, update-node, add-node, delete-node) creates a backup first.', self::CATEGORY_CONTENT, array( 'post_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'list_backups' ), 'edit_posts' );
		self::reg( $p . 'restore-backup', 'Restore Breakdance tree backup', 'Restores a previous _breakdance_data backup by timestamp, overwriting the current tree. The current tree is backed up before the restore.', self::CATEGORY_CONTENT, array( 'post_id' => array( 'type' => 'integer', 'required' => true ), 'timestamp' => array( 'type' => 'integer', 'required' => true, 'description' => 'Backup timestamp from list-backups' ) ), array( __CLASS__, 'restore_backup' ), 'edit_posts' );

		// ─── Global Design (15) ────────────────────────────────
		self::reg( $p . 'get-global-settings', 'Get Breakdance global settings', 'Returns the Breakdance global settings envelope.', self::CATEGORY_GLOBAL, array(), array( __CLASS__, 'get_global_settings' ), 'manage_options' );
		self::reg( $p . 'update-global-settings', 'Update Breakdance global settings', 'Patches the Breakdance global settings (shallow merge).', self::CATEGORY_GLOBAL, array( 'settings' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_global_settings' ), 'manage_options' );
		self::reg( $p . 'list-global-classes', 'List Breakdance global classes', 'Lists all Breakdance CSS selectors/classes.', self::CATEGORY_GLOBAL, array(), array( __CLASS__, 'list_global_classes' ), 'manage_options' );
		self::reg( $p . 'get-global-class', 'Get Breakdance global class', 'Gets a single Breakdance CSS class by name.', self::CATEGORY_GLOBAL, array( 'name' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_global_class' ), 'manage_options' );
		self::reg( $p . 'create-global-class', 'Create Breakdance global class', 'Creates a new Breakdance CSS class.', self::CATEGORY_GLOBAL, array( 'name' => array( 'type' => 'string', 'required' => true ), 'properties' => array( 'type' => 'object' ) ), array( __CLASS__, 'create_global_class' ), 'manage_options' );
		self::reg( $p . 'update-global-class', 'Update Breakdance global class', 'Updates an existing Breakdance CSS class.', self::CATEGORY_GLOBAL, array( 'name' => array( 'type' => 'string', 'required' => true ), 'properties' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_global_class' ), 'manage_options' );
		self::reg( $p . 'delete-global-class', 'Delete Breakdance global class', 'Deletes a Breakdance CSS class by name.', self::CATEGORY_GLOBAL, array( 'name' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'delete_global_class' ), 'manage_options' );
		self::reg( $p . 'list-presets', 'List Breakdance presets', 'Lists all Breakdance design presets.', self::CATEGORY_GLOBAL, array(), array( __CLASS__, 'list_presets' ), 'manage_options' );
		self::reg( $p . 'get-preset', 'Get Breakdance preset', 'Gets a single Breakdance design preset by ID.', self::CATEGORY_GLOBAL, array( 'id' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_preset' ), 'manage_options' );
		self::reg( $p . 'update-preset', 'Update Breakdance preset', 'Updates a Breakdance design preset.', self::CATEGORY_GLOBAL, array( 'id' => array( 'type' => 'string', 'required' => true ), 'preset' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_preset' ), 'manage_options' );
		self::reg( $p . 'list-variables', 'List Breakdance variables', 'Lists all Breakdance design variables (CSS custom properties).', self::CATEGORY_GLOBAL, array(), array( __CLASS__, 'list_variables' ), 'manage_options' );
		self::reg( $p . 'get-variable', 'Get Breakdance variable', 'Gets a single Breakdance design variable by ID.', self::CATEGORY_GLOBAL, array( 'id' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_variable' ), 'manage_options' );
		self::reg( $p . 'update-variable', 'Update Breakdance variable', 'Updates a Breakdance design variable.', self::CATEGORY_GLOBAL, array( 'id' => array( 'type' => 'string', 'required' => true ), 'variable' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_variable' ), 'manage_options' );
		self::reg( $p . 'get-global-css', 'Get Breakdance global CSS', 'Returns the Breakdance global custom CSS.', self::CATEGORY_GLOBAL, array(), array( __CLASS__, 'get_global_css' ), 'manage_options' );
		self::reg( $p . 'update-global-css', 'Update Breakdance global CSS', 'Updates the Breakdance global custom CSS.', self::CATEGORY_GLOBAL, array( 'css' => array( 'type' => 'string', 'required' => true, 'format' => 'raw' ) ), array( __CLASS__, 'update_global_css' ), 'manage_options' );

		// ─── Forms (4) ─────────────────────────────────────────
		self::reg( $p . 'list-form-submissions', 'List Breakdance form submissions', 'Lists Breakdance form submissions. Contains personal data.', self::CATEGORY_FORMS, array( 'per_page' => array( 'type' => 'integer' ), 'page' => array( 'type' => 'integer' ) ), array( __CLASS__, 'list_form_submissions' ), 'manage_options' );
		self::reg( $p . 'get-form-submission', 'Get Breakdance form submission', 'Gets a single form submission by ID. Contains personal data.', self::CATEGORY_FORMS, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_form_submission' ), 'manage_options' );
		self::reg( $p . 'delete-form-submission', 'Delete Breakdance form submission', 'Deletes a form submission.', self::CATEGORY_FORMS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'force' => array( 'type' => 'boolean' ) ), array( __CLASS__, 'delete_form_submission' ), 'manage_options' );
		self::reg( $p . 'export-form-submissions', 'Export Breakdance form submissions', 'Exports form submissions as CSV/JSON.', self::CATEGORY_FORMS, array( 'format' => array( 'type' => 'string', 'description' => 'csv or json' ) ), array( __CLASS__, 'export_form_submissions' ), 'manage_options' );

		// ─── Maintenance (5) ───────────────────────────────────
		self::reg( $p . 'regenerate-css', 'Regenerate Breakdance CSS', 'Regenerates the Breakdance CSS cache for all posts.', self::CATEGORY_MAINT, array(), array( __CLASS__, 'regenerate_css' ), 'manage_options' );
		self::reg( $p . 'clear-cache-all', 'Clear all Breakdance cache', 'Clears all Breakdance CSS cache.', self::CATEGORY_MAINT, array(), array( __CLASS__, 'clear_cache_all' ), 'manage_options' );
		self::reg( $p . 'get-cache-info', 'Get Breakdance cache info', 'Returns info about the Breakdance CSS cache.', self::CATEGORY_MAINT, array(), array( __CLASS__, 'get_cache_info' ), 'manage_options' );
		self::reg( $p . 'export-settings', 'Export Breakdance settings', 'Exports Breakdance global settings, presets, selectors, and variables.', self::CATEGORY_MAINT, array(), array( __CLASS__, 'export_settings' ), 'manage_options' );
		self::reg( $p . 'import-settings', 'Import Breakdance settings', 'Imports Breakdance settings from a JSON string.', self::CATEGORY_MAINT, array( 'json' => array( 'type' => 'string', 'required' => true, 'format' => 'raw' ) ), array( __CLASS__, 'import_settings' ), 'manage_options' );
	}

	// ═══════════════════════════════════════════════════════════
	// CALLBACKS — General
	// ═══════════════════════════════════════════════════════════

	public static function get_version( array $input ): array {
		return array(
			'breakdance_version' => defined( 'BREAKDANCE_VERSION' ) ? BREAKDANCE_VERSION : ( defined( '__BREAKDANCE_VERSION' ) ? __BREAKDANCE_VERSION : null ),
			'breakdance_mode'    => defined( 'BREAKDANCE_MODE' ) ? BREAKDANCE_MODE : null,
			'oxygen_version'     => defined( 'OXYGEN_VERSION' ) ? OXYGEN_VERSION : null,
			'brand'              => MPC_ClearVibe_WP_Bd_Tree_Repository::is_oxygen() ? 'oxygen' : 'breakdance',
			'is_active'          => self::is_active(),
		);
	}

	public static function get_info( array $input ): array {
		$cpt = self::template_cpt();
		$form_cpt = self::form_cpt();
		$info = array(
			'brand'           => MPC_ClearVibe_WP_Bd_Tree_Repository::is_oxygen() ? 'oxygen' : 'breakdance',
			'template_cpt'    => $cpt,
			'form_cpt'        => $form_cpt,
			'template_count'  => 0,
			'form_count'      => 0,
			'template_types'  => self::list_template_types( array() )['types'] ?? array(),
		);
		$counts = wp_count_posts( $cpt );
		$info['template_count'] = isset( $counts->publish ) ? (int) $counts->publish : 0;
		if ( post_type_exists( $form_cpt ) ) {
			$form_counts = wp_count_posts( $form_cpt );
			$info['form_count'] = isset( $form_counts->publish ) ? (int) $form_counts->publish : 0;
		}
		return $info;
	}

	public static function get_settings( array $input ): array {
		$settings = self::get_global_option( 'global_settings' );
		return array( 'settings' => $settings );
	}

	public static function update_settings( array $input ): array {
		if ( ! is_array( $input['settings'] ) ) { return array( 'error' => 'settings must be an object' ); }
		$current = self::get_global_option( 'global_settings' );
		if ( ! is_array( $current ) ) { $current = array(); }
		$merged = array_merge( $current, $input['settings'] );
		self::set_global_option( 'global_settings', $merged );
		return array( 'settings' => $merged, 'updated' => true );
	}

	// ═══════════════════════════════════════════════════════════
	// CALLBACKS — Templates
	// ═══════════════════════════════════════════════════════════

	public static function list_templates( array $input ): array {
		$per_page = min( (int) ( $input['per_page'] ?? 50 ), 200 );
		$page = max( (int) ( $input['page'] ?? 1 ), 1 );
		$posts = get_posts( array(
			'post_type'      => self::template_cpt(),
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );
		$templates = array();
		foreach ( $posts as $post ) {
			$templates[] = array(
				'id'        => $post->ID,
				'title'     => $post->post_title,
				'status'    => $post->post_status,
				'date'      => $post->post_date,
				'modified'  => $post->post_modified,
			);
		}
		return array( 'templates' => $templates, 'total' => count( $templates ), 'page' => $page );
	}

	public static function get_template( array $input ): array {
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( $post->post_type !== self::template_cpt() ) {
			return array( 'error' => 'Template not found.' );
		}
		$settings = get_post_meta( $post->ID, '_breakdance_template_settings', true );
		$settings = is_string( $settings ) ? json_decode( $settings, true ) : $settings;
		return array(
			'id'       => $post->ID,
			'title'    => $post->post_title,
			'status'   => $post->post_status,
			'content'  => $post->post_content,
			'settings' => $settings,
			'date'     => $post->post_date,
			'modified' => $post->post_modified,
		);
	}

	public static function create_template( array $input ): array {
		$post_id = wp_insert_post( array(
			'post_type'  => self::template_cpt(),
			'post_title' => $input['title'],
			'post_status' => 'publish',
		) );
		if ( is_wp_error( $post_id ) ) {
			return array( 'error' => $post_id->get_error_message() );
		}
		// Set template type if provided.
		if ( ! empty( $input['type'] ) ) {
			$settings = array( 'type' => $input['type'] );
			update_post_meta( $post_id, '_breakdance_template_settings', wp_json_encode( $settings ) );
		}
		return array( 'id' => $post_id, 'title' => $input['title'], 'created' => true );
	}

	public static function update_template( array $input ): array {
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( $post->post_type !== self::template_cpt() ) {
			return array( 'error' => 'Template not found.' );
		}
		$args = array( 'ID' => $post->ID );
		if ( isset( $input['title'] ) ) { $args['post_title'] = $input['title']; }
		if ( isset( $input['status'] ) ) { $args['post_status'] = $input['status']; }
		$result = wp_update_post( $args );
		if ( is_wp_error( $result ) ) {
			return array( 'error' => $result->get_error_message() );
		}
		return array( 'id' => $post->ID, 'updated' => true );
	}

	public static function delete_template( array $input ): array {
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( $post->post_type !== self::template_cpt() ) {
			return array( 'error' => 'Template not found.' );
		}
		wp_delete_post( $post->ID, $input['force'] ?? true );
		return array( 'id' => $post->ID, 'deleted' => true );
	}

	public static function get_template_settings( array $input ): array {
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( $post->post_type !== self::template_cpt() ) {
			return array( 'error' => 'Template not found.' );
		}
		$settings = get_post_meta( $post->ID, '_breakdance_template_settings', true );
		$settings = is_string( $settings ) ? json_decode( $settings, true ) : $settings;
		return array( 'id' => $post->ID, 'settings' => $settings );
	}

	public static function update_template_settings( array $input ): array {
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( $post->post_type !== self::template_cpt() ) {
			return array( 'error' => 'Template not found.' );
		}
		if ( ! is_array( $input['settings'] ) ) {
			return array( 'error' => 'settings must be an object' );
		}
		$json = wp_json_encode( $input['settings'] );
		update_post_meta( $post->ID, '_breakdance_template_settings', $json );
		return array( 'id' => $post->ID, 'settings' => $input['settings'], 'updated' => true );
	}

	public static function list_template_types( array $input ): array {
		$types = array(
			'single', 'archive', 'all-singles', '404', 'search',
			'front_page', 'header', 'footer', 'popup',
		);
		// Allow custom post type slugs as template types.
		$cpts = get_post_types( array( 'public' => true, '_builtin' => false ), 'names' );
		foreach ( $cpts as $cpt ) {
			if ( ! in_array( $cpt, $types, true ) ) {
				$types[] = $cpt;
			}
		}
		return array( 'types' => $types );
	}

	// ═══════════════════════════════════════════════════════════
	// CALLBACKS — Builder Content
	// ═══════════════════════════════════════════════════════════

	public static function get_builder_tree( array $input ): array {
		$post_id = (int) $input['post_id'];
		$check = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$bd = MPC_ClearVibe_WP_Bd_Tree_Repository::get_tree_data( $post_id );
		if ( $bd['tree'] === null ) {
			return array( 'error' => 'No Breakdance builder data found for this post.' );
		}
		return array( 'post_id' => $post_id, 'tree' => $bd['tree'] );
	}

	public static function list_nodes( array $input ): array {
		$post_id = (int) $input['post_id'];
		$check = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$bd = MPC_ClearVibe_WP_Bd_Tree_Repository::get_tree_data( $post_id );
		if ( $bd['tree'] === null ) {
			return array( 'error' => 'No builder data found.' );
		}
		$nodes = MPC_ClearVibe_WP_Bd_Tree_Repository::list_nodes( $bd['tree'] );
		return array(
			'post_id' => $post_id,
			'nodes'   => $nodes,
			'count'   => count( $nodes ),
		);
	}

	public static function update_builder_tree( array $input ): array {
		$post_id = (int) $input['post_id'];
		$check = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$tree = json_decode( $input['tree'], true );
		if ( ! is_array( $tree ) ) {
			return array( 'error' => 'Invalid tree JSON.' );
		}
		$dry_run = ! empty( $input['dry_run'] );
		if ( $dry_run ) {
			return array(
				'post_id' => $post_id,
				'dry_run' => true,
				'valid'   => true,
				'node_count' => MPC_ClearVibe_WP_Bd_Tree_Repository::count_nodes( $tree ),
			);
		}
		$saved = MPC_ClearVibe_WP_Bd_Tree_Repository::save_tree( $post_id, $tree );
		return array( 'post_id' => $post_id, 'saved' => $saved );
	}

	public static function get_node( array $input ): array {
		$post_id = (int) $input['post_id'];
		$node_id = (int) $input['node_id'];
		$check = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$bd = MPC_ClearVibe_WP_Bd_Tree_Repository::get_tree_data( $post_id );
		if ( $bd['tree'] === null ) {
			return array( 'error' => 'No builder data found.' );
		}
		$node = MPC_ClearVibe_WP_Bd_Tree_Repository::find_node( $bd['tree'], $node_id );
		if ( $node === null ) {
			return array( 'error' => 'Node not found.' );
		}
		return array( 'post_id' => $post_id, 'node_id' => $node_id, 'node' => $node );
	}

	public static function update_node( array $input ): array {
		$post_id = (int) $input['post_id'];
		$node_id = (int) $input['node_id'];
		$check = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$bd = MPC_ClearVibe_WP_Bd_Tree_Repository::get_tree_data( $post_id );
		if ( $bd['tree'] === null ) {
			return array( 'error' => 'No builder data found.' );
		}
		if ( ! is_array( $input['node'] ) ) {
			return array( 'error' => 'node must be an object.' );
		}
		$current = MPC_ClearVibe_WP_Bd_Tree_Repository::find_node( $bd['tree'], $node_id );
		if ( $current === null ) {
			return array( 'error' => 'Node not found.' );
		}
		$result = MPC_ClearVibe_WP_Bd_Tree_Repository::replace_node( $bd['tree'], $node_id, $input['node'] );
		if ( $result === null ) {
			return array( 'error' => 'Node not found.' );
		}
		$dry_run = ! empty( $input['dry_run'] );
		if ( $dry_run ) {
			return array(
				'post_id' => $post_id,
				'node_id' => $node_id,
				'dry_run' => true,
				'node'    => $input['node'],
				'current' => array(
					'type'           => (string) ( $current['data']['type'] ?? '' ),
					'classes'        => array_values( (array) ( $current['data']['properties']['meta']['classes'] ?? array() ) ),
					'children_count' => isset( $current['children'] ) && is_array( $current['children'] ) ? count( $current['children'] ) : 0,
					'property_keys'  => array_keys( (array) ( $current['data']['properties'] ?? array() ) ),
				),
			);
		}
		$saved = MPC_ClearVibe_WP_Bd_Tree_Repository::save_tree( $post_id, $result );
		return array( 'post_id' => $post_id, 'node_id' => $node_id, 'saved' => $saved );
	}

	public static function add_node( array $input ): array {
		$post_id = (int) $input['post_id'];
		$parent_id = (int) $input['parent_id'];
		$check = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$bd = MPC_ClearVibe_WP_Bd_Tree_Repository::get_tree_data( $post_id );
		if ( $bd['tree'] === null ) {
			return array( 'error' => 'No builder data found.' );
		}
		if ( ! is_array( $input['node'] ) ) {
			return array( 'error' => 'node must be an object.' );
		}
		$result = MPC_ClearVibe_WP_Bd_Tree_Repository::add_node( $bd['tree'], $parent_id, $input['node'] );
		if ( $result === null ) {
			return array( 'error' => 'Parent node not found.' );
		}
		$saved = MPC_ClearVibe_WP_Bd_Tree_Repository::save_tree( $post_id, $result );
		// Find the newly added node ID.
		$new_id = $result['_nextNodeId'] ?? $result['root']['_nextNodeId'] ?? null;
		if ( $new_id !== null ) { $new_id = (int) $new_id - 1; }
		return array( 'post_id' => $post_id, 'parent_id' => $parent_id, 'new_node_id' => $new_id, 'saved' => $saved );
	}

	public static function delete_node( array $input ): array {
		$post_id = (int) $input['post_id'];
		$node_id = (int) $input['node_id'];
		$check = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$bd = MPC_ClearVibe_WP_Bd_Tree_Repository::get_tree_data( $post_id );
		if ( $bd['tree'] === null ) {
			return array( 'error' => 'No builder data found.' );
		}
		$result = MPC_ClearVibe_WP_Bd_Tree_Repository::delete_node( $bd['tree'], $node_id );
		if ( $result === null ) {
			return array( 'error' => 'Node not found.' );
		}
		$saved = MPC_ClearVibe_WP_Bd_Tree_Repository::save_tree( $post_id, $result );
		return array( 'post_id' => $post_id, 'node_id' => $node_id, 'deleted' => true, 'saved' => $saved );
	}

	public static function convert_element( array $input ): array {
		$post_id = (int) $input['post_id'];
		$node_id = (int) $input['node_id'];
		$target  = (string) $input['target_type'];
		$check = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$bd = MPC_ClearVibe_WP_Bd_Tree_Repository::get_tree_data( $post_id );
		if ( $bd['tree'] === null ) {
			return array( 'error' => 'No builder data found.' );
		}
		$node = MPC_ClearVibe_WP_Bd_Tree_Repository::find_node( $bd['tree'], $node_id );
		if ( $node === null ) {
			return array( 'error' => 'Node not found.' );
		}

		$source = (string) ( $node['data']['type'] ?? '' );
		$pair   = self::conversion_pairs()[ $source ][ $target ] ?? null;
		if ( null === $pair ) {
			return array(
				'error'    => sprintf( 'Conversion %s → %s is not whitelisted.', $source, $target ),
				'allowed'  => array_keys( self::conversion_pairs()[ $source ] ?? array() ),
			);
		}

		$dry_run = ! empty( $input['dry_run'] );
		$report  = array(
			'post_id'        => $post_id,
			'node_id'        => $node_id,
			'from_type'      => $source,
			'to_type'        => $target,
			'dry_run'        => $dry_run,
			'classes'        => array_values( (array) ( $node['data']['properties']['meta']['classes'] ?? array() ) ),
			'children_count' => isset( $node['children'] ) && is_array( $node['children'] ) ? count( $node['children'] ) : 0,
			'property_keys'  => array_keys( (array) ( $node['data']['properties'] ?? array() ) ),
			'mapped'         => array(),
			'warnings'       => (array) ( $pair['notes'] ?? array() ),
		);
		if ( $dry_run ) {
			return $report;
		}

		$node['data']['type'] = $target;
		if ( is_callable( $pair['map'] ?? null ) ) {
			$report['mapped'] = (array) call_user_func( $pair['map'], $node );
		}
		$new_tree = MPC_ClearVibe_WP_Bd_Tree_Repository::replace_node( $bd['tree'], $node_id, $node );
		if ( null === $new_tree ) {
			return array( 'error' => 'Node not found.' );
		}
		$report['saved'] = MPC_ClearVibe_WP_Bd_Tree_Repository::save_tree( $post_id, $new_tree );
		return $report;
	}

	public static function render_post( array $input ): array {
		$post_id = (int) $input['post_id'];
		$check = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		if ( function_exists( '\Breakdance\Render\render' ) ) {
			$html = \Breakdance\Render\render( $post_id );
			return array( 'post_id' => $post_id, 'html' => $html );
		}
		return array( 'error' => 'Breakdance render function not available.' );
	}

	public static function clear_post_cache( array $input ): array {
		$post_id = (int) $input['post_id'];
		$check = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$css_key = MPC_ClearVibe_WP_Bd_Tree_Repository::css_cache_meta_key();
		delete_post_meta( $post_id, $css_key );
		do_action( 'breakdance_clear_cache', $post_id );
		return array( 'post_id' => $post_id, 'cleared' => true );
	}

	public static function list_backups( array $input ): array {
		$post_id = (int) $input['post_id'];
		$check = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		return array(
			'post_id' => $post_id,
			'backups' => MPC_ClearVibe_WP_Bd_Tree_Repository::backups( $post_id ),
		);
	}

	public static function restore_backup( array $input ): array {
		$post_id = (int) $input['post_id'];
		$ts      = (int) $input['timestamp'];
		$check = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		// Back up the current tree before overwriting it with the restore.
		MPC_ClearVibe_WP_Bd_Tree_Repository::backup( $post_id );
		if ( ! MPC_ClearVibe_WP_Bd_Tree_Repository::restore( $post_id, $ts ) ) {
			return array( 'error' => 'Backup not found or invalid.' );
		}
		return array( 'post_id' => $post_id, 'restored' => $ts );
	}

	// ═══════════════════════════════════════════════════════════
	// CALLBACKS — Global Design
	// ═══════════════════════════════════════════════════════════

	public static function get_global_settings( array $input ): array {
		$settings = self::get_global_option( 'global_settings' );
		return array( 'settings' => $settings );
	}

	public static function update_global_settings( array $input ): array {
		if ( ! is_array( $input['settings'] ) ) { return array( 'error' => 'settings must be an object' ); }
		$current = self::get_global_option( 'global_settings' );
		if ( ! is_array( $current ) ) { $current = array(); }
		$merged = array_merge( $current, $input['settings'] );
		self::set_global_option( 'global_settings', $merged );
		return array( 'settings' => $merged, 'updated' => true );
	}

	public static function list_global_classes( array $input ): array {
		$selectors = self::get_global_option( 'selectors' );
		if ( ! is_array( $selectors ) ) { $selectors = array(); }
		return array( 'classes' => $selectors, 'count' => count( $selectors ) );
	}

	public static function get_global_class( array $input ): array {
		$selectors = self::get_global_option( 'selectors' );
		if ( ! is_array( $selectors ) ) { return array( 'error' => 'Class not found.' ); }
		foreach ( $selectors as $selector ) {
			if ( isset( $selector['name'] ) && $selector['name'] === $input['name'] ) {
				return array( 'class' => $selector );
			}
		}
		return array( 'error' => 'Class not found.' );
	}

	public static function create_global_class( array $input ): array {
		$selectors = self::get_global_option( 'selectors' );
		if ( ! is_array( $selectors ) ) { $selectors = array(); }
		// Check for duplicate.
		foreach ( $selectors as $selector ) {
			if ( isset( $selector['name'] ) && $selector['name'] === $input['name'] ) {
				return array( 'error' => 'A class with this name already exists.' );
			}
		}
		$new_class = array(
			'name'       => $input['name'],
			'type'       => 'class',
			'properties' => $input['properties'] ?? array(),
		);
		$selectors[] = $new_class;
		self::set_global_option( 'selectors', $selectors );
		return array( 'class' => $new_class, 'created' => true );
	}

	public static function update_global_class( array $input ): array {
		$selectors = self::get_global_option( 'selectors' );
		if ( ! is_array( $selectors ) ) { return array( 'error' => 'Class not found.' ); }
		$found = false;
		foreach ( $selectors as $i => $selector ) {
			if ( isset( $selector['name'] ) && $selector['name'] === $input['name'] ) {
				$selectors[ $i ]['properties'] = $input['properties'];
				$found = true;
				break;
			}
		}
		if ( ! $found ) { return array( 'error' => 'Class not found.' ); }
		self::set_global_option( 'selectors', $selectors );
		return array( 'name' => $input['name'], 'updated' => true );
	}

	public static function delete_global_class( array $input ): array {
		$selectors = self::get_global_option( 'selectors' );
		if ( ! is_array( $selectors ) ) { return array( 'error' => 'Class not found.' ); }
		$found = false;
		foreach ( $selectors as $i => $selector ) {
			if ( isset( $selector['name'] ) && $selector['name'] === $input['name'] ) {
				array_splice( $selectors, $i, 1 );
				$found = true;
				break;
			}
		}
		if ( ! $found ) { return array( 'error' => 'Class not found.' ); }
		self::set_global_option( 'selectors', $selectors );
		return array( 'name' => $input['name'], 'deleted' => true );
	}

	public static function list_presets( array $input ): array {
		$presets = self::get_global_option( 'presets' );
		if ( ! is_array( $presets ) ) { $presets = array(); }
		return array( 'presets' => $presets, 'count' => count( $presets ) );
	}

	public static function get_preset( array $input ): array {
		$presets = self::get_global_option( 'presets' );
		if ( ! is_array( $presets ) ) { return array( 'error' => 'Preset not found.' ); }
		foreach ( $presets as $preset ) {
			if ( isset( $preset['id'] ) && (string) $preset['id'] === (string) $input['id'] ) {
				return array( 'preset' => $preset );
			}
		}
		return array( 'error' => 'Preset not found.' );
	}

	public static function update_preset( array $input ): array {
		$presets = self::get_global_option( 'presets' );
		if ( ! is_array( $presets ) ) { $presets = array(); }
		$found = false;
		foreach ( $presets as $i => $preset ) {
			if ( isset( $preset['id'] ) && (string) $preset['id'] === (string) $input['id'] ) {
				$presets[ $i ] = array_merge( $preset, $input['preset'] );
				$presets[ $i ]['id'] = $input['id'];
				$found = true;
				break;
			}
		}
		if ( ! $found ) {
			// Create if not found (upsert).
			$new_preset = $input['preset'];
			$new_preset['id'] = $input['id'];
			$presets[] = $new_preset;
		}
		self::set_global_option( 'presets', $presets );
		return array( 'id' => $input['id'], 'updated' => true );
	}

	public static function list_variables( array $input ): array {
		$variables = self::get_global_option( 'variables' );
		if ( ! is_array( $variables ) ) { $variables = array(); }
		return array( 'variables' => $variables, 'count' => count( $variables ) );
	}

	public static function get_variable( array $input ): array {
		$variables = self::get_global_option( 'variables' );
		if ( ! is_array( $variables ) ) { return array( 'error' => 'Variable not found.' ); }
		foreach ( $variables as $variable ) {
			if ( isset( $variable['id'] ) && (string) $variable['id'] === (string) $input['id'] ) {
				return array( 'variable' => $variable );
			}
		}
		return array( 'error' => 'Variable not found.' );
	}

	public static function update_variable( array $input ): array {
		$variables = self::get_global_option( 'variables' );
		if ( ! is_array( $variables ) ) { $variables = array(); }
		$found = false;
		foreach ( $variables as $i => $variable ) {
			if ( isset( $variable['id'] ) && (string) $variable['id'] === (string) $input['id'] ) {
				$variables[ $i ] = array_merge( $variable, $input['variable'] );
				$variables[ $i ]['id'] = $input['id'];
				$found = true;
				break;
			}
		}
		if ( ! $found ) {
			$new_var = $input['variable'];
			$new_var['id'] = $input['id'];
			$variables[] = $new_var;
		}
		self::set_global_option( 'variables', $variables );
		return array( 'id' => $input['id'], 'updated' => true );
	}

	public static function get_global_css( array $input ): array {
		$css = self::get_global_option( 'custom_css' );
		return array( 'css' => $css );
	}

	public static function update_global_css( array $input ): array {
		self::set_global_option( 'custom_css', $input['css'] );
		return array( 'updated' => true );
	}

	// ═══════════════════════════════════════════════════════════
	// CALLBACKS — Forms
	// ═══════════════════════════════════════════════════════════

	public static function list_form_submissions( array $input ): array {
		$cpt = self::form_cpt();
		if ( ! post_type_exists( $cpt ) ) {
			return array( 'error' => 'Breakdance form submissions CPT not registered.' );
		}
		$per_page = min( (int) ( $input['per_page'] ?? 50 ), 200 );
		$page = max( (int) ( $input['page'] ?? 1 ), 1 );
		$posts = get_posts( array(
			'post_type'      => $cpt,
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );
		$submissions = array();
		foreach ( $posts as $post ) {
			$submissions[] = array(
				'id'       => $post->ID,
				'title'    => $post->post_title,
				'status'   => $post->post_status,
				'date'     => $post->post_date,
			);
		}
		return array( 'submissions' => $submissions, 'count' => count( $submissions ), 'page' => $page );
	}

	public static function get_form_submission( array $input ): array {
		$cpt = self::form_cpt();
		$post = get_post( (int) $input['id'] );
		if ( ! $post || $post->post_type !== $cpt ) {
			return array( 'error' => 'Form submission not found.' );
		}
		// Gather all meta keys for the submission.
		$meta = get_post_meta( $post->ID );
		$data = array();
		foreach ( $meta as $key => $values ) {
			$data[ $key ] = maybe_unserialize( $values[0] ?? '' );
		}
		return array(
			'id'      => $post->ID,
			'title'   => $post->post_title,
			'date'    => $post->post_date,
			'status'  => $post->post_status,
			'data'    => $data,
		);
	}

	public static function delete_form_submission( array $input ): array {
		$cpt = self::form_cpt();
		$post = get_post( (int) $input['id'] );
		if ( ! $post || $post->post_type !== $cpt ) {
			return array( 'error' => 'Form submission not found.' );
		}
		wp_delete_post( $post->ID, $input['force'] ?? true );
		return array( 'id' => $post->ID, 'deleted' => true );
	}

	public static function export_form_submissions( array $input ): array {
		$cpt = self::form_cpt();
		if ( ! post_type_exists( $cpt ) ) {
			return array( 'error' => 'Breakdance form submissions CPT not registered.' );
		}
		$format = $input['format'] ?? 'json';
		$posts = get_posts( array(
			'post_type'      => $cpt,
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );
		$rows = array();
		foreach ( $posts as $post ) {
			$meta = get_post_meta( $post->ID );
			$row = array( 'id' => $post->ID, 'title' => $post->post_title, 'date' => $post->post_date );
			foreach ( $meta as $key => $values ) {
				$row[ $key ] = maybe_unserialize( $values[0] ?? '' );
			}
			$rows[] = $row;
		}
		if ( $format === 'csv' ) {
			$csv = '';
			if ( ! empty( $rows ) ) {
				$headers = array_keys( $rows[0] );
				$csv .= implode( ',', array_map( array( __CLASS__, 'csv_escape' ), $headers ) ) . "\n";
				foreach ( $rows as $row ) {
					$csv .= implode( ',', array_map( array( __CLASS__, 'csv_escape' ), array_values( $row ) ) ) . "\n";
				}
			}
			return array( 'format' => 'csv', 'count' => count( $rows ), 'data' => $csv );
		}
		return array( 'format' => 'json', 'count' => count( $rows ), 'data' => wp_json_encode( $rows ) );
	}

	/**
	 * Escape a value for CSV output.
	 */
	private static function csv_escape( $value ): string {
		if ( is_array( $value ) || is_object( $value ) ) {
			$value = wp_json_encode( $value );
		}
		$value = (string) $value;
		if ( str_contains( $value, ',' ) || str_contains( $value, '"' ) || str_contains( $value, "\n" ) ) {
			return '"' . str_replace( '"', '""', $value ) . '"';
		}
		return $value;
	}

	// ═══════════════════════════════════════════════════════════
	// CALLBACKS — Maintenance
	// ═══════════════════════════════════════════════════════════

	public static function regenerate_css( array $input ): array {
		// Query all posts with Breakdance builder data.
		$meta_key = MPC_ClearVibe_WP_Bd_Tree_Repository::data_meta_key();
		global $wpdb;
		$post_ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s",
			$meta_key
		) );
		$regenerated = 0;
		foreach ( $post_ids as $post_id ) {
			$post_id = (int) $post_id;
			$css_key = MPC_ClearVibe_WP_Bd_Tree_Repository::css_cache_meta_key();
			delete_post_meta( $post_id, $css_key );
			if ( function_exists( '\Breakdance\Render\generateCacheForPost' ) ) {
				\Breakdance\Render\generateCacheForPost( $post_id );
			}
			$regenerated++;
		}
		return array( 'regenerated' => $regenerated );
	}

	public static function clear_cache_all( array $input ): array {
		$meta_key = MPC_ClearVibe_WP_Bd_Tree_Repository::css_cache_meta_key();
		global $wpdb;
		$deleted = $wpdb->query( $wpdb->prepare(
			"DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s",
			$meta_key
		) );
		do_action( 'breakdance_clear_cache' );
		return array( 'deleted' => (int) $deleted );
	}

	public static function get_cache_info( array $input ): array {
		$meta_key = MPC_ClearVibe_WP_Bd_Tree_Repository::css_cache_meta_key();
		global $wpdb;
		$count = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s",
			$meta_key
		) );
		return array( 'cache_key' => $meta_key, 'cached_posts' => $count );
	}

	public static function export_settings( array $input ): array {
		return array(
			'global_settings' => self::get_global_option( 'global_settings' ),
			'selectors'        => self::get_global_option( 'selectors' ),
			'presets'          => self::get_global_option( 'presets' ),
			'variables'        => self::get_global_option( 'variables' ),
			'custom_css'       => self::get_global_option( 'custom_css' ),
		);
	}

	public static function import_settings( array $input ): array {
		$data = json_decode( $input['json'], true );
		if ( ! is_array( $data ) ) {
			return array( 'error' => 'Invalid JSON.' );
		}
		$imported = array();
		$keys = array( 'global_settings', 'selectors', 'presets', 'variables', 'custom_css' );
		foreach ( $keys as $key ) {
			if ( isset( $data[ $key ] ) ) {
				self::set_global_option( $key, $data[ $key ] );
				$imported[] = $key;
			}
		}
		return array( 'imported' => $imported, 'count' => count( $imported ) );
	}
}
