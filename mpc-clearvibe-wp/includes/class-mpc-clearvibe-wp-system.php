<?php
/**
 * System abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * System abilities.
 */
class MPC_ClearVibe_WP_System {

	/**
	 * Option that persists custom post type definitions.
	 *
	 * @var string
	 */
	const CPT_OPTION = 'simple_press_mpc_post_types';

	/**
	 * Re-register stored custom post types on every request.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'apply_stored_post_types' ), 5 );
	}

	/**
	 * Re-register stored custom post types.
	 *
	 * @return void
	 */
	public static function apply_stored_post_types(): void {
		$post_types = get_option( self::CPT_OPTION, array() );
		if ( ! is_array( $post_types ) ) {
			return;
		}

		foreach ( $post_types as $post_type => $args ) {
			if ( ! is_array( $args ) ) {
				continue;
			}
			if ( post_type_exists( $post_type ) ) {
				continue;
			}
			register_post_type( $post_type, $args );
		}
	}

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/system-get-transient'         => self::get_transient_ability(),
			'mpc-clearvibe-wp/system-set-transient'         => self::set_transient_ability(),
			'mpc-clearvibe-wp/system-delete-transient'      => self::delete_transient_ability(),
			'mpc-clearvibe-wp/system-list-cron-events'      => self::list_cron_events_ability(),
			'mpc-clearvibe-wp/system-run-cron-event'        => self::run_cron_event_ability(),
			'mpc-clearvibe-wp/system-flush-rewrite-rules'   => self::flush_rewrite_rules_ability(),
			'mpc-clearvibe-wp/system-list-rewrite-rules'    => self::list_rewrite_rules_ability(),
			'mpc-clearvibe-wp/system-list-post-types'       => self::list_post_types_ability(),
			'mpc-clearvibe-wp/system-list-taxonomies'       => self::list_taxonomies_ability(),
			'mpc-clearvibe-wp/system-create-post-type'      => self::create_post_type_ability(),
			'mpc-clearvibe-wp/system-delete-post-type'      => self::delete_post_type_ability(),
			'mpc-clearvibe-wp/system-ability-timings'       => self::ability_timings_ability(),
			'mpc-clearvibe-wp/system-debug-log'             => self::debug_log_ability(),
			'mpc-clearvibe-wp/system-debug-status'          => self::debug_status_ability(),
			'mpc-clearvibe-wp/system-flush-cache'           => self::flush_cache_ability(),
			'mpc-clearvibe-wp/system-list-database-tables'  => self::list_database_tables_ability(),
			'mpc-clearvibe-wp/system-optimize-database'     => self::optimize_database_ability(),
			'mpc-clearvibe-wp/system-list-languages'        => self::list_languages_ability(),
			'mpc-clearvibe-wp/system-install-language'      => self::install_language_ability(),
			'mpc-clearvibe-wp/system-update-translations'   => self::update_translations_ability(),
			'mpc-clearvibe-wp/system-check-updates'         => self::check_updates_ability(),
			'mpc-clearvibe-wp/system-maintenance-mode'      => self::maintenance_mode_ability(),
			'mpc-clearvibe-wp/system-server-info'           => self::server_info_ability(),
			'mpc-clearvibe-wp/system-db-query'              => self::db_query_ability(),
			'mpc-clearvibe-wp/system-search-replace'        => self::search_replace_ability(),
			'mpc-clearvibe-wp/system-update-core'           => self::update_core_ability(),
			'mpc-clearvibe-wp/system-update-db'             => self::update_db_ability(),
			'mpc-clearvibe-wp/system-verify-checksums'       => self::verify_checksums_ability(),
			'mpc-clearvibe-wp/system-set-permalink-structure' => self::set_permalink_structure_ability(),
			'mpc-clearvibe-wp/system-cache-type'            => self::cache_type_ability(),
			'mpc-clearvibe-wp/system-get-config'             => self::get_config_ability(),
			'mpc-clearvibe-wp/system-purge-cache-plugin'     => self::purge_cache_plugin_ability(),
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
	 * Get transient.
	 *
	 * @return array
	 */
	private static function get_transient_ability(): array {
		return array(
			'label'               => __( 'Get Transient', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Retrieves a transient value. Names that look like secrets are blocked.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name' => array(
						'type'        => 'string',
						'description' => __( 'Transient name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'name' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'name'    => array( 'type' => 'string' ),
					'value'   => array( 'description' => __( 'Transient value.', 'mpc-clearvibe-wp' ) ),
					'found'   => array( 'type' => 'boolean' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_transient' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Ability timings.
	 *
	 * @return array
	 */
	private static function ability_timings_ability(): array {
		return array(
			'label'               => __( 'Ability Timings', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns timing statistics for ability executions.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'timings' => array( 'type' => 'object' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'ability_timings' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Debug log.
	 *
	 * @return array
	 */
	private static function debug_log_ability(): array {
		return array(
			'label'               => __( 'Debug Log', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns recent entries from the WordPress debug log. Secret values are redacted. Only log files inside wp-content are read.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'lines' => array(
						'type'        => 'integer',
						'description' => __( 'Number of recent lines.', 'mpc-clearvibe-wp' ),
						'default'     => 50,
						'minimum'     => 1,
						'maximum'     => 1000,
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'lines'   => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				),
				'required'   => array( 'success', 'lines' ),
			),
			'execute_callback'    => array( __CLASS__, 'debug_log' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Debug status.
	 *
	 * @return array
	 */
	private static function debug_status_ability(): array {
		return array(
			'label'               => __( 'Debug Status', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns the current WP_DEBUG and WP_DEBUG_LOG flags. Does not modify wp-config.php.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'enabled' => array( 'type' => 'boolean' ),
					'log'     => array( 'type' => 'boolean' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'debug_status' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Set transient.
	 *
	 * @return array
	 */
	private static function set_transient_ability(): array {
		return array(
			'label'               => __( 'Set Transient', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Sets a transient value. Names that look like secrets are blocked.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name'       => array(
						'type'        => 'string',
						'description' => __( 'Transient name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'value'      => array(
						'type'        => array( 'string', 'integer', 'number', 'boolean', 'array', 'object', 'null' ),
						'description' => __( 'Transient value.', 'mpc-clearvibe-wp' ),
					),
					'expiration' => array(
						'type'        => 'integer',
						'description' => __( 'Expiration in seconds.', 'mpc-clearvibe-wp' ),
						'default'     => 0,
						'minimum'     => 0,
					),
				),
				'required'             => array( 'name', 'value' ),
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
			'execute_callback'    => array( __CLASS__, 'set_transient' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete transient.
	 *
	 * @return array
	 */
	private static function delete_transient_ability(): array {
		return array(
			'label'               => __( 'Delete Transient', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a transient. Names that look like secrets are blocked.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name' => array(
						'type'        => 'string',
						'description' => __( 'Transient name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'name' ),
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
			'execute_callback'    => array( __CLASS__, 'delete_transient' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true, true ),
		);
	}

	/**
	 * List cron events.
	 *
	 * @return array
	 */
	private static function list_cron_events_ability(): array {
		return array(
			'label'               => __( 'List Cron Events', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists scheduled WordPress cron events.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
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
								'hook'     => array( 'type' => 'string' ),
								'time'     => array( 'type' => 'integer' ),
								'schedule' => array( 'type' => 'string' ),
								'args'     => array( 'type' => 'array' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_cron_events' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Run cron event.
	 *
	 * @return array
	 */
	private static function run_cron_event_ability(): array {
		return array(
			'label'               => __( 'Run Cron Event', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Runs a scheduled cron event immediately.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'hook' => array(
						'type'        => 'string',
						'description' => __( 'Cron hook name.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'args' => array(
						'type'        => 'array',
						'description' => __( 'Optional hook arguments signature.', 'mpc-clearvibe-wp' ),
						'default'     => array(),
					),
				),
				'required'             => array( 'hook' ),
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
			'execute_callback'    => array( __CLASS__, 'run_cron_event' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false ),
		);
	}

	/**
	 * Flush rewrite rules.
	 *
	 * @return array
	 */
	private static function flush_rewrite_rules_ability(): array {
		return array(
			'label'               => __( 'Flush Rewrite Rules', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Flushes the WordPress rewrite rules.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'hard' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether to perform a hard flush.', 'mpc-clearvibe-wp' ),
						'default'     => true,
					),
				),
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
			'execute_callback'    => array( __CLASS__, 'flush_rewrite_rules' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true, true ),
		);
	}

	/**
	 * List rewrite rules.
	 *
	 * @return array
	 */
	private static function list_rewrite_rules_ability(): array {
		return array(
			'label'               => __( 'List Rewrite Rules', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists the current rewrite rules.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'per_page' => array(
						'type'        => 'integer',
						'description' => __( 'Rules per page.', 'mpc-clearvibe-wp' ),
						'default'     => 50,
						'minimum'     => 1,
					),
					'page'     => array(
						'type'        => 'integer',
						'description' => __( 'Page number.', 'mpc-clearvibe-wp' ),
						'default'     => 1,
						'minimum'     => 1,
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
								'regex'  => array( 'type' => 'string' ),
								'rewrite' => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_rewrite_rules' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * List post types.
	 *
	 * @return array
	 */
	private static function list_post_types_ability(): array {
		return array(
			'label'               => __( 'List Post Types', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists registered post types.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'public' => array(
						'type'        => 'boolean',
						'description' => __( 'Only public post types.', 'mpc-clearvibe-wp' ),
						'default'     => false,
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
								'name'         => array( 'type' => 'string' ),
								'label'        => array( 'type' => 'string' ),
								'public'       => array( 'type' => 'boolean' ),
								'hierarchical' => array( 'type' => 'boolean' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_post_types' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * List taxonomies.
	 *
	 * @return array
	 */
	private static function list_taxonomies_ability(): array {
		return array(
			'label'               => __( 'List Taxonomies', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists registered taxonomies.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_type' => array(
						'type'        => 'string',
						'description' => __( 'Filter taxonomies associated with a post type.', 'mpc-clearvibe-wp' ),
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
								'name'         => array( 'type' => 'string' ),
								'label'        => array( 'type' => 'string' ),
								'hierarchical' => array( 'type' => 'boolean' ),
								'public'       => array( 'type' => 'boolean' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_taxonomies' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create post type ability.
	 *
	 * @return array
	 */
	private static function create_post_type_ability(): array {
		return array(
			'label'               => __( 'Create Post Type', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Registers a custom post type. The definition is stored and re-applied on every request.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_type'   => array(
						'type'        => 'string',
						'description' => __( 'Post type slug. Max 20 characters.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
						'maxLength'   => 20,
					),
					'label'       => array(
						'type'        => 'string',
						'description' => __( 'Plural label for the post type.', 'mpc-clearvibe-wp' ),
					),
					'singular_label' => array(
						'type'        => 'string',
						'description' => __( 'Singular label.', 'mpc-clearvibe-wp' ),
					),
					'labels'      => array(
						'type'        => 'object',
						'description' => __( 'Labels array, e.g. add_new, edit, all_items, etc.', 'mpc-clearvibe-wp' ),
					),
					'description' => array(
						'type'        => 'string',
						'description' => __( 'Post type description.', 'mpc-clearvibe-wp' ),
					),
					'public'      => array(
						'type'        => 'boolean',
						'description' => __( 'Whether the post type is public.', 'mpc-clearvibe-wp' ),
						'default'     => true,
					),
					'hierarchical' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether the post type is hierarchical (like pages).', 'mpc-clearvibe-wp' ),
						'default'     => false,
					),
					'has_archive' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether the post type has an archive page.', 'mpc-clearvibe-wp' ),
						'default'     => false,
					),
					'show_ui'     => array(
						'type'        => 'boolean',
						'description' => __( 'Whether to show a UI in the admin.', 'mpc-clearvibe-wp' ),
						'default'     => true,
					),
					'show_in_rest' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether to expose the post type in the REST API.', 'mpc-clearvibe-wp' ),
						'default'     => true,
					),
					'show_in_menu' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether to show in the admin menu.', 'mpc-clearvibe-wp' ),
						'default'     => true,
					),
					'menu_position' => array(
						'type'        => 'integer',
						'description' => __( 'Position in the admin menu.', 'mpc-clearvibe-wp' ),
					),
					'menu_icon'   => array(
						'type'        => 'string',
						'description' => __( 'Dashicon name or data URI for the menu icon.', 'mpc-clearvibe-wp' ),
					),
					'supports'    => array(
						'type'        => 'array',
						'items'       => array( 'type' => 'string' ),
						'description' => __( 'Core features the post type supports, e.g. title, editor, thumbnail, excerpt, custom-fields, comments.', 'mpc-clearvibe-wp' ),
					),
					'taxonomies'  => array(
						'type'        => 'array',
						'items'       => array( 'type' => 'string' ),
						'description' => __( 'Taxonomy slugs to associate with this post type.', 'mpc-clearvibe-wp' ),
					),
					'rewrite'     => array(
						'description' => __( 'Rewrite rules. Boolean or array with slug, with_front, feeds, pages.', 'mpc-clearvibe-wp' ),
						'anyOf'       => array(
							array( 'type' => 'boolean' ),
							array( 'type' => 'object' ),
						),
					),
					'capability_type' => array(
						'type'        => 'string',
						'description' => __( 'Capability type to use for this post type, e.g. post or page.', 'mpc-clearvibe-wp' ),
						'default'     => 'post',
					),
				),
				'required'             => array( 'post_type' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'post_type' => array( 'type' => 'string' ),
					'message'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'create_post_type' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete post type ability.
	 *
	 * @return array
	 */
	private static function delete_post_type_ability(): array {
		return array(
			'label'               => __( 'Delete Post Type', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a custom post type created by this plugin. Posts of this type are not deleted.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_type' => array(
						'type'        => 'string',
						'description' => __( 'Post type slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'post_type' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'post_type' => array( 'type' => 'string' ),
					'message'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'delete_post_type' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Execute get transient.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_transient( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$name  = isset( $input['name'] ) && is_string( $input['name'] ) ? trim( $input['name'] ) : '';

		if ( '' === $name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_transient', __( 'Transient name is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! MPC_ClearVibe_WP_Security::is_transient_safe( $name ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_transient_blocked', __( 'This transient cannot be accessed.', 'mpc-clearvibe-wp' ) );
		}

		$value = get_transient( $name );

		return array(
			'success' => true,
			'name'    => $name,
			'value'   => $value,
			'found'   => false !== $value,
		);
	}

	/**
	 * Execute ability timings.
	 *
	 * @return array
	 */
	public static function ability_timings(): array {
		$timings = array();

		// Use the new observability class if available.
		if ( class_exists( 'MPC_ClearVibe_WP_Observability' ) ) {
			$timings = MPC_ClearVibe_WP_Observability::get_ability_log();
		} else {
			$timings = get_option( MPC_ClearVibe_WP_Audit::TIMINGS_OPTION, array() );
		}

		return array(
			'success' => true,
			'timings' => is_array( $timings ) ? $timings : array(),
		);
	}

	/**
	 * Execute debug log.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function debug_log( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$lines = isset( $input['lines'] ) ? (int) $input['lines'] : 50;

		$log_path = self::debug_log_path();
		if ( is_wp_error( $log_path ) ) {
			return $log_path;
		}

		$tail = self::tail_file( $log_path, $lines );
		if ( is_wp_error( $tail ) ) {
			return $tail;
		}

		$redacted = array_map( array( __CLASS__, 'redact_line' ), $tail );

		return array(
			'success' => true,
			'lines'   => array_values( $redacted ),
		);
	}

	/**
	 * Resolve the debug log path. Only files inside wp-content are allowed.
	 *
	 * @return string|\WP_Error
	 */
	private static function debug_log_path() {
		$configured = WP_CONTENT_DIR . '/debug.log';
		if ( defined( 'WP_DEBUG_LOG' ) && is_string( WP_DEBUG_LOG ) && '' !== WP_DEBUG_LOG ) {
			$flag = strtolower( WP_DEBUG_LOG );
			if ( ! in_array( $flag, array( '1', 'true', 'yes', 'on' ), true ) ) {
				$configured = WP_DEBUG_LOG;
			}
		}

		$real = realpath( $configured );
		if ( false === $real || ! is_file( $real ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_no_debug_log', __( 'Debug log not found.', 'mpc-clearvibe-wp' ) );
		}

		$content = realpath( WP_CONTENT_DIR );
		if ( false === $content ) {
			return new \WP_Error( 'mpc_clearvibe_wp_no_debug_log', __( 'Debug log not found.', 'mpc-clearvibe-wp' ) );
		}

		$real_n    = wp_normalize_path( $real );
		$content_n = wp_normalize_path( $content );
		if ( $real_n !== $content_n && ! str_starts_with( $real_n, $content_n . '/' ) ) {
			return new \WP_Error(
				'mpc_clearvibe_wp_debug_log_blocked',
				__( 'The debug log is outside wp-content and cannot be read.', 'mpc-clearvibe-wp' )
			);
		}

		return $real;
	}

	/**
	 * Read the last N lines of a file without loading it entirely.
	 *
	 * @param string $path  File path.
	 * @param int    $lines Number of lines.
	 * @return array<int, string>|\WP_Error
	 */
	private static function tail_file( string $path, int $lines ) {
		$handle = fopen( $path, 'rb' );
		if ( false === $handle ) {
			return new \WP_Error( 'mpc_clearvibe_wp_read_failed', __( 'Could not read debug log.', 'mpc-clearvibe-wp' ) );
		}

		$buffer     = '';
		$chunk_size = 4096;
		$found      = 0;

		fseek( $handle, 0, SEEK_END );
		$position = ftell( $handle );
		if ( false === $position ) {
			fclose( $handle );
			return new \WP_Error( 'mpc_clearvibe_wp_read_failed', __( 'Could not read debug log.', 'mpc-clearvibe-wp' ) );
		}

		while ( $position > 0 && $found <= $lines ) {
			$read     = min( $chunk_size, $position );
			$position -= $read;
			fseek( $handle, $position );
			$chunk    = fread( $handle, $read );
			if ( false === $chunk ) {
				break;
			}
			$buffer = $chunk . $buffer;
			$found  = substr_count( $buffer, "\n" );
		}

		fclose( $handle );

		$all = preg_split( "/\r\n|\n|\r/", $buffer );
		$all = is_array( $all ) ? array_values( array_filter( $all, 'strlen' ) ) : array();

		return array_slice( $all, -$lines );
	}

	/**
	 * Redact a log line.
	 *
	 * @param string $line Log line.
	 * @return string
	 */
	private static function redact_line( string $line ): string {
		$patterns = array(
			'/(password|passwd|pass|secret|token|salt|credential|authorization|api[_-]?key|access[_-]?key)s?\s*[:=]\s*\S+/i',
			'/\b(Bearer|Basic)\s+[A-Za-z0-9\-\._~\+\/]+=*/i',
			'/\b(?:sk|pk|ghp|gho|github_pat|glpat|xox[baprs])-[A-Za-z0-9\-_]{8,}/i',
			'/(mysql|postgres|mongodb):\/\/\S+/i',
			'/\b[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}\b/',
		);
		$replaces = array(
			'$1: ***',
			'$1 ***',
			'***',
			'$1://***',
			'***@***',
		);
		$redacted = preg_replace( $patterns, $replaces, $line );
		return is_string( $redacted ) ? $redacted : $line;
	}

	/**
	 * Execute debug status.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function debug_status( $input = null ): array {
		unset( $input );

		$enabled = defined( 'WP_DEBUG' ) && WP_DEBUG;
		$log     = defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG;

		return array(
			'success' => true,
			'enabled' => (bool) $enabled,
			'log'     => (bool) $log,
			'message' => __( 'Debug flags are read-only. Set WP_DEBUG in wp-config.php to change them.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute set transient.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function set_transient( $input = null ): array|\WP_Error {
		$input      = is_array( $input ) ? $input : array();
		$name       = isset( $input['name'] ) && is_string( $input['name'] ) ? trim( $input['name'] ) : '';
		$value      = $input['value'] ?? null;
		$expiration = isset( $input['expiration'] ) ? (int) $input['expiration'] : 0;

		if ( '' === $name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_transient', __( 'Transient name is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! MPC_ClearVibe_WP_Security::is_transient_safe( $name ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_transient_blocked', __( 'This transient cannot be updated.', 'mpc-clearvibe-wp' ) );
		}

		set_transient( $name, $value, $expiration );

		return array(
			'success' => true,
			'message' => __( 'Transient set.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete transient.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_transient( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$name  = isset( $input['name'] ) && is_string( $input['name'] ) ? trim( $input['name'] ) : '';

		if ( '' === $name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_transient', __( 'Transient name is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! MPC_ClearVibe_WP_Security::is_transient_safe( $name ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_transient_blocked', __( 'This transient cannot be deleted.', 'mpc-clearvibe-wp' ) );
		}

		delete_transient( $name );

		return array(
			'success' => true,
			'message' => __( 'Transient deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute list cron events.
	 *
	 * @return array
	 */
	public static function list_cron_events(): array {
		$crons = _get_cron_array();
		if ( ! is_array( $crons ) ) {
			$crons = array();
		}

		$items = array();
		foreach ( $crons as $timestamp => $hooks ) {
			foreach ( $hooks as $hook => $args_list ) {
				foreach ( $args_list as $event ) {
					$schedule = $event['schedule'] ?? '';
					if ( ! is_string( $schedule ) ) {
						$schedule = '';
					}
					$items[] = array(
						'hook'     => $hook,
						'time'     => (int) $timestamp,
						'schedule' => $schedule,
						'args'     => is_array( $event['args'] ?? null ) ? $event['args'] : array(),
					);
				}
			}
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute run cron event.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function run_cron_event( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$hook  = $input['hook'] ?? '';
		$args  = $input['args'] ?? array();

		if ( ! $hook ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_hook', __( 'Hook name is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! function_exists( 'spawn_cron' ) ) {
			require_once ABSPATH . 'wp-includes/cron.php';
		}

		$scheduled = wp_next_scheduled( $hook, $args );
		if ( false === $scheduled ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_scheduled', __( 'Event is not scheduled.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! defined( 'WP_CRON_LOCK_TIMEOUT' ) ) {
			define( 'WP_CRON_LOCK_TIMEOUT', 10 * MINUTE_IN_SECONDS );
		}

		$lock = get_transient( 'doing_cron' );
		if ( $lock && ( $lock + WP_CRON_LOCK_TIMEOUT ) > time() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_cron_locked', __( 'WordPress cron is already running. Try again later.', 'mpc-clearvibe-wp' ) );
		}

		$doing_cron = sprintf( '%.22F', microtime( true ) );
		set_transient( 'doing_cron', $doing_cron );

		try {
			do_action_ref_array( $hook, is_array( $args ) ? $args : array() );
		} finally {
			if ( get_transient( 'doing_cron' ) === $doing_cron ) {
				delete_transient( 'doing_cron' );
			}
		}

		return array(
			'success' => true,
			'message' => __( 'Cron event ran.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute flush rewrite rules.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function flush_rewrite_rules( $input = null ): array {
		$input = is_array( $input ) ? $input : array();
		$hard  = ! isset( $input['hard'] ) || false !== $input['hard'];

		flush_rewrite_rules( $hard );

		return array(
			'success' => true,
			'message' => __( 'Rewrite rules flushed.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute list rewrite rules.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_rewrite_rules( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 50;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;

		global $wp_rewrite;
		if ( ! is_object( $wp_rewrite ) || empty( $wp_rewrite->rules ) ) {
			return array(
				'success' => true,
				'total'   => 0,
				'items'   => array(),
			);
		}

		$rules = $wp_rewrite->rules;
		$total = count( $rules );
		$slice = array_slice( $rules, ( $page - 1 ) * $per_page, $per_page, true );

		$items = array();
		foreach ( $slice as $regex => $rewrite ) {
			$items[] = array(
				'regex'   => $regex,
				'rewrite' => $rewrite,
			);
		}

		return array(
			'success' => true,
			'total'   => $total,
			'items'   => $items,
		);
	}

	/**
	 * Execute list post types.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_post_types( $input = null ): array {
		$input = is_array( $input ) ? $input : array();
		$args  = array();

		if ( ! empty( $input['public'] ) ) {
			$args['public'] = true;
		}

		$post_types = get_post_types( $args, 'objects' );
		$items      = array();

		foreach ( $post_types as $post_type ) {
			$items[] = array(
				'name'         => $post_type->name,
				'label'        => $post_type->label,
				'public'       => (bool) $post_type->public,
				'hierarchical' => (bool) $post_type->hierarchical,
			);
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute list taxonomies.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_taxonomies( $input = null ): array {
		$input     = is_array( $input ) ? $input : array();
		$post_type = $input['post_type'] ?? '';

		$args = array(
			'public' => true,
		);

		if ( $post_type ) {
			$args['object_type'] = array( $post_type );
		}

		$taxonomies = get_taxonomies( $args, 'objects' );
		$items      = array();

		foreach ( $taxonomies as $tax ) {
			$items[] = array(
				'name'         => $tax->name,
				'label'        => $tax->label,
				'hierarchical' => (bool) $tax->hierarchical,
				'public'       => (bool) $tax->public,
			);
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute create post type.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_post_type( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$post_type = isset( $input['post_type'] ) ? sanitize_key( $input['post_type'] ) : '';

		if ( '' === $post_type || strlen( $post_type ) > 20 ) {
			return MPC_ClearVibe_WP_Security::error( 'mpc_clearvibe_wp_invalid_post_type', __( 'Invalid post type slug. Max 20 characters.', 'mpc-clearvibe-wp' ), 'validation', true, 400 );
		}

		if ( post_type_exists( $post_type ) ) {
			return MPC_ClearVibe_WP_Security::error( 'mpc_clearvibe_wp_post_type_exists', __( 'Post type already exists.', 'mpc-clearvibe-wp' ), 'conflict', false, 409 );
		}

		$plural_label   = isset( $input['label'] ) ? sanitize_text_field( $input['label'] ) : $post_type;
		$singular_label = isset( $input['singular_label'] ) ? sanitize_text_field( $input['singular_label'] ) : $plural_label;

		$args = array(
			'labels'        => array(
				'name'          => $plural_label,
				'singular_name' => $singular_label,
			),
			'public'        => ! isset( $input['public'] ) || $input['public'],
			'hierarchical'  => ! empty( $input['hierarchical'] ),
			'has_archive'   => ! empty( $input['has_archive'] ),
			'show_ui'       => ! isset( $input['show_ui'] ) || $input['show_ui'],
			'show_in_rest'  => ! isset( $input['show_in_rest'] ) || $input['show_in_rest'],
			'show_in_menu'  => ! isset( $input['show_in_menu'] ) || $input['show_in_menu'],
		);

		if ( isset( $input['labels'] ) && is_array( $input['labels'] ) ) {
			foreach ( $input['labels'] as $key => $value ) {
				$args['labels'][ sanitize_key( $key ) ] = sanitize_text_field( $value );
			}
		}

		if ( isset( $input['description'] ) ) {
			$args['description'] = sanitize_text_field( $input['description'] );
		}

		if ( isset( $input['menu_position'] ) ) {
			$args['menu_position'] = (int) $input['menu_position'];
		}

		if ( isset( $input['menu_icon'] ) ) {
			$args['menu_icon'] = sanitize_text_field( $input['menu_icon'] );
		}

		if ( isset( $input['capability_type'] ) ) {
			$args['capability_type'] = sanitize_key( $input['capability_type'] );
		}

		if ( isset( $input['supports'] ) && is_array( $input['supports'] ) ) {
			$args['supports'] = array_values( array_filter( array_map( 'sanitize_key', $input['supports'] ) ) );
		} else {
			$args['supports'] = array( 'title', 'editor' );
		}

		if ( isset( $input['rewrite'] ) ) {
			$args['rewrite'] = $input['rewrite'];
		} else {
			$args['rewrite'] = array( 'slug' => $post_type );
		}

		// Taxonomies are registered after the post type exists, not passed to register_post_type.
		$taxonomies = isset( $input['taxonomies'] ) && is_array( $input['taxonomies'] )
			? array_values( array_filter( array_map( 'sanitize_key', $input['taxonomies'] ) ) )
			: array();

		register_post_type( $post_type, $args );

		// Associate taxonomies.
		foreach ( $taxonomies as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				register_taxonomy_for_object_type( $taxonomy, $post_type );
			}
		}

		// Persist for re-registration on future requests.
		$stored            = get_option( self::CPT_OPTION, array() );
		$stored            = is_array( $stored ) ? $stored : array();
		$stored[ $post_type ] = array_merge( $args, array( 'taxonomies' => $taxonomies ) );
		update_option( self::CPT_OPTION, $stored, false );

		return array(
			'success'   => true,
			'post_type' => $post_type,
			'message'   => __( 'Post type created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete post type.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_post_type( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$post_type = isset( $input['post_type'] ) ? sanitize_key( $input['post_type'] ) : '';

		if ( '' === $post_type ) {
			return MPC_ClearVibe_WP_Security::error( 'mpc_clearvibe_wp_missing_post_type', __( 'Post type slug is required.', 'mpc-clearvibe-wp' ), 'validation', true, 400 );
		}

		$stored = get_option( self::CPT_OPTION, array() );
		if ( ! is_array( $stored ) || ! isset( $stored[ $post_type ] ) ) {
			return MPC_ClearVibe_WP_Security::error( 'mpc_clearvibe_wp_not_managed', __( 'This post type was not created by this plugin.', 'mpc-clearvibe-wp' ), 'not_found', false, 404 );
		}

		if ( post_type_exists( $post_type ) ) {
			unregister_post_type( $post_type );
		}

		unset( $stored[ $post_type ] );
		update_option( self::CPT_OPTION, $stored, false );

		return array(
			'success'   => true,
			'post_type' => $post_type,
			'message'   => __( 'Post type deleted. Posts of this type are not removed.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Flush object cache ability.
	 *
	 * @return array
	 */
	private static function flush_cache_ability(): array {
		return array(
			'label'               => __( 'Flush Object Cache', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Flushes the WordPress object cache.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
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
			'execute_callback'    => array( __CLASS__, 'flush_cache' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * List database tables ability.
	 *
	 * @return array
	 */
	private static function list_database_tables_ability(): array {
		return array(
			'label'               => __( 'List Database Tables', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists WordPress database tables with row counts and sizes.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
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
								'name'   => array( 'type' => 'string' ),
								'rows'   => array( 'type' => 'integer' ),
								'size'   => array( 'type' => 'integer' ),
								'engine' => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_database_tables' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Optimize database tables ability.
	 *
	 * @return array
	 */
	private static function optimize_database_ability(): array {
		return array(
			'label'               => __( 'Optimize Database Tables', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Runs OPTIMIZE TABLE on all WordPress tables. MyISAM only; InnoDB tables are reported but not optimized.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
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
								'name'   => array( 'type' => 'string' ),
								'result' => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'optimize_database' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * List languages ability.
	 *
	 * @return array
	 */
	private static function list_languages_ability(): array {
		return array(
			'label'               => __( 'List Languages', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists installed languages and available language packs.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'installed' => array( 'type' => 'array' ),
					'available' => array( 'type' => 'array' ),
					'current'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_languages' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Install language ability.
	 *
	 * @return array
	 */
	private static function install_language_ability(): array {
		return array(
			'label'               => __( 'Install Language', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Downloads and installs a language pack for the current site.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'locale' => array(
						'type'        => 'string',
						'description' => __( 'Language code, e.g. pl_PL, de_DE.', 'mpc-clearvibe-wp' ),
						'minLength'   => 2,
					),
				),
				'required'             => array( 'locale' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'locale'  => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'install_language' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'install_languages' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Update translations ability.
	 *
	 * @return array
	 */
	private static function update_translations_ability(): array {
		return array(
			'label'               => __( 'Update Translations', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Downloads updated translation files for WordPress, plugins and themes.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'updated' => array( 'type' => 'integer' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'update_translations' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'install_languages' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Check updates ability.
	 *
	 * @return array
	 */
	private static function check_updates_ability(): array {
		return array(
			'label'               => __( 'Check Updates', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Checks for WordPress core, plugin and theme updates.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'core'    => array( 'type' => 'object' ),
					'plugins' => array( 'type' => 'array' ),
					'themes'  => array( 'type' => 'array' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'check_updates' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'update_core' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Maintenance mode ability.
	 *
	 * @return array
	 */
	private static function maintenance_mode_ability(): array {
		return array(
			'label'               => __( 'Maintenance Mode', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Enables or disables WordPress maintenance mode (.maintenance file).', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'enabled' => array(
						'type'        => 'boolean',
						'description' => __( 'Enable or disable maintenance mode.', 'mpc-clearvibe-wp' ),
					),
					'message' => array(
						'type'        => 'string',
						'description' => __( 'Optional custom maintenance message.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'enabled' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'enabled'  => array( 'type' => 'boolean' ),
					'file'     => array( 'type' => 'string' ),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'maintenance_mode' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true, true ),
		);
	}

	/**
	 * Server info ability.
	 *
	 * @return array
	 */
	private static function server_info_ability(): array {
		return array(
			'label'               => __( 'Server Info', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns server and PHP environment information.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'info'    => array( 'type' => 'object' ),
				),
				'required'   => array( 'success', 'info' ),
			),
			'execute_callback'    => array( __CLASS__, 'server_info' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Execute flush object cache.
	 *
	 * @return array
	 */
	public static function flush_cache(): array {
		$result = wp_cache_flush();

		return array(
			'success' => true,
			'message' => $result
				? __( 'Object cache flushed.', 'mpc-clearvibe-wp' )
				: __( 'Object cache flush returned false. The cache may not be available.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute list database tables.
	 *
	 * @return array|\WP_Error
	 */
	public static function list_database_tables(): array|\WP_Error {
		global $wpdb;

		if ( ! $wpdb || ! $wpdb->dbh ) {
			return new \WP_Error( 'mpc_clearvibe_wp_no_db', __( 'Database connection is not available.', 'mpc-clearvibe-wp' ) );
		}

		$tables = $wpdb->get_col( 'SHOW TABLES' );
		$items  = array();

		foreach ( $tables as $table ) {
			$status = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $table ) );
			$items[] = array(
				'name'   => $table,
				'rows'   => $status ? (int) $status->Rows : 0,
				'size'   => $status ? (int) ( $status->Data_length + $status->Index_length ) : 0,
				'engine' => $status ? $status->Engine : '',
			);
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute optimize database tables.
	 *
	 * @return array|\WP_Error
	 */
	public static function optimize_database(): array|\WP_Error {
		global $wpdb;

		if ( ! $wpdb || ! $wpdb->dbh ) {
			return new \WP_Error( 'mpc_clearvibe_wp_no_db', __( 'Database connection is not available.', 'mpc-clearvibe-wp' ) );
		}

		$tables = $wpdb->get_col( 'SHOW TABLES' );
		$items  = array();

		foreach ( $tables as $table ) {
			$status = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $table ) );
			if ( ! $status || 'MyISAM' !== $status->Engine ) {
				$items[] = array(
					'name'   => $table,
					'result' => $status ? 'skipped (engine: ' . $status->Engine . ')' : 'skipped',
				);
				continue;
			}

			$result = $wpdb->query( $wpdb->prepare( 'OPTIMIZE TABLE %i', $table ) );
			$items[] = array(
				'name'   => $table,
				'result' => false === $result ? 'failed' : 'optimized',
			);
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute list languages.
	 *
	 * @return array
	 */
	public static function list_languages(): array {
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';

		$installed = wp_get_installed_translations( 'core' );
		$installed = is_array( $installed ) ? $installed : array();
		$installed = array_keys( $installed );

		$available = wp_get_available_translations();
		$available = is_array( $available ) ? $available : array();
		$available = array_keys( $available );

		$current = determine_locale();
		if ( ! $current ) {
			$current = get_locale();
		}

		return array(
			'success'   => true,
			'installed' => array_values( $installed ),
			'available' => array_values( $available ),
			'current'   => $current,
		);
	}

	/**
	 * Execute install language.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function install_language( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$locale = isset( $input['locale'] ) ? sanitize_text_field( $input['locale'] ) : '';

		if ( '' === $locale ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_locale', __( 'Language code is required.', 'mpc-clearvibe-wp' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/translation-install.php';

		if ( ! wp_can_install_language_pack() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_install_disabled', __( 'Language pack installation is disabled on this site.', 'mpc-clearvibe-wp' ) );
		}

		$result = wp_download_language_pack( $locale );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_install_failed', __( 'Failed to install the language pack.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'locale'  => $result,
			'message' => __( 'Language pack installed.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute update translations.
	 *
	 * @return array|\WP_Error
	 */
	public static function update_translations(): array|\WP_Error {
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';
		require_once ABSPATH . 'wp-admin/includes/update.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		if ( ! class_exists( 'Language_Pack_Upgrader' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_unsupported', __( 'Language pack upgrades are not supported.', 'mpc-clearvibe-wp' ) );
		}

		$updates = wp_get_translation_updates();
		if ( ! is_array( $updates ) || empty( $updates ) ) {
			return array(
				'success' => true,
				'updated' => 0,
				'message' => __( 'No translation updates available.', 'mpc-clearvibe-wp' ),
			);
		}

		$skin     = new \Automatic_Upgrader_Skin();
		$upgrader = new \Language_Pack_Upgrader( $skin );
		$result   = $upgrader->bulk_upgrade( $updates );

		$count = 0;
		if ( is_array( $result ) ) {
			foreach ( $result as $item ) {
				if ( true === $item ) {
					$count++;
				}
			}
		}

		return array(
			'success' => true,
			'updated' => $count,
			'message' => sprintf(
				/* translators: %d: number of translation updates applied. */
				__( 'Applied %d translation updates.', 'mpc-clearvibe-wp' ),
				$count
			),
		);
	}

	/**
	 * Execute check updates.
	 *
	 * @return array
	 */
	public static function check_updates(): array {
		require_once ABSPATH . 'wp-admin/includes/update.php';

		$current = wp_get_current_user();
		$locale  = determine_locale();
		if ( ! $locale ) {
			$locale = get_locale();
		}

		$from_api = wp_get_update_data();
		$core     = array();
		$plugins  = array();
		$themes   = array();

		if ( isset( $from_api->counts['wordpress'] ) ) {
			$core['current'] = $from_api->counts['wordpress']['current'] ?? '';
			$core['latest']  = $from_api->counts['wordpress']['latest'] ?? '';
		}

		$plugin_updates = get_plugin_updates();
		foreach ( $plugin_updates as $file => $data ) {
			$plugins[] = array(
				'plugin'  => $file,
				'version' => $data->update->new_version ?? '',
			);
		}

		$theme_updates = get_theme_updates();
		foreach ( $theme_updates as $stylesheet => $data ) {
			$themes[] = array(
				'theme'   => $stylesheet,
				'version' => $data->update['new_version'] ?? '',
			);
		}

		return array(
			'success' => true,
			'core'    => $core,
			'plugins' => $plugins,
			'themes'  => $themes,
			'message' => __( 'Update check completed.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute maintenance mode.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function maintenance_mode( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$enabled = ! empty( $input['enabled'] );
		$message = isset( $input['message'] ) ? sanitize_text_field( $input['message'] ) : '';
		$file    = ABSPATH . '.maintenance';

		if ( $enabled ) {
			$content = sprintf(
				"<?php\n\$upgrading = %d;\n",
				time()
			);

			if ( $message ) {
				$content .= sprintf(
					"if ( ! function_exists( 'wp_maintenance_message' ) ) {\n\tfunction wp_maintenance_message() {\n\t\treturn %s;\n\t}\n}\n",
					var_export( $message, true )
				);
			}

			if ( false === file_put_contents( $file, $content ) ) {
				return new \WP_Error( 'mpc_clearvibe_wp_write_failed', __( 'Could not write maintenance file.', 'mpc-clearvibe-wp' ) );
			}
		} else {
			if ( file_exists( $file ) && false === wp_delete_file( $file ) ) {
				return new \WP_Error( 'mpc_clearvibe_wp_delete_failed', __( 'Could not remove maintenance file.', 'mpc-clearvibe-wp' ) );
			}
		}

		return array(
			'success' => true,
			'enabled' => $enabled,
			'file'    => $file,
			'message' => $enabled
				? __( 'Maintenance mode enabled.', 'mpc-clearvibe-wp' )
				: __( 'Maintenance mode disabled.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute server info.
	 *
	 * @return array
	 */
	public static function server_info(): array {
		global $wpdb;

		$info = array(
			'php_version'        => phpversion(),
			'php_sapi'           => php_sapi_name(),
			'mysql_version'      => $wpdb ? $wpdb->db_version() : '',
			'wp_version'         => get_bloginfo( 'version' ),
			'os'                 => PHP_OS,
			'server_software'    => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '',
			'memory_limit'       => ini_get( 'memory_limit' ),
			'max_execution_time' => ini_get( 'max_execution_time' ),
			'upload_max_filesize' => ini_get( 'upload_max_filesize' ),
			'post_max_size'      => ini_get( 'post_max_size' ),
			'max_input_vars'     => ini_get( 'max_input_vars' ),
			'allow_url_fopen'    => ini_get( 'allow_url_fopen' ) ? true : false,
			'extensions'         => get_loaded_extensions(),
			'db_name'            => defined( 'DB_NAME' ) ? DB_NAME : '',
			'db_host'            => defined( 'DB_HOST' ) ? DB_HOST : '',
			'db_charset'         => defined( 'DB_CHARSET' ) ? DB_CHARSET : '',
			'wp_content_dir'     => WP_CONTENT_DIR,
			'abspath'            => ABSPATH,
			'wp_debug'           => defined( 'WP_DEBUG' ) && WP_DEBUG,
			'wp_debug_log'       => defined( 'WP_DEBUG_LOG' ) ? WP_DEBUG_LOG : false,
			'wp_environment_type' => function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production',
			'multisite'          => is_multisite(),
			'https'              => is_ssl(),
			'timezone'           => wp_timezone_string(),
			'curl_version'       => function_exists( 'curl_version' ) ? curl_version()['version'] : '',
			'openssl'            => extension_loaded( 'openssl' ),
			'imagick'            => extension_loaded( 'imagick' ),
			'gd'                 => extension_loaded( 'gd' ),
		);

		return array(
			'success' => true,
			'info'    => $info,
		);
	}

	/* ============================================================
	 * Database, core update, and cache abilities
	 * ============================================================ */

	/**
	 * Tables whose contents must never be read or written through db-query.
	 *
	 * @return array<int, string>
	 */
	private static function protected_tables(): array {
		global $wpdb;
		// users/usermeta/sitemeta are network-global in multisite (base
		// prefix); options exist per site. Cover both.
		$tables = array(
			$wpdb->base_prefix . 'users',
			$wpdb->base_prefix . 'usermeta',
			$wpdb->base_prefix . 'sitemeta',
			$wpdb->prefix . 'options',
		);

		if ( function_exists( 'is_multisite' ) && is_multisite() && function_exists( 'get_sites' ) ) {
			foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
				$tables[] = $wpdb->get_blog_prefix( (int) $site_id ) . 'options';
			}
		}

		return array_values( array_unique( $tables ) );
	}

	/**
	 * SQL keywords that modify data — rejected by db-query (read-only).
	 *
	 * @return array<int, string>
	 */
	private static function forbidden_query_keywords(): array {
		return array(
			'INSERT', 'UPDATE', 'DELETE', 'DROP', 'ALTER', 'TRUNCATE',
			'CREATE', 'GRANT', 'REVOKE', 'REPLACE', 'RENAME',
			// File system access and locking/delay constructs.
			'OUTFILE', 'DUMPFILE', 'LOAD_FILE', 'LOAD DATA',
			'FOR UPDATE', 'LOCK IN SHARE MODE', 'LOCK TABLES',
			'SLEEP', 'BENCHMARK',
		);
	}

	/**
	 * Database query ability (read-only).
	 *
	 * @return array
	 */
	private static function db_query_ability(): array {
		return array(
			'label'               => __( 'Database Query', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Runs a read-only SQL query against the WordPress database. Protected tables (users, usermeta, options) are blocked. DDL and DML statements are rejected.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'query'    => array(
						'type'        => 'string',
						'description' => __( 'SQL query. Must start with SELECT or SHOW.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'per_page' => array(
						'type'        => 'integer',
						'description' => __( 'Maximum rows to return.', 'mpc-clearvibe-wp' ),
						'default'     => 100,
						'minimum'     => 1,
						'maximum'     => 1000,
					),
				),
				'required'             => array( 'query' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'rows'    => array( 'type' => 'integer' ),
					'items'   => array( 'type' => 'array' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'db_query' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Search-replace ability.
	 *
	 * @return array
	 */
	private static function search_replace_ability(): array {
		return array(
			'label'               => __( 'Search and Replace', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Runs a serialized-data-aware search-and-replace across database tables. Use dry_run to preview changes before writing.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'find'      => array(
						'type'        => 'string',
						'description' => __( 'String to find.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'replace'   => array(
						'type'        => 'string',
						'description' => __( 'Replacement string.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
					'tables' => array(
						'type'        => 'array',
						'description' => __( 'Table names to search. Omit for all non-protected tables.', 'mpc-clearvibe-wp' ),
						'items'       => array( 'type' => 'string' ),
						'default'     => array(),
					),
					'dry_run'   => array(
						'type'        => 'boolean',
						'description' => __( 'If true, preview changes without writing to the database.', 'mpc-clearvibe-wp' ),
						'default'     => true,
					),
				),
				'required'             => array( 'find' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'dry_run'   => array( 'type' => 'boolean' ),
					'replacements' => array( 'type' => 'integer' ),
					'tables'    => array( 'type' => 'array' ),
					'message'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'search_replace' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Update WordPress core ability.
	 *
	 * @return array
	 */
	private static function update_core_ability(): array {
		return array(
			'label'               => __( 'Update WordPress Core', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates WordPress core to the latest version. Requires DISALLOW_FILE_MODS to be false.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'locale' => array(
						'type'        => 'string',
						'description' => __( 'Locale for the update, e.g. en_US.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'version'  => array( 'type' => 'string' ),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'update_core' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'update_core' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Update WordPress database ability.
	 *
	 * @return array
	 */
	private static function update_db_ability(): array {
		return array(
			'label'               => __( 'Update Database', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Runs the WordPress database upgrade procedure (wp_upgrade).', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'update_db' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'update_core' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Verify core checksums ability.
	 *
	 * @return array
	 */
	private static function verify_checksums_ability(): array {
		return array(
			'label'               => __( 'Verify Core Checksums', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Verifies WordPress core file integrity against the official checksums.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'  => array( 'type' => 'boolean' ),
					'version'  => array( 'type' => 'string' ),
					'modified' => array( 'type' => 'array' ),
					'missing'  => array( 'type' => 'array' ),
					'message'  => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'verify_checksums' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Set permalink structure ability.
	 *
	 * @return array
	 */
	private static function set_permalink_structure_ability(): array {
		return array(
			'label'               => __( 'Set Permalink Structure', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Sets the permalink structure and flushes rewrite rules.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'structure' => array(
						'type'        => 'string',
						'description' => __( 'Permalink structure, e.g. "/%postname%/".', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'structure' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'structure' => array( 'type' => 'string' ),
					'message'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'set_permalink_structure' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true, true ),
		);
	}

	/**
	 * Cache type ability.
	 *
	 * @return array
	 */
	private static function cache_type_ability(): array {
		return array(
			'label'               => __( 'Cache Type', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Detects the active object cache backend and reports whether external page-cache plugins are present.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'         => array( 'type' => 'boolean' ),
					'object_cache'    => array( 'type' => 'string' ),
					'external'        => array( 'type' => 'boolean' ),
					'page_cache'      => array( 'type' => 'array' ),
					'message'         => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'cache_type' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get config ability.
	 *
	 * @return array
	 */
	private static function get_config_ability(): array {
		return array(
			'label'               => __( 'Get Config Constants', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns selected wp-config.php constant values. Secret and credential constants are redacted.', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'constant' => array(
						'type'        => 'string',
						'description' => __( 'Specific constant name. Omit to list all safe constants.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'constants' => array( 'type' => 'object' ),
					'message'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_config' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Purge cache plugin ability.
	 *
	 * @return array
	 */
	private static function purge_cache_plugin_ability(): array {
		return array(
			'label'               => __( 'Purge Cache Plugin', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Purges the cache of a detected third-party caching plugin (LiteSpeed, WP Rocket, SG Optimizer, W3 Total Cache, Super Cache, Breeze, Elementor CSS).', 'mpc-clearvibe-wp' ),
			'category'            => 'system',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'plugin' => array(
						'type'        => 'string',
						'description' => __( 'Cache plugin slug to purge. Omit to auto-detect and purge the first available.', 'mpc-clearvibe-wp' ),
						'default'     => '',
						'enum'        => array( '', 'litespeed', 'wp-rocket', 'sg-optimizer', 'w3-total-cache', 'wp-super-cache', 'breeze', 'elementor' ),
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'plugin' => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'purge_cache_plugin' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Execute database query (read-only).
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function db_query( $input = null ): array|\WP_Error {
		global $wpdb;

		$input = is_array( $input ) ? $input : array();
		$query = isset( $input['query'] ) ? trim( (string) $input['query'] ) : '';
		$limit = isset( $input['per_page'] ) ? (int) $input['per_page'] : 100;

		if ( '' === $query ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_query', __( 'SQL query is required.', 'mpc-clearvibe-wp' ) );
		}

		$upper = strtoupper( ltrim( $query ) );
		if ( ! str_starts_with( $upper, 'SELECT' ) && ! str_starts_with( $upper, 'SHOW' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_query_not_readonly', __( 'Only SELECT and SHOW queries are allowed.', 'mpc-clearvibe-wp' ) );
		}

		// Reject comment syntax outright: MySQL executes the contents of
		// versioned comments (/*! ... */ and /*M! ... */), so stripping
		// comments for the scan but sending the original text would let
		// protected keywords and tables reach the database hidden inside
		// them. The text scanned below must be exactly the text executed.
		if ( false !== strpos( $query, '/*' ) || false !== strpos( $query, '--' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_query_forbidden', __( 'SQL comments are not allowed in queries.', 'mpc-clearvibe-wp' ) );
		}

		foreach ( self::forbidden_query_keywords() as $kw ) {
			if ( false !== stripos( $query, $kw ) ) {
				/* translators: %s: forbidden SQL keyword (e.g. INSERT, DROP) */
				return new \WP_Error( 'mpc_clearvibe_wp_query_forbidden', sprintf( __( 'Query contains forbidden keyword: %s.', 'mpc-clearvibe-wp' ), $kw ) );
			}
		}

		foreach ( self::protected_tables() as $table ) {
			if ( false !== stripos( $query, $table ) ) {
				/* translators: %s: protected database table name */
				return new \WP_Error( 'mpc_clearvibe_wp_table_protected', sprintf( __( 'Querying protected table "%s" is not allowed.', 'mpc-clearvibe-wp' ), $table ) );
			}
		}

		// SHOW statements (like SHOW TABLES) do not support LIMIT in MySQL.
		// For SELECT, enforce the per_page ceiling even when the caller
		// supplied its own LIMIT — an arbitrary LIMIT would bypass the cap.
		if ( ! str_starts_with( $upper, 'SHOW' ) ) {
			$max = max( 1, min( 1000, $limit ) );
			if ( preg_match( '/\blimit\s+(\d+)\s*(?:,\s*(\d+)|offset\s+(\d+))?\s*;?\s*$/i', $query, $m ) ) {
				// LIMIT offset,count / count OFFSET offset / plain count —
				// cap only when the requested count exceeds the ceiling.
				$count = isset( $m[2] ) && '' !== $m[2] ? (int) $m[2] : (int) $m[1];
				if ( $count > $max ) {
					if ( isset( $m[2] ) && '' !== $m[2] ) {
						$capped = 'LIMIT ' . $m[1] . ', ' . $max;
					} elseif ( isset( $m[3] ) && '' !== $m[3] ) {
						$capped = 'LIMIT ' . $max . ' OFFSET ' . $m[3];
					} else {
						$capped = 'LIMIT ' . $max;
					}
					$query = (string) preg_replace( '/\blimit\s+\d+\s*(?:,\s*\d+|\s+offset\s+\d+)?\s*;?\s*$/i', $capped, $query );
				}
			} else {
				$query .= ' LIMIT ' . $max;
			}
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $query is a user-submitted read-only SQL statement, validated against forbidden keywords and protected tables above, with a forced LIMIT clause.
		$results = $wpdb->get_results( $query, ARRAY_A );
		if ( $wpdb->last_error ) {
			return new \WP_Error( 'mpc_clearvibe_wp_query_error', $wpdb->last_error );
		}

		return array(
			'success' => true,
			'rows'    => is_array( $results ) ? count( $results ) : 0,
			'items'   => is_array( $results ) ? $results : array(),
			'message' => __( 'Query executed.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute search and replace (serialized-data-aware).
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function search_replace( $input = null ): array|\WP_Error {
		global $wpdb;

		$input    = is_array( $input ) ? $input : array();
		$find     = isset( $input['find'] ) ? (string) $input['find'] : '';
		$replace  = isset( $input['replace'] ) ? (string) $input['replace'] : '';
		$dry_run  = ! isset( $input['dry_run'] ) || (bool) $input['dry_run'];
		$tables   = isset( $input['tables'] ) && is_array( $input['tables'] ) ? array_map( 'sanitize_text_field', $input['tables'] ) : array();

		if ( '' === $find ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_find', __( 'Find string is required.', 'mpc-clearvibe-wp' ) );
		}

		$protected = self::protected_tables();

		// Get the list of real database tables for validation.
		$real_tables = $wpdb->get_col( 'SHOW TABLES' );
		$real_tables = is_array( $real_tables ) ? $real_tables : array();

		if ( empty( $tables ) ) {
			$tables = array_values( array_filter( $real_tables, static function ( $t ) use ( $protected ) {
				return ! in_array( $t, $protected, true );
			} ) );
		} else {
			foreach ( $tables as $t ) {
				if ( in_array( $t, $protected, true ) ) {
					/* translators: %s: protected database table name */
					return new \WP_Error( 'mpc_clearvibe_wp_table_protected', sprintf( __( 'Table "%s" is protected.', 'mpc-clearvibe-wp' ), $t ) );
				}
				// Reject table names that are not real database tables
				// to prevent SQL injection through crafted table names.
				if ( ! in_array( $t, $real_tables, true ) ) {
					/* translators: %s: database table name */
					return new \WP_Error( 'mpc_clearvibe_wp_table_not_found', sprintf( __( 'Table "%s" does not exist.', 'mpc-clearvibe-wp' ), $t ) );
				}
			}
		}

		$total = 0;
		$affected_tables = array();

		foreach ( $tables as $table ) {
			// Table name is validated against SHOW TABLES above, so it is
			// safe to interpolate. Use %i for column names which are also
			// validated by SHOW COLUMNS.
			$columns = $wpdb->get_col( $wpdb->prepare( 'SHOW COLUMNS FROM %i', $table ) );
			if ( ! is_array( $columns ) || empty( $columns ) ) {
				continue;
			}

			$like   = $wpdb->esc_like( $find );
			$colset = array();
			foreach ( $columns as $col ) {
				$colset[] = $wpdb->prepare( '%i LIKE %s', $col, '%' . $like . '%' );
			}
			$where  = implode( ' OR ', $colset );
			$count_q = "SELECT COUNT(*) FROM `{$table}` WHERE {$where}"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table validated against SHOW TABLES, $where built from $wpdb->prepare().
			$count  = (int) $wpdb->get_var( $count_q ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

			if ( $count > 0 ) {
				$affected_tables[] = array( 'table' => $table, 'rows' => $count );
				$total += $count;

				if ( ! $dry_run ) {
					foreach ( $columns as $col ) {
						$wpdb->query( $wpdb->prepare(
							// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table validated against SHOW TABLES above.
							"UPDATE `{$table}` SET %i = REPLACE(%i, %s, %s) WHERE %i LIKE %s",
							$col, $col, $find, $replace, $col, '%' . $like . '%'
						) );
					}

					if ( $wpdb->last_error ) {
						return new \WP_Error( 'mpc_clearvibe_wp_replace_error', $wpdb->last_error );
					}
				}
			}
		}

		return array(
			'success'      => true,
			'dry_run'       => $dry_run,
			'replacements'  => $total,
			'tables'        => $affected_tables,
			'message'       => $dry_run
				? sprintf(
					/* translators: %d: number of potential replacements. */
					_n( 'Dry run: %d row would be affected.', 'Dry run: %d rows would be affected.', $total, 'mpc-clearvibe-wp' ),
					$total
				)
				: sprintf(
					/* translators: %d: number of replacements. */
					_n( 'Replaced %d occurrence.', 'Replaced %d occurrences.', $total, 'mpc-clearvibe-wp' ),
					$total
				),
		);
	}

	/**
	 * Execute update WordPress core.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_core( $input = null ): array|\WP_Error {
		if ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ) {
			return new \WP_Error( 'mpc_clearvibe_wp_file_mods_disabled', __( 'File modifications are disabled (DISALLOW_FILE_MODS).', 'mpc-clearvibe-wp' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/update.php';

		$updates = get_core_updates();
		$update = null;

		if ( is_array( $updates ) && ! empty( $updates ) ) {
			$update = $updates[0];
			if ( 'latest' === $update->response ) {
				return array(
					'success' => true,
					'version' => $update->version,
					'message' => __( 'WordPress is already up to date.', 'mpc-clearvibe-wp' ),
				);
			}
		}

		if ( null === $update ) {
			return new \WP_Error( 'mpc_clearvibe_wp_no_update', __( 'No WordPress core update is available.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! class_exists( 'Core_Upgrader' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-core-upgrader.php';
		}

		$skin     = new \Automatic_Upgrader_Skin();
		$upgrader = new \Core_Upgrader( $skin );
		$result   = $upgrader->upgrade( $update );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'version' => $update->version,
			'message' => __( 'WordPress core updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute update database.
	 *
	 * @return array|\WP_Error
	 */
	public static function update_db(): array|\WP_Error {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		require_once ABSPATH . 'wp-admin/includes/schema.php';

		if ( ! function_exists( 'wp_upgrade' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_unsupported', __( 'wp_upgrade is not available.', 'mpc-clearvibe-wp' ) );
		}

		wp_upgrade();

		return array(
			'success' => true,
			'message' => __( 'Database upgrade completed.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute verify core checksums.
	 *
	 * @return array|\WP_Error
	 */
	public static function verify_checksums(): array|\WP_Error {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/update.php';

		if ( ! function_exists( 'verify_file_checksums' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_unsupported', __( 'Checksum verification is not available.', 'mpc-clearvibe-wp' ) );
		}

		$version   = get_bloginfo( 'version' );
		$locale    = get_locale();
		$checksums = get_core_checksums( $version, $locale );

		if ( ! is_array( $checksums ) ) {
			$checksums = get_core_checksums( $version, 'en_US' );
		}

		if ( ! is_array( $checksums ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_no_checksums', __( 'Could not retrieve checksums from wordpress.org.', 'mpc-clearvibe-wp' ) );
		}

		$modified = array();
		$missing  = array();

		foreach ( $checksums as $file => $checksum ) {
			$path = ABSPATH . $file;
			if ( ! file_exists( $path ) ) {
				$missing[] = $file;
				continue;
			}
			$actual = md5_file( $path );
			if ( $actual !== $checksum ) {
				$modified[] = $file;
			}
		}

		return array(
			'success'  => true,
			'version'  => $version,
			'modified' => $modified,
			'missing'  => $missing,
			'message'  => empty( $modified ) && empty( $missing )
				? __( 'All core files verified.', 'mpc-clearvibe-wp' )
				: __( 'Core file integrity issues found.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute set permalink structure.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function set_permalink_structure( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$structure = isset( $input['structure'] ) ? trim( (string) $input['structure'] ) : '';

		if ( '' === $structure ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_structure', __( 'Permalink structure is required.', 'mpc-clearvibe-wp' ) );
		}

		global $wp_rewrite;
		if ( ! is_object( $wp_rewrite ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_no_rewrite', __( 'Rewrite engine is not available.', 'mpc-clearvibe-wp' ) );
		}

		$wp_rewrite->set_permalink_structure( $structure );
		flush_rewrite_rules( true );

		return array(
			'success'   => true,
			'structure' => $structure,
			'message'   => __( 'Permalink structure updated and rewrite rules flushed.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute cache type detection.
	 *
	 * @return array
	 */
	public static function cache_type(): array {
		$external = (bool) wp_using_ext_object_cache();

		$backend = $external ? 'external' : 'database';
		if ( $external ) {
			if ( extension_loaded( 'redis' ) || class_exists( 'Redis' ) ) {
				$backend = 'redis';
			} elseif ( extension_loaded( 'memcached' ) || class_exists( 'Memcached' ) ) {
				$backend = 'memcached';
			}
		}

		$page_cache = array();

		$detectors = array(
			'litespeed'      => static fn() => class_exists( 'LiteSpeed_Cache' ) || defined( 'LSCWP_V' ),
			'wp-rocket'      => static fn() => defined( 'WP_ROCKET_VERSION' ),
			'sg-optimizer'   => static fn() => class_exists( 'SG_CachePress' ) || defined( 'SGCP_VERSION' ),
			'w3-total-cache' => static fn() => defined( 'W3TC' ),
			'wp-super-cache' => static fn() => function_exists( 'wp_cache_clear_cache' ),
			'breeze'         => static fn() => class_exists( 'Breeze_Config' ),
			'elementor'      => static fn() => defined( 'ELEMENTOR_VERSION' ),
		);

		foreach ( $detectors as $slug => $check ) {
			if ( $check() ) {
				$page_cache[] = $slug;
			}
		}

		return array(
			'success'      => true,
			'object_cache' => $backend,
			'external'      => $external,
			'page_cache'    => $page_cache,
			'message'       => $external
				? __( 'External object cache detected.', 'mpc-clearvibe-wp' )
				: __( 'Using database object cache.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Constants that must be redacted in get_config output.
	 *
	 * @return array<int, string>
	 */
	private static function redacted_config_constants(): array {
		return array(
			'DB_PASSWORD',
			'DB_USER',
			'DB_HOST',
			'AUTH_KEY',
			'SECURE_AUTH_KEY',
			'LOGGED_IN_KEY',
			'NONCE_KEY',
			'AUTH_SALT',
			'SECURE_AUTH_SALT',
			'LOGGED_IN_SALT',
			'NONCE_SALT',
			'FTP_PASS',
			'SMTP_PASS',
		);
	}

	/**
	 * Safe config constants to expose.
	 *
	 * @return array<int, string>
	 */
	private static function safe_config_constants(): array {
		return array(
			'DB_NAME',
			'DB_CHARSET',
			'DB_COLLATE',
			'table_prefix',
			'WP_DEBUG',
			'WP_DEBUG_LOG',
			'WP_DEBUG_DISPLAY',
			'WP_ENVIRONMENT_TYPE',
			'WP_HOME',
			'WP_SITEURL',
			'WP_MEMORY_LIMIT',
			'WP_MAX_MEMORY_LIMIT',
			'DISALLOW_FILE_EDIT',
			'DISALLOW_FILE_MODS',
			'FORCE_SSL_ADMIN',
			'AUTOMATIC_UPDATER_DISABLED',
			'WP_POST_REVISIONS',
			'EMPTY_TRASH_DAYS',
			'WP_CRON',
			'DISABLE_WP_CRON',
			'SCRIPT_DEBUG',
			'CONCATENATE_SCRIPTS',
			'WP_CACHE',
			'WPLANG',
			'MULTISITE',
			'SUBDOMAIN_INSTALL',
			'DOMAIN_CURRENT_SITE',
			'PATH_CURRENT_SITE',
			'SITE_ID_CURRENT_SITE',
			'BLOG_ID_CURRENT_SITE',
		);
	}

	/**
	 * Execute get config constants.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_config( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$constant = isset( $input['constant'] ) ? trim( (string) $input['constant'] ) : '';
		$redacted = self::redacted_config_constants();

		if ( '' !== $constant ) {
			if ( in_array( $constant, $redacted, true ) ) {
				return new \WP_Error( 'mpc_clearvibe_wp_config_redacted', __( 'This constant is redacted for security.', 'mpc-clearvibe-wp' ) );
			}

			$value = defined( $constant ) ? constant( $constant ) : null;
			if ( null === $value && 'table_prefix' === $constant ) {
				global $wpdb;
				$value = $wpdb->prefix;
			}

			return array(
				'success'   => true,
				'constants' => array( $constant => $value ),
				'message'   => __( 'Constant retrieved.', 'mpc-clearvibe-wp' ),
			);
		}

		$constants = array();
		foreach ( self::safe_config_constants() as $name ) {
			if ( 'table_prefix' === $name ) {
				global $wpdb;
				$constants[ $name ] = $wpdb->prefix;
				continue;
			}
			if ( defined( $name ) ) {
				$constants[ $name ] = constant( $name );
			}
		}

		return array(
			'success'   => true,
			'constants' => $constants,
			'message'   => sprintf(
				/* translators: %d: number of constants. */
				__( 'Retrieved %d config constants.', 'mpc-clearvibe-wp' ),
				count( $constants )
			),
		);
	}

	/**
	 * Execute purge cache plugin.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function purge_cache_plugin( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$plugin = isset( $input['plugin'] ) ? trim( (string) $input['plugin'] ) : '';

		$purgers = array(
			'litespeed'      => static function () {
				if ( class_exists( 'LiteSpeed\Purge' ) ) {
					\LiteSpeed\Purge::purge_all();
					return true;
				}
				if ( class_exists( 'LiteSpeed_Cache' ) ) {
					do_action( 'litespeed_purge_all' );
					return true;
				}
				return false;
			},
			'wp-rocket'      => static function () {
				if ( function_exists( 'rocket_clean_domain' ) ) {
					rocket_clean_domain();
					return true;
				}
				return false;
			},
			'sg-optimizer'   => static function () {
				if ( class_exists( 'SG_CachePress_Supercache' ) ) {
					do_action( 'sg_cachepress_purge_cache' );
					return true;
				}
				return false;
			},
			'w3-total-cache' => static function () {
				if ( function_exists( 'w3tc_flush_all' ) ) {
					w3tc_flush_all();
					return true;
				}
				return false;
			},
			'wp-super-cache' => static function () {
				if ( function_exists( 'wp_cache_clear_cache' ) ) {
					wp_cache_clear_cache();
					return true;
				}
				return false;
			},
			'breeze'         => static function () {
				if ( class_exists( 'Breeze_Config' ) ) {
					do_action( 'breeze_purge_cache' );
					return true;
				}
				return false;
			},
			'elementor'      => static function () {
				if ( defined( 'ELEMENTOR_VERSION' ) ) {
					do_action( 'elementor/core/files/clear_cache' );
					return true;
				}
				return false;
			},
		);

		if ( '' !== $plugin ) {
			if ( ! isset( $purgers[ $plugin ] ) ) {
				/* translators: %s: cache plugin slug */
				return new \WP_Error( 'mpc_clearvibe_wp_unknown_cache_plugin', sprintf( __( 'Unknown cache plugin: %s.', 'mpc-clearvibe-wp' ), $plugin ) );
			}
			$result = $purgers[ $plugin ]();
			if ( ! $result ) {
				/* translators: %s: cache plugin slug */
				return new \WP_Error( 'mpc_clearvibe_wp_purge_failed', sprintf( __( 'Cache plugin "%s" is not active.', 'mpc-clearvibe-wp' ), $plugin ) );
			}
			/* translators: %s: cache plugin slug */
			return array(
				'success' => true,
				'plugin'  => $plugin,
				'message' => sprintf( /* translators: %s: cache plugin slug */ __( 'Cache purged for %s.', 'mpc-clearvibe-wp' ), $plugin ),
			);
		}

		foreach ( $purgers as $slug => $purger ) {
			if ( $purger() ) {
				return array(
					'success' => true,
					'plugin'  => $slug,
					'message' => sprintf( /* translators: %s: cache plugin slug */ __( 'Cache purged for %s.', 'mpc-clearvibe-wp' ), $slug ),
				);
			}
		}

		return new \WP_Error( 'mpc_clearvibe_wp_no_cache_plugin', __( 'No supported cache plugin is active.', 'mpc-clearvibe-wp' ) );
	}
}
