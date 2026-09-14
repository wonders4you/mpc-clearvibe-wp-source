<?php
/**
 * Elementor provider for MPC-ClearVibe-WP.
 *
 * @package MPC_ClearVibe_WP_For_Elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor abilities provider.
 */
class MPC_ClearVibe_WP_For_Elementor {

	const CATEGORY         = 'elementor';
	const CATEGORY_KIT     = 'elementor-kit';
	const CATEGORY_POPUPS  = 'elementor-popups';
	const CATEGORY_WIDGETS = 'elementor-widgets';
	const CATEGORY_CSS     = 'elementor-css';
	const CATEGORY_MAINT   = 'elementor-maintenance';

	/**
	 * Initialize hooks.
	 */
	public static function init(): void {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_categories' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
		add_filter( 'mpc_clearvibe_wp_provider_groups', array( __CLASS__, 'register_provider' ) );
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
				'label'       => __( 'Elementor', 'mpc-clearvibe-wp-for-elementor' ),
				'description' => __( 'Elementor general: version, settings, templates CRUD.', 'mpc-clearvibe-wp-for-elementor' ),
			),
			self::CATEGORY_KIT => array(
				'label'       => __( 'Elementor Kit', 'mpc-clearvibe-wp-for-elementor' ),
				'description' => __( 'Elementor Kit: global colors, typography, settings.', 'mpc-clearvibe-wp-for-elementor' ),
			),
			self::CATEGORY_POPUPS => array(
				'label'       => __( 'Elementor Popups', 'mpc-clearvibe-wp-for-elementor' ),
				'description' => __( 'Elementor popups: list, create, update, triggers, display rules.', 'mpc-clearvibe-wp-for-elementor' ),
			),
			self::CATEGORY_WIDGETS => array(
				'label'       => __( 'Elementor Widgets', 'mpc-clearvibe-wp-for-elementor' ),
				'description' => __( 'Elementor widget types, controls, defaults.', 'mpc-clearvibe-wp-for-elementor' ),
			),
			self::CATEGORY_CSS => array(
				'label'       => __( 'Elementor CSS', 'mpc-clearvibe-wp-for-elementor' ),
				'description' => __( 'Elementor CSS cache: regenerate, clear, inspect.', 'mpc-clearvibe-wp-for-elementor' ),
			),
			self::CATEGORY_MAINT => array(
				'label'       => __( 'Elementor Maintenance', 'mpc-clearvibe-wp-for-elementor' ),
				'description' => __( 'Elementor maintenance mode, system info, replace URLs, roles.', 'mpc-clearvibe-wp-for-elementor' ),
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

	private static function prefix(): string { return 'mpc-clearvibe-wp/elem-'; }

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
			'label'               => __( $label, 'mpc-clearvibe-wp-for-elementor' ),
			'description'         => __( $description, 'mpc-clearvibe-wp-for-elementor' ),
			'category'            => $category,
			'permission_callback' => self::cap( $cap ),
			'input_schema'        => $schema,
			'output_schema'       => array( 'type' => 'object' ),
			'execute_callback'    => $callback,
		) );
	}

	/**
	 * Verify the post exists and the current user can edit it.
	 * Returns WP_Post on success, error array on failure.
	 *
	 * @param int $post_id Post ID.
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
	 * Get Elementor plugin instance.
	 */
	protected static function plugin(): ?\Elementor\Plugin {
		return class_exists( '\Elementor\Plugin' ) ? \Elementor\Plugin::instance() : null;
	}

	/**
	 * Register all abilities.
	 */
	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) { return; }
		$p = self::prefix();

		// ─── General (15) ──────────────────────────────────────
		self::reg( $p . 'get-version', 'Get Elementor version', 'Returns Elementor and Elementor Pro version.', self::CATEGORY, array(), array( __CLASS__, 'get_version' ) );
		self::reg( $p . 'get-settings', 'Get Elementor settings', 'Returns Elementor general settings.', self::CATEGORY, array(), array( __CLASS__, 'get_settings' ), 'manage_options' );
		self::reg( $p . 'update-settings', 'Update Elementor settings', 'Updates Elementor general settings.', self::CATEGORY, array( 'settings' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_settings' ), 'manage_options' );
		self::reg( $p . 'list-templates', 'List Elementor templates', 'Lists Elementor library templates.', self::CATEGORY, array( 'type' => array( 'type' => 'string' ), 'per_page' => array( 'type' => 'integer' ), 'page' => array( 'type' => 'integer' ) ), array( __CLASS__, 'list_templates' ) );
		self::reg( $p . 'get-template', 'Get Elementor template', 'Gets a single template by ID.', self::CATEGORY, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_template' ) );
		self::reg( $p . 'create-template', 'Create Elementor template', 'Creates a new Elementor template.', self::CATEGORY, array( 'title' => array( 'type' => 'string', 'required' => true ), 'type' => array( 'type' => 'string', 'description' => 'page, section, container, header, footer, popup, kit' ), 'content' => array( 'type' => 'string', 'format' => 'raw' ) ), array( __CLASS__, 'create_template' ), 'edit_posts' );
		self::reg( $p . 'update-template', 'Update Elementor template', 'Updates an Elementor template.', self::CATEGORY, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'title' => array( 'type' => 'string' ), 'content' => array( 'type' => 'string', 'format' => 'raw' ) ), array( __CLASS__, 'update_template' ), 'edit_posts' );
		self::reg( $p . 'delete-template', 'Delete Elementor template', 'Deletes an Elementor template. Templates are site-wide assets — requires manage_options.', self::CATEGORY, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'force' => array( 'type' => 'boolean' ) ), array( __CLASS__, 'delete_template' ), 'manage_options' );
		self::reg( $p . 'get-template-data', 'Get Elementor template data', 'Gets the Elementor data JSON for a post/template.', self::CATEGORY, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_template_data' ) );
		self::reg( $p . 'update-template-data', 'Update Elementor template data', 'Updates the Elementor data JSON for a post/template. Set dry_run=true to validate without writing. A backup of _elementor_data is created before every write.', self::CATEGORY, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'data' => array( 'type' => 'string', 'required' => true, 'format' => 'raw', 'description' => 'JSON string of Elementor data' ), 'dry_run' => array( 'type' => 'boolean', 'description' => 'If true, validate the JSON and return a preview without writing.' ) ), array( __CLASS__, 'update_template_data' ), 'edit_posts' );
		self::reg( $p . 'export-template', 'Export Elementor template', 'Exports a template as JSON.', self::CATEGORY, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'export_template' ) );
		self::reg( $p . 'import-template', 'Import Elementor template', 'Imports a template from JSON.', self::CATEGORY, array( 'json' => array( 'type' => 'string', 'required' => true, 'format' => 'raw' ) ), array( __CLASS__, 'import_template' ), 'edit_posts' );
		self::reg( $p . 'duplicate-template', 'Duplicate Elementor template', 'Duplicates an Elementor template.', self::CATEGORY, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'duplicate_template' ), 'edit_posts' );
		self::reg( $p . 'get-template-type', 'Get Elementor template type', 'Gets the document type for a template.', self::CATEGORY, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_template_type' ) );
		self::reg( $p . 'list-template-types', 'List Elementor template types', 'Lists all available document types.', self::CATEGORY, array(), array( __CLASS__, 'list_template_types' ) );
		self::reg( $p . 'list-backups', 'List Elementor data backups', 'Lists recent _elementor_data backups for a post (rotating 10). Each update-template-data write creates a backup first.', self::CATEGORY, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'list_backups' ), 'edit_posts' );
		self::reg( $p . 'restore-backup', 'Restore Elementor data backup', 'Restores a previous _elementor_data backup by timestamp, overwriting the current data. The current data is backed up before the restore.', self::CATEGORY, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'timestamp' => array( 'type' => 'integer', 'required' => true, 'description' => 'Backup timestamp from list-backups' ) ), array( __CLASS__, 'restore_backup' ), 'edit_posts' );

		// ─── Kit (8) ───────────────────────────────────────────
		self::reg( $p . 'get-current-kit', 'Get current Elementor kit', 'Returns the active kit ID.', self::CATEGORY_KIT, array(), array( __CLASS__, 'get_current_kit' ) );
		self::reg( $p . 'get-kit-settings', 'Get Elementor kit settings', 'Returns kit settings (custom colors, fonts, etc.).', self::CATEGORY_KIT, array( 'kit_id' => array( 'type' => 'integer' ) ), array( __CLASS__, 'get_kit_settings' ), 'manage_options' );
		self::reg( $p . 'update-kit-settings', 'Update Elementor kit settings', 'Updates kit settings.', self::CATEGORY_KIT, array( 'kit_id' => array( 'type' => 'integer' ), 'settings' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_kit_settings' ), 'manage_options' );
		self::reg( $p . 'get-global-colors', 'Get Elementor global colors', 'Returns global color palette from the kit.', self::CATEGORY_KIT, array( 'kit_id' => array( 'type' => 'integer' ) ), array( __CLASS__, 'get_global_colors' ) );
		self::reg( $p . 'update-global-colors', 'Update Elementor global colors', 'Updates global color palette in the kit.', self::CATEGORY_KIT, array( 'kit_id' => array( 'type' => 'integer' ), 'colors' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_global_colors' ), 'manage_options' );
		self::reg( $p . 'get-global-typography', 'Get Elementor global typography', 'Returns global typography settings from the kit.', self::CATEGORY_KIT, array( 'kit_id' => array( 'type' => 'integer' ) ), array( __CLASS__, 'get_global_typography' ) );
		self::reg( $p . 'update-global-typography', 'Update Elementor global typography', 'Updates global typography in the kit.', self::CATEGORY_KIT, array( 'kit_id' => array( 'type' => 'integer' ), 'typography' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_global_typography' ), 'manage_options' );
		self::reg( $p . 'get-kit-meta', 'Get Elementor kit meta', 'Returns all kit meta keys.', self::CATEGORY_KIT, array( 'kit_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_kit_meta' ) );

		// ─── Popups (10) ───────────────────────────────────────
		self::reg( $p . 'list-popups', 'List Elementor popups', 'Lists all Elementor popups.', self::CATEGORY_POPUPS, array( 'per_page' => array( 'type' => 'integer' ), 'page' => array( 'type' => 'integer' ) ), array( __CLASS__, 'list_popups' ) );
		self::reg( $p . 'get-popup', 'Get Elementor popup', 'Gets a single popup by ID.', self::CATEGORY_POPUPS, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_popup' ) );
		self::reg( $p . 'create-popup', 'Create Elementor popup', 'Creates a new Elementor popup.', self::CATEGORY_POPUPS, array( 'title' => array( 'type' => 'string', 'required' => true ), 'content' => array( 'type' => 'string', 'format' => 'raw' ) ), array( __CLASS__, 'create_popup' ), 'edit_posts' );
		self::reg( $p . 'update-popup', 'Update Elementor popup', 'Updates an Elementor popup.', self::CATEGORY_POPUPS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'title' => array( 'type' => 'string' ), 'content' => array( 'type' => 'string', 'format' => 'raw' ) ), array( __CLASS__, 'update_popup' ), 'edit_posts' );
		self::reg( $p . 'delete-popup', 'Delete Elementor popup', 'Deletes an Elementor popup. Popups are site-wide assets — requires manage_options.', self::CATEGORY_POPUPS, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'delete_popup' ), 'manage_options' );
		self::reg( $p . 'get-popup-triggers', 'Get Elementor popup triggers', 'Gets triggers for a popup.', self::CATEGORY_POPUPS, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_popup_triggers' ) );
		self::reg( $p . 'update-popup-triggers', 'Update Elementor popup triggers', 'Updates triggers for a popup.', self::CATEGORY_POPUPS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'triggers' => array( 'type' => 'array', 'required' => true ) ), array( __CLASS__, 'update_popup_triggers' ), 'edit_posts' );
		self::reg( $p . 'get-popup-display-settings', 'Get Elementor popup display settings', 'Gets display conditions for a popup.', self::CATEGORY_POPUPS, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_popup_display_settings' ) );
		self::reg( $p . 'update-popup-display-settings', 'Update Elementor popup display settings', 'Updates display conditions for a popup.', self::CATEGORY_POPUPS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'settings' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_popup_display_settings' ), 'edit_posts' );
		self::reg( $p . 'get-popup-settings', 'Get Elementor popup settings', 'Gets all popup settings (triggers + display + timing).', self::CATEGORY_POPUPS, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_popup_settings' ) );

		// ─── Widgets (4) ───────────────────────────────────────
		self::reg( $p . 'list-widgets', 'List Elementor widgets', 'Lists all registered Elementor widget types.', self::CATEGORY_WIDGETS, array(), array( __CLASS__, 'list_widgets' ) );
		self::reg( $p . 'get-widget-controls', 'Get Elementor widget controls', 'Gets controls for a widget type.', self::CATEGORY_WIDGETS, array( 'widget_type' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_widget_controls' ) );
		self::reg( $p . 'get-widget-defaults', 'Get Elementor widget defaults', 'Gets default settings for a widget type.', self::CATEGORY_WIDGETS, array( 'widget_type' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_widget_defaults' ) );
		self::reg( $p . 'list-elements', 'List Elementor elements in a post', 'Lists all elements (widgets, sections, containers) in a post.', self::CATEGORY_WIDGETS, array( 'post_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'list_elements' ) );

		// ─── CSS (3) ───────────────────────────────────────────
		self::reg( $p . 'regenerate-css', 'Regenerate Elementor CSS', 'Regenerates the Elementor CSS cache.', self::CATEGORY_CSS, array(), array( __CLASS__, 'regenerate_css' ), 'manage_options' );
		self::reg( $p . 'clear-css-cache', 'Clear Elementor CSS cache', 'Clears all Elementor CSS cache files.', self::CATEGORY_CSS, array(), array( __CLASS__, 'clear_css_cache' ), 'manage_options' );
		self::reg( $p . 'get-css-cache-info', 'Get Elementor CSS cache info', 'Returns info about the CSS cache.', self::CATEGORY_CSS, array(), array( __CLASS__, 'get_css_cache_info' ) );

		// ─── Maintenance (10) ──────────────────────────────────
		self::reg( $p . 'get-system-info', 'Get Elementor system info', 'Returns Elementor system info.', self::CATEGORY_MAINT, array(), array( __CLASS__, 'get_system_info' ), 'manage_options' );
		self::reg( $p . 'replace-urls', 'Replace URLs in Elementor', 'Replaces old URLs with new URLs in all Elementor content.', self::CATEGORY_MAINT, array( 'from' => array( 'type' => 'string', 'required' => true ), 'to' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'replace_urls' ), 'manage_options' );
		self::reg( $p . 'get-maintenance-mode', 'Get Elementor maintenance mode', 'Returns maintenance mode settings.', self::CATEGORY_MAINT, array(), array( __CLASS__, 'get_maintenance_mode' ), 'manage_options' );
		self::reg( $p . 'update-maintenance-mode', 'Update Elementor maintenance mode', 'Updates maintenance mode settings.', self::CATEGORY_MAINT, array( 'enabled' => array( 'type' => 'boolean' ), 'template_id' => array( 'type' => 'integer' ) ), array( __CLASS__, 'update_maintenance_mode' ), 'manage_options' );
		self::reg( $p . 'get-roles', 'Get Elementor role restrictions', 'Returns Elementor role restrictions for editing.', self::CATEGORY_MAINT, array(), array( __CLASS__, 'get_roles' ), 'manage_options' );
		self::reg( $p . 'update-role', 'Update Elementor role restriction', 'Updates role restrictions for a specific role.', self::CATEGORY_MAINT, array( 'role' => array( 'type' => 'string', 'required' => true ), 'restrictions' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_role' ), 'manage_options' );
		self::reg( $p . 'get-integrations', 'Get Elementor integrations', 'Returns Elementor integration settings.', self::CATEGORY_MAINT, array(), array( __CLASS__, 'get_integrations' ), 'manage_options' );
		self::reg( $p . 'update-integration', 'Update Elementor integration', 'Updates a specific Elementor integration.', self::CATEGORY_MAINT, array( 'integration' => array( 'type' => 'string', 'required' => true ), 'settings' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_integration' ), 'manage_options' );
		self::reg( $p . 'get-libraries-info', 'Get Elementor libraries info', 'Returns info about Elementor template libraries.', self::CATEGORY_MAINT, array(), array( __CLASS__, 'get_libraries_info' ) );
		self::reg( $p . 'reset-disabled-elements', 'Reset Elementor disabled elements', 'Re-enables all disabled Elementor elements.', self::CATEGORY_MAINT, array(), array( __CLASS__, 'reset_disabled_elements' ), 'manage_options' );
	}

	// ═══════════════════════════════════════════════════════════
	// CALLBACKS — General
	// ═══════════════════════════════════════════════════════════

	public static function get_version( array $input ): array {
		return array(
			'elementor_version' => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : null,
			'elementor_pro'     => defined( 'ELEMENTOR_PRO_VERSION' ) ? ELEMENTOR_PRO_VERSION : null,
			'is_active'         => self::plugin() !== null,
		);
	}

	public static function get_settings( array $input ): array {
		return array( 'settings' => get_option( 'elementor_settings', array() ) );
	}

	public static function update_settings( array $input ): array {
		if ( ! is_array( $input['settings'] ) ) { return array( 'error' => 'settings must be an object' ); }
		$current = get_option( 'elementor_settings', array() );
		if ( ! is_array( $current ) ) { $current = array(); }
		$merged = array_merge( $current, $input['settings'] );
		update_option( 'elementor_settings', $merged );
		return array( 'settings' => $merged, 'updated' => true );
	}

	public static function list_templates( array $input ): array {
		$args = array(
			'post_type' => 'elementor_library',
			'post_status' => 'any',
			'posts_per_page' => $input['per_page'] ?? 50,
			'paged' => $input['page'] ?? 1,
			'orderby' => 'ID', 'order' => 'DESC',
		);
		if ( ! empty( $input['type'] ) ) {
			$args['meta_query'] = array( array( 'key' => '_elementor_template_type', 'value' => $input['type'] ) );
		}
		$q = new WP_Query( $args );
		$templates = array();
		foreach ( $q->posts as $post ) {
			$templates[] = self::format_template( $post );
		}
		return array( 'templates' => $templates, 'total' => $q->found_posts, 'total_pages' => $q->max_num_pages );
	}

	protected static function format_template( WP_Post $post ): array {
		return array(
			'id'        => $post->ID,
			'title'     => $post->post_title,
			'status'    => $post->post_status,
			'type'      => get_post_meta( $post->ID, '_elementor_template_type', true ),
			'edit_url'  => admin_url( 'post.php?post=' . $post->ID . '&action=elementor' ),
			'date'      => $post->post_date,
		);
	}

	public static function get_template( array $input ): array {
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( 'elementor_library' !== $post->post_type ) { return array( 'error' => 'Template not found.' ); }
		return array( 'template' => self::format_template( $post ) );
	}

	public static function create_template( array $input ): array {
		$post_id = wp_insert_post( array(
			'post_title'  => $input['title'],
			'post_type'   => 'elementor_library',
			'post_status' => 'publish',
		), true );
		if ( is_wp_error( $post_id ) ) { return array( 'error' => $post_id->get_error_message() ); }
		$type = $input['type'] ?? 'page';
		update_post_meta( $post_id, '_elementor_template_type', $type );
		update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
		if ( ! empty( $input['content'] ) ) {
			$data = json_decode( $input['content'], true );
			if ( is_array( $data ) ) {
				update_post_meta( $post_id, '_elementor_data', $data );
			}
		}
		return array( 'id' => $post_id, 'type' => $type, 'created' => true );
	}

	public static function update_template( array $input ): array {
		$post_id = (int) $input['id'];
		$check   = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( 'elementor_library' !== $post->post_type ) { return array( 'error' => 'Template not found.' ); }
		$ud = array( 'ID' => $post->ID );
		if ( isset( $input['title'] ) ) { $ud['post_title'] = $input['title']; }
		if ( isset( $input['content'] ) ) {
			$data = json_decode( $input['content'], true );
			if ( is_array( $data ) ) {
				MPC_ClearVibe_WP_Elem_Data_Repository::backup( $post->ID );
				update_post_meta( $post->ID, '_elementor_data', $data );
			}
		}
		wp_update_post( $ud );
		return array( 'id' => $post->ID, 'updated' => true );
	}

	public static function delete_template( array $input ): array {
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( 'elementor_library' !== $post->post_type ) { return array( 'error' => 'Template not found.' ); }
		wp_delete_post( $post->ID, $input['force'] ?? true );
		return array( 'id' => $post->ID, 'deleted' => true );
	}

	public static function get_template_data( array $input ): array {
		$post_id = (int) $input['id'];
		$check   = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$data = get_post_meta( $post_id, '_elementor_data', true );
		return array( 'id' => $post_id, 'data' => $data, 'json' => wp_json_encode( $data ) );
	}

	public static function update_template_data( array $input ): array {
		$post_id = (int) $input['id'];
		$check   = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$data = json_decode( $input['data'], true );
		if ( ! is_array( $data ) ) { return array( 'error' => 'Invalid JSON data.' ); }
		$dry_run = ! empty( $input['dry_run'] );
		if ( $dry_run ) {
			return array(
				'id'         => $post_id,
				'dry_run'    => true,
				'valid'      => true,
				'element_count' => MPC_ClearVibe_WP_Elem_Data_Repository::count_elements( $data ),
			);
		}
		// Backup the current _elementor_data before overwriting.
		MPC_ClearVibe_WP_Elem_Data_Repository::backup( $post_id );
		update_post_meta( $post_id, '_elementor_data', $data );
		// Regenerate CSS cache if Elementor is available.
		if ( class_exists( '\Elementor\Plugin' ) ) {
			$css = \Elementor\Plugin::instance()->css_file;
			if ( $css && method_exists( $css, 'delete' ) ) {
				$css->delete();
			}
		}
		return array( 'id' => $post_id, 'updated' => true );
	}

	public static function list_backups( array $input ): array {
		$post_id = (int) $input['id'];
		$check   = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		return array(
			'id'      => $post_id,
			'backups' => MPC_ClearVibe_WP_Elem_Data_Repository::backups( $post_id ),
		);
	}

	public static function restore_backup( array $input ): array {
		$post_id = (int) $input['id'];
		$ts      = (int) $input['timestamp'];
		$check   = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		// Back up the current data before overwriting it with the restore.
		MPC_ClearVibe_WP_Elem_Data_Repository::backup( $post_id );
		if ( ! MPC_ClearVibe_WP_Elem_Data_Repository::restore( $post_id, $ts ) ) {
			return array( 'error' => 'Backup not found or invalid.' );
		}
		return array( 'id' => $post_id, 'restored' => $ts );
	}

	public static function export_template( array $input ): array {
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		$export = array(
			'title'  => $post->post_title,
			'type'   => get_post_meta( $post->ID, '_elementor_template_type', true ),
			'data'   => get_post_meta( $post->ID, '_elementor_data', true ),
			'settings' => get_post_meta( $post->ID, '_elementor_settings', true ),
		);
		return array( 'json' => wp_json_encode( $export ) );
	}

	public static function import_template( array $input ): array {
		$data = json_decode( $input['json'] ?? '', true );
		if ( ! is_array( $data ) ) { return array( 'error' => 'Invalid JSON.' ); }
		$post_id = wp_insert_post( array(
			'post_title'  => $data['title'] ?? 'Imported Template',
			'post_type'   => 'elementor_library',
			'post_status' => 'publish',
		), true );
		if ( is_wp_error( $post_id ) ) { return array( 'error' => $post_id->get_error_message() ); }
		if ( ! empty( $data['type'] ) ) { update_post_meta( $post_id, '_elementor_template_type', $data['type'] ); }
		if ( ! empty( $data['data'] ) ) { update_post_meta( $post_id, '_elementor_data', $data['data'] ); }
		if ( ! empty( $data['settings'] ) ) { update_post_meta( $post_id, '_elementor_settings', $data['settings'] ); }
		update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
		return array( 'id' => $post_id, 'imported' => true );
	}

	public static function duplicate_template( array $input ): array {
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( 'elementor_library' !== $post->post_type ) { return array( 'error' => 'Template not found.' ); }
		$new_id = wp_insert_post( array(
			'post_title'  => $post->post_title . ' (Copy)',
			'post_type'   => 'elementor_library',
			'post_status' => 'publish',
		), true );
		if ( is_wp_error( $new_id ) ) { return array( 'error' => $new_id->get_error_message() ); }
		$meta_keys = array( '_elementor_template_type', '_elementor_data', '_elementor_settings', '_elementor_edit_mode' );
		foreach ( $meta_keys as $mk ) {
			$val = get_post_meta( $post->ID, $mk, true );
			if ( $val ) { update_post_meta( $new_id, $mk, $val ); }
		}
		return array( 'id' => $new_id, 'source_id' => $post->ID, 'duplicated' => true );
	}

	public static function get_template_type( array $input ): array {
		$type = get_post_meta( (int) $input['id'], '_elementor_template_type', true );
		return array( 'id' => (int) $input['id'], 'type' => $type );
	}

	public static function list_template_types( array $input ): array {
		$plugin = self::plugin();
		if ( ! $plugin ) { return array( 'error' => 'Elementor not active.', 'types' => array() ); }
		$types = $plugin->documents->get_document_types();
		$result = array();
		if ( is_array( $types ) ) {
			foreach ( $types as $slug => $class ) {
				$result[] = array( 'slug' => $slug, 'class' => $class );
			}
		}
		return array( 'types' => $result, 'count' => count( $result ) );
	}

	// ─── Kit ───────────────────────────────────────────────────

	public static function get_current_kit( array $input ): array {
		$kit_id = (int) get_option( 'elementor_active_kit', 0 );
		return array( 'kit_id' => $kit_id );
	}

	public static function get_kit_settings( array $input ): array {
		$kit_id = $input['kit_id'] ?? (int) get_option( 'elementor_active_kit', 0 );
		$settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
		return array( 'kit_id' => $kit_id, 'settings' => is_array( $settings ) ? $settings : array() );
	}

	public static function update_kit_settings( array $input ): array {
		$kit_id = $input['kit_id'] ?? (int) get_option( 'elementor_active_kit', 0 );
		$current = get_post_meta( $kit_id, '_elementor_page_settings', true );
		if ( ! is_array( $current ) ) { $current = array(); }
		$merged = array_merge( $current, $input['settings'] );
		update_post_meta( $kit_id, '_elementor_page_settings', $merged );
		return array( 'kit_id' => $kit_id, 'settings' => $merged, 'updated' => true );
	}

	public static function get_global_colors( array $input ): array {
		$kit_id = $input['kit_id'] ?? (int) get_option( 'elementor_active_kit', 0 );
		$settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
		$colors = array();
		if ( is_array( $settings ) && isset( $settings['system_colors'] ) ) {
			$colors['system'] = $settings['system_colors'];
		}
		if ( is_array( $settings ) && isset( $settings['custom_colors'] ) ) {
			$colors['custom'] = $settings['custom_colors'];
		}
		return array( 'kit_id' => $kit_id, 'colors' => $colors );
	}

	public static function update_global_colors( array $input ): array {
		$kit_id = $input['kit_id'] ?? (int) get_option( 'elementor_active_kit', 0 );
		$current = get_post_meta( $kit_id, '_elementor_page_settings', true );
		if ( ! is_array( $current ) ) { $current = array(); }
		if ( isset( $input['colors']['system'] ) ) { $current['system_colors'] = $input['colors']['system']; }
		if ( isset( $input['colors']['custom'] ) ) { $current['custom_colors'] = $input['colors']['custom']; }
		update_post_meta( $kit_id, '_elementor_page_settings', $current );
		return array( 'kit_id' => $kit_id, 'updated' => true );
	}

	public static function get_global_typography( array $input ): array {
		$kit_id = $input['kit_id'] ?? (int) get_option( 'elementor_active_kit', 0 );
		$settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
		$typo = array();
		if ( is_array( $settings ) && isset( $settings['system_typography'] ) ) { $typo['system'] = $settings['system_typography']; }
		if ( is_array( $settings ) && isset( $settings['custom_typography'] ) ) { $typo['custom'] = $settings['custom_typography']; }
		return array( 'kit_id' => $kit_id, 'typography' => $typo );
	}

	public static function update_global_typography( array $input ): array {
		$kit_id = $input['kit_id'] ?? (int) get_option( 'elementor_active_kit', 0 );
		$current = get_post_meta( $kit_id, '_elementor_page_settings', true );
		if ( ! is_array( $current ) ) { $current = array(); }
		if ( isset( $input['typography']['system'] ) ) { $current['system_typography'] = $input['typography']['system']; }
		if ( isset( $input['typography']['custom'] ) ) { $current['custom_typography'] = $input['typography']['custom']; }
		update_post_meta( $kit_id, '_elementor_page_settings', $current );
		return array( 'kit_id' => $kit_id, 'updated' => true );
	}

	public static function get_kit_meta( array $input ): array {
		return array( 'kit_id' => $input['kit_id'], 'meta' => get_post_meta( $input['kit_id'] ) );
	}

	// ─── Popups ────────────────────────────────────────────────

	public static function list_popups( array $input ): array {
		$q = new WP_Query( array(
			'post_type' => 'elementor_library',
			'post_status' => 'any',
			'posts_per_page' => $input['per_page'] ?? 50,
			'paged' => $input['page'] ?? 1,
			'meta_query' => array( array( 'key' => '_elementor_template_type', 'value' => 'popup' ) ),
		) );
		$popups = array();
		foreach ( $q->posts as $post ) { $popups[] = self::format_template( $post ); }
		return array( 'popups' => $popups, 'total' => $q->found_posts );
	}

	public static function get_popup( array $input ): array {
		$check = self::check_post_access( (int) $input['id'] );
		if ( is_array( $check ) ) { return $check; }
		$post = $check;
		if ( 'elementor_library' !== $post->post_type ) { return array( 'error' => 'Popup not found.' ); }
		$type = get_post_meta( $post->ID, '_elementor_template_type', true );
		if ( 'popup' !== $type ) { return array( 'error' => 'Post is not a popup.' ); }
		return array( 'popup' => self::format_template( $post ) );
	}

	public static function create_popup( array $input ): array {
		$post_id = wp_insert_post( array(
			'post_title'  => $input['title'],
			'post_type'   => 'elementor_library',
			'post_status' => 'publish',
		), true );
		if ( is_wp_error( $post_id ) ) { return array( 'error' => $post_id->get_error_message() ); }
		update_post_meta( $post_id, '_elementor_template_type', 'popup' );
		update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
		if ( ! empty( $input['content'] ) ) {
			$data = json_decode( $input['content'], true );
			if ( is_array( $data ) ) { update_post_meta( $post_id, '_elementor_data', $data ); }
		}
		return array( 'id' => $post_id, 'created' => true );
	}

	public static function update_popup( array $input ): array {
		return self::update_template( $input );
	}

	public static function delete_popup( array $input ): array {
		return self::delete_template( $input );
	}

	public static function get_popup_triggers( array $input ): array {
		$post_id = (int) $input['id'];
		$check   = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$settings = get_post_meta( $post_id, '_elementor_popup_triggers', true );
		return array( 'id' => $post_id, 'triggers' => is_array( $settings ) ? $settings : array() );
	}

	public static function update_popup_triggers( array $input ): array {
		$post_id = (int) $input['id'];
		$check   = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		update_post_meta( $post_id, '_elementor_popup_triggers', $input['triggers'] );
		return array( 'id' => $post_id, 'updated' => true );
	}

	public static function get_popup_display_settings( array $input ): array {
		$post_id = (int) $input['id'];
		$check   = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		$settings = get_post_meta( $post_id, '_elementor_popup_display', true );
		return array( 'id' => $post_id, 'display' => is_array( $settings ) ? $settings : array() );
	}

	public static function update_popup_display_settings( array $input ): array {
		$post_id = (int) $input['id'];
		$check   = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		update_post_meta( $post_id, '_elementor_popup_display', $input['settings'] );
		return array( 'id' => $post_id, 'updated' => true );
	}

	public static function get_popup_settings( array $input ): array {
		$post_id = (int) $input['id'];
		$check   = self::check_post_access( $post_id );
		if ( is_array( $check ) ) { return $check; }
		return array(
			'id'        => $post_id,
			'triggers'  => get_post_meta( $post_id, '_elementor_popup_triggers', true ),
			'display'   => get_post_meta( $post_id, '_elementor_popup_display', true ),
			'timing'    => get_post_meta( $post_id, '_elementor_popup_timing', true ),
		);
	}

	// ─── Widgets ───────────────────────────────────────────────

	public static function list_widgets( array $input ): array {
		$plugin = self::plugin();
		if ( ! $plugin ) { return array( 'error' => 'Elementor not active.', 'widgets' => array() ); }
		$widgets = $plugin->widgets_manager->get_widget_types();
		$result = array();
		if ( is_array( $widgets ) ) {
			foreach ( $widgets as $key => $widget ) {
				$result[] = array(
					'key'   => $key,
					'title' => $widget->get_title(),
					'icon'  => $widget->get_icon(),
				);
			}
		}
		return array( 'widgets' => $result, 'count' => count( $result ) );
	}

	public static function get_widget_controls( array $input ): array {
		$plugin = self::plugin();
		if ( ! $plugin ) { return array( 'error' => 'Elementor not active.' ); }
		$widget = $plugin->widgets_manager->get_widget_types( $input['widget_type'] );
		if ( ! $widget ) { return array( 'error' => 'Widget type not found.' ); }
		$controls = $widget->get_controls();
		return array( 'widget_type' => $input['widget_type'], 'controls' => $controls );
	}

	public static function get_widget_defaults( array $input ): array {
		$plugin = self::plugin();
		if ( ! $plugin ) { return array( 'error' => 'Elementor not active.' ); }
		$widget = $plugin->widgets_manager->get_widget_types( $input['widget_type'] );
		if ( ! $widget ) { return array( 'error' => 'Widget type not found.' ); }
		$controls = $widget->get_controls();
		$defaults = array();
		if ( is_array( $controls ) ) {
			foreach ( $controls as $key => $control ) {
				if ( isset( $control['default'] ) ) { $defaults[ $key ] = $control['default']; }
			}
		}
		return array( 'widget_type' => $input['widget_type'], 'defaults' => $defaults );
	}

	public static function list_elements( array $input ): array {
		$data = get_post_meta( (int) $input['post_id'], '_elementor_data', true );
		$elements = array();
		if ( is_array( $data ) ) {
			self::extract_elements( $data, $elements );
		}
		return array( 'post_id' => (int) $input['post_id'], 'elements' => $elements, 'count' => count( $elements ) );
	}

	protected static function extract_elements( array $data, array &$result ): void {
		foreach ( $data as $element ) {
			$result[] = array(
				'id'       => $element['id'] ?? '',
				'elType'   => $element['elType'] ?? '',
				'widgetType' => $element['widgetType'] ?? '',
				'settings' => $element['settings'] ?? array(),
			);
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				self::extract_elements( $element['elements'], $result );
			}
		}
	}

	// ─── CSS ───────────────────────────────────────────────────

	public static function regenerate_css( array $input ): array {
		$plugin = self::plugin();
		if ( $plugin && method_exists( $plugin->files_manager, 'clear_cache' ) ) {
			$plugin->files_manager->clear_cache();
		}
		delete_option( 'elementor_css_print_method' );
		delete_post_meta_by_key( '_elementor_css' );
		return array( 'regenerated' => true );
	}

	public static function clear_css_cache( array $input ): array {
		$plugin = self::plugin();
		if ( $plugin && method_exists( $plugin->files_manager, 'clear_cache' ) ) {
			$plugin->files_manager->clear_cache();
		}
		delete_post_meta_by_key( '_elementor_css' );
		return array( 'cleared' => true );
	}

	public static function get_css_cache_info( array $input ): array {
		$upload_dir = wp_upload_dir();
		$css_dir = $upload_dir['basedir'] . '/elementor/css/';
		$count = 0;
		$size = 0;
		if ( is_dir( $css_dir ) ) {
			$files = glob( $css_dir . '*.css' );
			if ( $files ) {
				$count = count( $files );
				foreach ( $files as $file ) { $size += filesize( $file ); }
			}
		}
		return array( 'css_dir' => $css_dir, 'file_count' => $count, 'total_size' => $size );
	}

	// ─── Maintenance ───────────────────────────────────────────

	public static function get_system_info( array $input ): array {
		return array(
			'elementor_version' => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : null,
			'elementor_pro'     => defined( 'ELEMENTOR_PRO_VERSION' ) ? ELEMENTOR_PRO_VERSION : null,
			'php_version'       => PHP_VERSION,
			'wordpress_version' => get_bloginfo( 'version' ),
			'memory_limit'      => WP_MEMORY_LIMIT,
			'time_limit'        => ini_get( 'max_execution_time' ),
			'upload_max'        => ini_get( 'upload_max_filesize' ),
			'mysql_version'     => $GLOBALS['wpdb']->db_version(),
		);
	}

	public static function replace_urls( array $input ): array {
		$plugin = self::plugin();
		if ( $plugin && isset( $plugin->tools ) && method_exists( $plugin->tools, 'replace_urls' ) ) {
			$result = $plugin->tools->replace_urls( $input['from'], $input['to'] );
			return array( 'from' => $input['from'], 'to' => $input['to'], 'result' => $result );
		}
		// Fallback: manual DB replace.
		global $wpdb;
		$wpdb->query( $wpdb->prepare(
			"UPDATE {$wpdb->postmeta} SET meta_value = REPLACE(meta_value, %s, %s) WHERE meta_key LIKE '_elementor%%'",
			$input['from'], $input['to']
		) );
		return array( 'from' => $input['from'], 'to' => $input['to'], 'method' => 'manual' );
	}

	public static function get_maintenance_mode( array $input ): array {
		return array( 'maintenance_mode' => get_option( 'elementor_maintenance_mode', array() ) );
	}

	public static function update_maintenance_mode( array $input ): array {
		$current = get_option( 'elementor_maintenance_mode', array() );
		if ( ! is_array( $current ) ) { $current = array(); }
		if ( isset( $input['enabled'] ) ) { $current['enabled'] = (bool) $input['enabled']; }
		if ( isset( $input['template_id'] ) ) { $current['template_id'] = (int) $input['template_id']; }
		update_option( 'elementor_maintenance_mode', $current );
		return array( 'maintenance_mode' => $current, 'updated' => true );
	}

	public static function get_roles( array $input ): array {
		return array( 'roles' => get_option( 'elementor_roles_manager', array() ) );
	}

	public static function update_role( array $input ): array {
		$roles = get_option( 'elementor_roles_manager', array() );
		if ( ! is_array( $roles ) ) { $roles = array(); }
		$roles[ $input['role'] ] = $input['restrictions'];
		update_option( 'elementor_roles_manager', $roles );
		return array( 'role' => $input['role'], 'updated' => true );
	}

	public static function get_integrations( array $input ): array {
		return array( 'integrations' => get_option( 'elementor_integrations', array() ) );
	}

	public static function update_integration( array $input ): array {
		$integrations = get_option( 'elementor_integrations', array() );
		if ( ! is_array( $integrations ) ) { $integrations = array(); }
		$integrations[ $input['integration'] ] = $input['settings'];
		update_option( 'elementor_integrations', $integrations );
		return array( 'integration' => $input['integration'], 'updated' => true );
	}

	public static function get_libraries_info( array $input ): array {
		$plugin = self::plugin();
		if ( ! $plugin ) { return array( 'error' => 'Elementor not active.' ); }
		return array(
			'has_pro' => defined( 'ELEMENTOR_PRO_VERSION' ),
			'connected' => get_option( 'elementor_remote_info_library', false ) !== false,
		);
	}

	public static function reset_disabled_elements( array $input ): array {
		delete_option( 'elementor_disabled_elements' );
		delete_option( 'elementor_experiments' );
		return array( 'reset' => true );
	}
}
