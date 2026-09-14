<?php
/**
 * Advanced Custom Fields provider for MPC-ClearVibe-WP.
 *
 * @package MPC_ClearVibe_WP_For_ACF
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ACF abilities provider.
 */
class MPC_ClearVibe_WP_For_ACF {

	const CATEGORY         = 'acf';
	const CATEGORY_FIELDS  = 'acf-fields';
	const CATEGORY_VALUES  = 'acf-values';
	const CATEGORY_OPTIONS = 'acf-options';

	/**
	 * Backup option for ACF field groups (rotating 10).
	 */
	const BACKUP_OPTION = '_mpc_acf_field_group_backups';
	const MAX_BACKUPS   = 10;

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
	 * Snapshot an ACF field group + its fields before a destructive write.
	 * Stored in a rotating option (max 10).
	 *
	 * @param array $group Field group array from acf_get_field_group().
	 * @return int Backup timestamp (0 on failure).
	 */
	private static function backup_field_group( array $group ): int {
		$fields = function_exists( 'acf_get_fields' ) ? acf_get_fields( $group ) : array();
		$snapshot = array(
			'group'  => $group,
			'fields' => $fields,
		);
		$ts = time();
		$backups = get_option( self::BACKUP_OPTION, array() );
		$backups = is_array( $backups ) ? $backups : array();
		$backups[] = array(
			'ts'   => $ts,
			'key'  => $group['key'] ?? '',
			'data' => wp_slash( wp_json_encode( $snapshot ) ),
		);
		// Rotate: keep newest 10.
		$count = count( $backups );
		while ( $count > self::MAX_BACKUPS ) {
			array_shift( $backups );
			$count--;
		}
		update_option( self::BACKUP_OPTION, $backups );
		return $ts;
	}

	/**
	 * Get categories.
	 */
	public static function get_categories(): array {
		return array(
			self::CATEGORY => array(
				'label'       => __( 'ACF', 'mpc-clearvibe-wp-for-acf' ),
				'description' => __( 'Advanced Custom Fields: field groups, export/import, version info.', 'mpc-clearvibe-wp-for-acf' ),
			),
			self::CATEGORY_FIELDS => array(
				'label'       => __( 'ACF Fields', 'mpc-clearvibe-wp-for-acf' ),
				'description' => __( 'ACF field groups and individual fields CRUD.', 'mpc-clearvibe-wp-for-acf' ),
			),
			self::CATEGORY_VALUES => array(
				'label'       => __( 'ACF Values', 'mpc-clearvibe-wp-for-acf' ),
				'description' => __( 'Get, update, and delete ACF field values for posts, users, and terms.', 'mpc-clearvibe-wp-for-acf' ),
			),
			self::CATEGORY_OPTIONS => array(
				'label'       => __( 'ACF Options Pages', 'mpc-clearvibe-wp-for-acf' ),
				'description' => __( 'ACF options pages: list, get, create, and manage values.', 'mpc-clearvibe-wp-for-acf' ),
			),
		);
	}

	/**
	 * Register categories.
	 */
	public static function register_categories(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		foreach ( self::get_categories() as $slug => $args ) {
			if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( $slug ) ) {
				continue;
			}
			wp_register_ability_category( $slug, array(
				'label'       => $args['label'],
				'description' => $args['description'],
			) );
		}
	}

	private static function prefix(): string {
		return 'mpc-clearvibe-wp/acf-';
	}

	/**
	 * Capability callback.
	 */
	protected static function cap( string $capability ): callable {
		return function () use ( $capability ): bool|WP_Error {
			if ( ! current_user_can( $capability ) ) {
				return new WP_Error( 'insufficient_permissions', sprintf( 'Requires %s capability.', $capability ), array( 'status' => 403 ) );
			}
			return true;
		};
	}

	/**
	 * Register a single ability.
	 */
	protected static function reg( string $name, string $label, string $description, string $category, array $input_props, callable $callback, string $cap = 'edit_posts' ): void {
		$schema = array( 'type' => 'object', 'properties' => array() );
		$required = array();
		foreach ( $input_props as $key => $args ) {
			// "value"-style props may omit type — allow any scalar/array/object.
			$type = $args['type'] ?? array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' );
			$schema['properties'][ $key ] = array( 'type' => $type );
			if ( ! empty( $args['required'] ) ) { $required[] = $key; }
		}
		if ( empty( $schema['properties'] ) ) {
			$schema['properties'] = new stdClass();
			$schema['additionalProperties'] = false;
		}
		if ( ! empty( $required ) ) { $schema['required'] = $required; }

		MPC_ClearVibe_WP_Addon_Security::register_ability( $name, array(
			'label'               => __( $label, 'mpc-clearvibe-wp-for-acf' ),
			'description'         => __( $description, 'mpc-clearvibe-wp-for-acf' ),
			'category'            => $category,
			'permission_callback' => self::cap( $cap ),
			'input_schema'        => $schema,
			'output_schema'       => array( 'type' => 'object' ),
			'execute_callback'    => $callback,
		) );
	}

	/**
	 * Register all abilities.
	 */
	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) { return; }
		$p = self::prefix();

		// ─── General (6) ───────────────────────────────────────
		self::reg( $p . 'get-version', 'Get ACF version', 'Returns ACF version and type (free/pro).', self::CATEGORY, array(), array( __CLASS__, 'get_version' ), 'edit_posts' );
		self::reg( $p . 'list-field-types', 'List ACF field types', 'Returns all available ACF field types.', self::CATEGORY, array(), array( __CLASS__, 'list_field_types' ), 'edit_posts' );
		self::reg( $p . 'export-field-groups', 'Export ACF field groups', 'Exports field groups as JSON (PHP array format).', self::CATEGORY, array( 'ids' => array( 'type' => 'array' ) ), array( __CLASS__, 'export_field_groups' ), 'manage_options' );
		self::reg( $p . 'import-field-groups', 'Import ACF field groups', 'Imports field groups from JSON.', self::CATEGORY, array( 'json' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'import_field_groups' ), 'manage_options' );
		self::reg( $p . 'get-acf-options', 'Get ACF plugin options', 'Returns ACF plugin settings.', self::CATEGORY, array(), array( __CLASS__, 'get_acf_options' ), 'manage_options' );
		self::reg( $p . 'update-acf-options', 'Update ACF plugin options', 'Updates ACF plugin settings.', self::CATEGORY, array( 'options' => array( 'type' => 'object', 'required' => true ) ), array( __CLASS__, 'update_acf_options' ), 'manage_options' );

		// ─── Field Groups (8) ──────────────────────────────────
		self::reg( $p . 'list-field-groups', 'List ACF field groups', 'Lists all ACF field groups.', self::CATEGORY_FIELDS, array( 'per_page' => array( 'type' => 'integer' ), 'page' => array( 'type' => 'integer' ) ), array( __CLASS__, 'list_field_groups' ) );
		self::reg( $p . 'get-field-group', 'Get ACF field group', 'Gets a single field group by ID.', self::CATEGORY_FIELDS, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_field_group' ) );
		self::reg( $p . 'create-field-group', 'Create ACF field group', 'Creates a new ACF field group.', self::CATEGORY_FIELDS, array( 'title' => array( 'type' => 'string', 'required' => true ), 'fields' => array( 'type' => 'array' ), 'location' => array( 'type' => 'array' ), 'menu_order' => array( 'type' => 'integer' ), 'position' => array( 'type' => 'string' ), 'style' => array( 'type' => 'string' ), 'label_placement' => array( 'type' => 'string' ), 'instruction_placement' => array( 'type' => 'string' ) ), array( __CLASS__, 'create_field_group' ), 'manage_options' );
		self::reg( $p . 'update-field-group', 'Update ACF field group', 'Updates an existing ACF field group.', self::CATEGORY_FIELDS, array( 'id' => array( 'type' => 'integer', 'required' => true ), 'title' => array( 'type' => 'string' ), 'location' => array( 'type' => 'array' ), 'menu_order' => array( 'type' => 'integer' ), 'position' => array( 'type' => 'string' ), 'style' => array( 'type' => 'string' ), 'label_placement' => array( 'type' => 'string' ), 'instruction_placement' => array( 'type' => 'string' ) ), array( __CLASS__, 'update_field_group' ), 'manage_options' );
		self::reg( $p . 'delete-field-group', 'Delete ACF field group', 'Deletes an ACF field group.', self::CATEGORY_FIELDS, array( 'id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'delete_field_group' ), 'manage_options' );
		self::reg( $p . 'list-fields', 'List ACF fields', 'Lists fields in a field group.', self::CATEGORY_FIELDS, array( 'group_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'list_fields' ) );
		self::reg( $p . 'get-field', 'Get ACF field', 'Gets a single field by key.', self::CATEGORY_FIELDS, array( 'key' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_field_by_key' ) );
		self::reg( $p . 'delete-field', 'Delete ACF field', 'Deletes a field by key.', self::CATEGORY_FIELDS, array( 'key' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'delete_field' ), 'manage_options' );

		// ─── Values (10) ───────────────────────────────────────
		self::reg( $p . 'get-post-value', 'Get ACF post value', 'Gets a field value for a post (get_field).', self::CATEGORY_VALUES, array( 'post_id' => array( 'type' => 'integer', 'required' => true ), 'field' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_post_value' ) );
		self::reg( $p . 'update-post-value', 'Update ACF post value', 'Updates a field value for a post (update_field).', self::CATEGORY_VALUES, array( 'post_id' => array( 'type' => 'integer', 'required' => true ), 'field' => array( 'type' => 'string', 'required' => true ), 'value' => array( 'required' => true ) ), array( __CLASS__, 'update_post_value' ) );
		self::reg( $p . 'delete-post-value', 'Delete ACF post value', 'Deletes a field value for a post.', self::CATEGORY_VALUES, array( 'post_id' => array( 'type' => 'integer', 'required' => true ), 'field' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'delete_post_value' ) );
		self::reg( $p . 'get-all-post-values', 'Get all ACF post values', 'Gets all ACF field values for a post.', self::CATEGORY_VALUES, array( 'post_id' => array( 'type' => 'integer', 'required' => true ) ), array( __CLASS__, 'get_all_post_values' ) );
		self::reg( $p . 'get-user-value', 'Get ACF user value', 'Gets a field value for a user.', self::CATEGORY_VALUES, array( 'user_id' => array( 'type' => 'integer', 'required' => true ), 'field' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_user_value' ) );
		self::reg( $p . 'update-user-value', 'Update ACF user value', 'Updates a field value for a user.', self::CATEGORY_VALUES, array( 'user_id' => array( 'type' => 'integer', 'required' => true ), 'field' => array( 'type' => 'string', 'required' => true ), 'value' => array( 'required' => true ) ), array( __CLASS__, 'update_user_value' ), 'edit_users' );
		self::reg( $p . 'get-term-value', 'Get ACF term value', 'Gets a field value for a term.', self::CATEGORY_VALUES, array( 'term_id' => array( 'type' => 'integer', 'required' => true ), 'taxonomy' => array( 'type' => 'string' ), 'field' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_term_value' ) );
		self::reg( $p . 'update-term-value', 'Update ACF term value', 'Updates a field value for a term.', self::CATEGORY_VALUES, array( 'term_id' => array( 'type' => 'integer', 'required' => true ), 'field' => array( 'type' => 'string', 'required' => true ), 'value' => array( 'required' => true ) ), array( __CLASS__, 'update_term_value' ), 'manage_categories' );
		self::reg( $p . 'get-attachment-value', 'Get ACF attachment value', 'Gets a field value for an attachment.', self::CATEGORY_VALUES, array( 'attachment_id' => array( 'type' => 'integer', 'required' => true ), 'field' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_attachment_value' ) );
		self::reg( $p . 'update-attachment-value', 'Update ACF attachment value', 'Updates a field value for an attachment.', self::CATEGORY_VALUES, array( 'attachment_id' => array( 'type' => 'integer', 'required' => true ), 'field' => array( 'type' => 'string', 'required' => true ), 'value' => array( 'required' => true ) ), array( __CLASS__, 'update_attachment_value' ) );

		// ─── Options Pages (6) ─────────────────────────────────
		self::reg( $p . 'list-options-pages', 'List ACF options pages', 'Lists all registered ACF options pages.', self::CATEGORY_OPTIONS, array(), array( __CLASS__, 'list_options_pages' ) );
		self::reg( $p . 'get-options-page', 'Get ACF options page', 'Gets details of an options page by slug.', self::CATEGORY_OPTIONS, array( 'slug' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_options_page' ) );
		self::reg( $p . 'create-options-page', 'Create ACF options page', 'Creates a new ACF options page (ACF Pro).', self::CATEGORY_OPTIONS, array( 'page_title' => array( 'type' => 'string', 'required' => true ), 'menu_title' => array( 'type' => 'string' ), 'menu_slug' => array( 'type' => 'string', 'required' => true ), 'capability' => array( 'type' => 'string' ), 'position' => array( 'type' => 'integer' ), 'parent_slug' => array( 'type' => 'string' ), 'icon_url' => array( 'type' => 'string' ), 'redirect' => array( 'type' => 'boolean' ) ), array( __CLASS__, 'create_options_page' ), 'manage_options' );
		self::reg( $p . 'get-options-value', 'Get ACF options page value', 'Gets a field value from an options page.', self::CATEGORY_OPTIONS, array( 'option_name' => array( 'type' => 'string', 'required' => true ), 'field' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'get_options_value' ) );
		self::reg( $p . 'update-options-value', 'Update ACF options page value', 'Updates a field value on an options page.', self::CATEGORY_OPTIONS, array( 'option_name' => array( 'type' => 'string', 'required' => true ), 'field' => array( 'type' => 'string', 'required' => true ), 'value' => array( 'required' => true ) ), array( __CLASS__, 'update_options_value' ), 'manage_options' );
		self::reg( $p . 'delete-options-value', 'Delete ACF options page value', 'Deletes a field value from an options page.', self::CATEGORY_OPTIONS, array( 'option_name' => array( 'type' => 'string', 'required' => true ), 'field' => array( 'type' => 'string', 'required' => true ) ), array( __CLASS__, 'delete_options_value' ), 'manage_options' );
	}

	// ═══════════════════════════════════════════════════════════
	// CALLBACKS — General
	// ═══════════════════════════════════════════════════════════

	public static function get_version( array $input ): array {
		$info = array(
			'acf_active' => class_exists( 'ACF' ),
			'version'    => defined( 'ACF_VERSION' ) ? ACF_VERSION : null,
			'is_pro'     => defined( 'ACF_PRO' ) && ACF_PRO,
		);
		if ( function_exists( 'acf_get_setting' ) ) {
			$info['version'] = acf_get_setting( 'version' );
		}
		return $info;
	}

	public static function list_field_types( array $input ): array {
		if ( ! function_exists( 'acf_get_field_types' ) ) {
			return array( 'error' => 'acf_get_field_types() not available.', 'types' => array() );
		}
		$types = acf_get_field_types();
		$result = array();
		foreach ( $types as $name => $type ) {
			$result[] = array(
				'name'          => $name,
				'label'         => $type->label ?? $name,
				'description'   => $type->description ?? '',
				'category'      => $type->category ?? '',
			);
		}
		return array( 'types' => $result, 'count' => count( $result ) );
	}

	public static function export_field_groups( array $input ): array {
		if ( ! function_exists( 'acf_get_field_groups' ) ) {
			return array( 'error' => 'ACF not available.' );
		}
		$ids = $input['ids'] ?? array();
		$args = array();
		if ( ! empty( $ids ) ) { $args['ID'] = $ids; }
		$groups = acf_get_field_groups( $args );
		$export = array();
		foreach ( $groups as $group ) {
			$fields = function_exists( 'acf_get_fields' ) ? acf_get_fields( $group ) : array();
			$export[] = array(
				'key'     => $group['key'],
				'title'   => $group['title'],
				'fields'  => $fields,
				'location' => $group['location'] ?? array(),
			);
		}
		return array( 'json' => wp_json_encode( $export ), 'count' => count( $export ) );
	}

	public static function import_field_groups( array $input ): array {
		if ( ! function_exists( 'acf_import_field_group' ) ) {
			return array( 'error' => 'acf_import_field_group() not available (requires ACF Pro).' );
		}
		$data = json_decode( $input['json'] ?? '', true );
		if ( ! is_array( $data ) ) { return array( 'error' => 'Invalid JSON.' ); }
		$imported = array();
		foreach ( $data as $group ) {
			// Back up existing field group with the same key before overwriting.
			$key = $group['key'] ?? '';
			if ( $key && function_exists( 'acf_get_field_group' ) ) {
				$existing = acf_get_field_group( $key );
				if ( $existing ) {
					self::backup_field_group( $existing );
				}
			}
			$result = acf_import_field_group( $group );
			if ( $result ) { $imported[] = $result['key'] ?? ''; }
		}
		return array( 'imported' => $imported, 'count' => count( $imported ) );
	}

	public static function get_acf_options( array $input ): array {
		return array( 'options' => get_option( 'acf_options', array() ) );
	}

	public static function update_acf_options( array $input ): array {
		if ( ! is_array( $input['options'] ) ) { return array( 'error' => 'options must be an object' ); }
		$current = get_option( 'acf_options', array() );
		if ( ! is_array( $current ) ) { $current = array(); }
		$merged = array_merge( $current, $input['options'] );
		update_option( 'acf_options', $merged );
		return array( 'options' => $merged, 'updated' => true );
	}

	// ─── Field Groups ──────────────────────────────────────────

	public static function list_field_groups( array $input ): array {
		if ( ! function_exists( 'acf_get_field_groups' ) ) {
			return array( 'error' => 'ACF not available.', 'groups' => array() );
		}
		$groups = acf_get_field_groups();
		$result = array();
		foreach ( $groups as $group ) {
			$result[] = array(
				'ID'         => $group['ID'] ?? 0,
				'key'        => $group['key'] ?? '',
				'title'      => $group['title'] ?? '',
				'menu_order' => $group['menu_order'] ?? 0,
				'active'     => $group['active'] ?? true,
			);
		}
		return array( 'groups' => $result, 'count' => count( $result ) );
	}

	public static function get_field_group( array $input ): array {
		if ( ! function_exists( 'acf_get_field_group' ) ) {
			return array( 'error' => 'ACF not available.' );
		}
		$group = acf_get_field_group( (int) $input['id'] );
		if ( ! $group ) { return array( 'error' => 'Field group not found.' ); }
		$fields = function_exists( 'acf_get_fields' ) ? acf_get_fields( $group ) : array();
		return array( 'group' => $group, 'fields' => $fields );
	}

	public static function create_field_group( array $input ): array {
		if ( ! function_exists( 'acf_update_field_group' ) ) {
			return array( 'error' => 'acf_update_field_group() not available.' );
		}
		$group = array(
			'title'    => $input['title'],
			'fields'   => $input['fields'] ?? array(),
			'location' => $input['location'] ?? array(
				array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ),
			),
		);
		foreach ( array( 'menu_order','position','style','label_placement','instruction_placement' ) as $k ) {
			if ( isset( $input[ $k ] ) ) { $group[ $k ] = $input[ $k ]; }
		}
		$result = acf_update_field_group( $group );
		if ( ! $result ) { return array( 'error' => 'Failed to create field group.' ); }

		// Create fields if provided.
		if ( ! empty( $input['fields'] ) && function_exists( 'acf_update_field' ) ) {
			foreach ( $input['fields'] as $field ) {
				$field['parent'] = $result['key'];
				acf_update_field( $field );
			}
		}
		return array( 'ID' => $result['ID'] ?? 0, 'key' => $result['key'] ?? '', 'created' => true );
	}

	public static function update_field_group( array $input ): array {
		if ( ! function_exists( 'acf_update_field_group' ) ) {
			return array( 'error' => 'acf_update_field_group() not available.' );
		}
		$group = acf_get_field_group( (int) $input['id'] );
		if ( ! $group ) { return array( 'error' => 'Field group not found.' ); }
		// Back up the existing field group before updating.
		self::backup_field_group( $group );
		foreach ( array( 'title','location','menu_order','position','style','label_placement','instruction_placement' ) as $k ) {
			if ( isset( $input[ $k ] ) ) { $group[ $k ] = $input[ $k ]; }
		}
		$result = acf_update_field_group( $group );
		return array( 'ID' => $result['ID'] ?? 0, 'key' => $result['key'] ?? '', 'updated' => true );
	}

	public static function delete_field_group( array $input ): array {
		if ( ! function_exists( 'acf_delete_field_group' ) ) {
			return array( 'error' => 'acf_delete_field_group() not available.' );
		}
		$group = acf_get_field_group( (int) $input['id'] );
		if ( ! $group ) { return array( 'error' => 'Field group not found.' ); }
		acf_delete_field_group( $group );
		return array( 'ID' => $input['id'], 'deleted' => true );
	}

	public static function list_fields( array $input ): array {
		if ( ! function_exists( 'acf_get_fields' ) ) {
			return array( 'error' => 'acf_get_fields() not available.' );
		}
		$fields = acf_get_fields( (int) $input['group_id'] );
		return array( 'fields' => $fields, 'count' => count( $fields ) );
	}

	public static function get_field_by_key( array $input ): array {
		if ( ! function_exists( 'acf_get_field' ) ) {
			return array( 'error' => 'acf_get_field() not available.' );
		}
		$field = acf_get_field( $input['key'] );
		if ( ! $field ) { return array( 'error' => 'Field not found.' ); }
		return array( 'field' => $field );
	}

	public static function delete_field( array $input ): array {
		if ( ! function_exists( 'acf_delete_field' ) ) {
			return array( 'error' => 'acf_delete_field() not available.' );
		}
		$field = acf_get_field( $input['key'] );
		if ( ! $field ) { return array( 'error' => 'Field not found.' ); }
		acf_delete_field( $field );
		return array( 'key' => $input['key'], 'deleted' => true );
	}

	// ─── Values ────────────────────────────────────────────────

	public static function get_post_value( array $input ): array {
		if ( ! function_exists( 'get_field' ) ) { return array( 'error' => 'get_field() not available.' ); }
		$value = get_field( $input['field'], (int) $input['post_id'] );
		return array( 'field' => $input['field'], 'post_id' => (int) $input['post_id'], 'value' => $value );
	}

	public static function update_post_value( array $input ): array {
		if ( ! function_exists( 'update_field' ) ) { return array( 'error' => 'update_field() not available.' ); }
		$ok = update_field( $input['field'], $input['value'], (int) $input['post_id'] );
		return array( 'field' => $input['field'], 'post_id' => (int) $input['post_id'], 'updated' => true );
	}

	public static function delete_post_value( array $input ): array {
		if ( ! function_exists( 'delete_field' ) ) { return array( 'error' => 'delete_field() not available.' ); }
		delete_field( $input['field'], (int) $input['post_id'] );
		return array( 'field' => $input['field'], 'post_id' => (int) $input['post_id'], 'deleted' => true );
	}

	public static function get_all_post_values( array $input ): array {
		if ( ! function_exists( 'get_fields' ) ) { return array( 'error' => 'get_fields() not available.' ); }
		$values = get_fields( (int) $input['post_id'] );
		return array( 'post_id' => (int) $input['post_id'], 'values' => $values );
	}

	public static function get_user_value( array $input ): array {
		if ( ! function_exists( 'get_field' ) ) { return array( 'error' => 'get_field() not available.' ); }
		$value = get_field( $input['field'], 'user_' . (int) $input['user_id'] );
		return array( 'field' => $input['field'], 'user_id' => (int) $input['user_id'], 'value' => $value );
	}

	public static function update_user_value( array $input ): array {
		if ( ! function_exists( 'update_field' ) ) { return array( 'error' => 'update_field() not available.' ); }
		update_field( $input['field'], $input['value'], 'user_' . (int) $input['user_id'] );
		return array( 'field' => $input['field'], 'user_id' => (int) $input['user_id'], 'updated' => true );
	}

	public static function get_term_value( array $input ): array {
		if ( ! function_exists( 'get_field' ) ) { return array( 'error' => 'get_field() not available.' ); }
		$selector = 'term_' . (int) $input['term_id'];
		$value = get_field( $input['field'], $selector );
		return array( 'field' => $input['field'], 'term_id' => (int) $input['term_id'], 'value' => $value );
	}

	public static function update_term_value( array $input ): array {
		if ( ! function_exists( 'update_field' ) ) { return array( 'error' => 'update_field() not available.' ); }
		update_field( $input['field'], $input['value'], 'term_' . (int) $input['term_id'] );
		return array( 'field' => $input['field'], 'term_id' => (int) $input['term_id'], 'updated' => true );
	}

	public static function get_attachment_value( array $input ): array {
		if ( ! function_exists( 'get_field' ) ) { return array( 'error' => 'get_field() not available.' ); }
		$value = get_field( $input['field'], (int) $input['attachment_id'] );
		return array( 'field' => $input['field'], 'attachment_id' => (int) $input['attachment_id'], 'value' => $value );
	}

	public static function update_attachment_value( array $input ): array {
		if ( ! function_exists( 'update_field' ) ) { return array( 'error' => 'update_field() not available.' ); }
		update_field( $input['field'], $input['value'], (int) $input['attachment_id'] );
		return array( 'field' => $input['field'], 'attachment_id' => (int) $input['attachment_id'], 'updated' => true );
	}

	// ─── Options Pages ─────────────────────────────────────────

	public static function list_options_pages( array $input ): array {
		if ( ! function_exists( 'acf_get_options_pages' ) ) {
			return array( 'error' => 'acf_get_options_pages() not available (requires ACF Pro).', 'pages' => array() );
		}
		$pages = acf_get_options_pages();
		$result = array();
		if ( is_array( $pages ) ) {
			foreach ( $pages as $slug => $page ) {
				$result[] = array(
					'slug'       => $slug,
					'menu_title' => $page['menu_title'] ?? '',
					'page_title' => $page['page_title'] ?? '',
					'menu_slug'  => $page['menu_slug'] ?? '',
				);
			}
		}
		return array( 'pages' => $result, 'count' => count( $result ) );
	}

	public static function get_options_page( array $input ): array {
		if ( ! function_exists( 'acf_get_options_page' ) ) {
			return array( 'error' => 'acf_get_options_page() not available (requires ACF Pro).' );
		}
		$page = acf_get_options_page( $input['slug'] );
		if ( ! $page ) { return array( 'error' => 'Options page not found.' ); }
		return array( 'page' => $page );
	}

	public static function create_options_page( array $input ): array {
		if ( ! function_exists( 'acf_add_options_page' ) ) {
			return array( 'error' => 'acf_add_options_page() not available (requires ACF Pro).' );
		}
		$args = array(
			'page_title' => $input['page_title'],
			'menu_title' => $input['menu_title'] ?? $input['page_title'],
			'menu_slug'  => $input['menu_slug'],
		);
		foreach ( array( 'capability','position','parent_slug','icon_url','redirect' ) as $k ) {
			if ( isset( $input[ $k ] ) ) { $args[ $k ] = $input[ $k ]; }
		}
		$result = acf_add_options_page( $args );
		if ( ! $result ) { return array( 'error' => 'Failed to create options page.' ); }
		return array( 'menu_slug' => $input['menu_slug'], 'created' => true );
	}

	public static function get_options_value( array $input ): array {
		if ( ! function_exists( 'get_field' ) ) { return array( 'error' => 'get_field() not available.' ); }
		$value = get_field( $input['field'], $input['option_name'] );
		return array( 'field' => $input['field'], 'option_name' => $input['option_name'], 'value' => $value );
	}

	public static function update_options_value( array $input ): array {
		if ( ! function_exists( 'update_field' ) ) { return array( 'error' => 'update_field() not available.' ); }
		update_field( $input['field'], $input['value'], $input['option_name'] );
		return array( 'field' => $input['field'], 'option_name' => $input['option_name'], 'updated' => true );
	}

	public static function delete_options_value( array $input ): array {
		if ( ! function_exists( 'delete_field' ) ) { return array( 'error' => 'delete_field() not available.' ); }
		delete_field( $input['field'], $input['option_name'] );
		return array( 'field' => $input['field'], 'option_name' => $input['option_name'], 'deleted' => true );
	}
}
