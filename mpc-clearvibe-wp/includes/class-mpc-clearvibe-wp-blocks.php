<?php
/**
 * MPC-ClearVibe-WP
 * Copyright (C) 2024-2026 Tomasz Urban (https://wonders4you.com/)
 *
 * Gutenberg / Block Editor abilities.
 *
 * Provides MCP tools for managing block patterns, block templates,
 * template parts, reusable (synced) blocks, global styles (theme.json),
 * and block categories.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gutenberg / Block Editor abilities.
 */
class MPC_ClearVibe_WP_Blocks {

	/**
	 * Option that persists patterns created through this plugin.
	 *
	 * @var string
	 */
	const PATTERNS_OPTION = 'simple_press_mpc_block_patterns';

	/**
	 * Re-register stored patterns on every request.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_stored_patterns' ), 21 );
	}

	/**
	 * Register patterns saved by blocks/create-pattern.
	 *
	 * @return void
	 */
	public static function register_stored_patterns(): void {
		$stored = get_option( self::PATTERNS_OPTION, array() );
		if ( ! is_array( $stored ) ) {
			return;
		}

		$registry = \WP_Block_Patterns_Registry::get_instance();
		foreach ( $stored as $name => $props ) {
			if ( ! is_string( $name ) || ! is_array( $props ) || empty( $props['title'] ) || empty( $props['content'] ) ) {
				continue;
			}
			if ( $registry->is_registered( $name ) ) {
				continue;
			}
			register_block_pattern( $name, $props );
		}
	}

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/blocks-list-patterns'          => self::list_patterns_ability(),
			'mpc-clearvibe-wp/blocks-get-pattern'            => self::get_pattern_ability(),
			'mpc-clearvibe-wp/blocks-create-pattern'         => self::create_pattern_ability(),
			'mpc-clearvibe-wp/blocks-delete-pattern'         => self::delete_pattern_ability(),
			'mpc-clearvibe-wp/blocks-list-pattern-categories' => self::list_pattern_categories_ability(),
			'mpc-clearvibe-wp/blocks-list-templates'         => self::list_templates_ability(),
			'mpc-clearvibe-wp/blocks-get-template'           => self::get_template_ability(),
			'mpc-clearvibe-wp/blocks-create-template'        => self::create_template_ability(),
			'mpc-clearvibe-wp/blocks-update-template'        => self::update_template_ability(),
			'mpc-clearvibe-wp/blocks-delete-template'        => self::delete_template_ability(),
			'mpc-clearvibe-wp/blocks-list-template-parts'    => self::list_template_parts_ability(),
			'mpc-clearvibe-wp/blocks-get-template-part'      => self::get_template_part_ability(),
			'mpc-clearvibe-wp/blocks-create-template-part'   => self::create_template_part_ability(),
			'mpc-clearvibe-wp/blocks-update-template-part'   => self::update_template_part_ability(),
			'mpc-clearvibe-wp/blocks-delete-template-part'   => self::delete_template_part_ability(),
			'mpc-clearvibe-wp/blocks-list-reusable'          => self::list_reusable_ability(),
			'mpc-clearvibe-wp/blocks-get-reusable'           => self::get_reusable_ability(),
			'mpc-clearvibe-wp/blocks-create-reusable'        => self::create_reusable_ability(),
			'mpc-clearvibe-wp/blocks-update-reusable'        => self::update_reusable_ability(),
			'mpc-clearvibe-wp/blocks-delete-reusable'        => self::delete_reusable_ability(),
			'mpc-clearvibe-wp/blocks-get-global-styles'      => self::get_global_styles_ability(),
			'mpc-clearvibe-wp/blocks-update-global-styles'   => self::update_global_styles_ability(),
			'mpc-clearvibe-wp/blocks-list-block-categories'  => self::list_block_categories_ability(),
			'mpc-clearvibe-wp/blocks-list-block-types'       => self::list_block_types_ability(),
			'mpc-clearvibe-wp/blocks-design-preflight'       => self::design_preflight_ability(),
		);
	}

	/**
	 * Common meta.
	 *
	 * @param boolean $readonly    Whether the ability is read-only.
	 * @param boolean $destructive Whether the ability is destructive.
	 * @param boolean $idempotent  Whether the ability is idempotent.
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

	// ─── Block Patterns ───────────────────────────────────

	/**
	 * List patterns ability.
	 *
	 * @return array
	 */
	private static function list_patterns_ability(): array {
		return array(
			'label'               => __( 'List Block Patterns', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists all registered block patterns.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'category' => array(
						'type'        => 'string',
						'description' => __( 'Filter by pattern category slug.', 'mpc-clearvibe-wp' ),
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'items'   => array( 'type' => 'array' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'list_patterns' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get pattern ability.
	 *
	 * @return array
	 */
	private static function get_pattern_ability(): array {
		return array(
			'label'               => __( 'Get Block Pattern', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Gets a single block pattern by name.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name' => array(
						'type'        => 'string',
						'description' => __( 'Pattern name (e.g. core/text-two-columns).', 'mpc-clearvibe-wp' ),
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
					'content' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'get_pattern' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create pattern ability.
	 *
	 * @return array
	 */
	private static function create_pattern_ability(): array {
		return array(
			'label'               => __( 'Create Block Pattern', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Registers a custom block pattern.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name'        => array(
						'type'        => 'string',
						'description' => __( 'Pattern name (namespace/name).', 'mpc-clearvibe-wp' ),
					),
					'title'       => array(
						'type'        => 'string',
						'description' => __( 'Human-readable pattern title.', 'mpc-clearvibe-wp' ),
					),
	'content'     => array(
						'type'        => 'string',
						'description' => __( 'Block HTML content for the pattern.', 'mpc-clearvibe-wp' ),
					),
					'description' => array(
						'type'        => 'string',
						'description' => __( 'Optional pattern description.', 'mpc-clearvibe-wp' ),
					),
					'categories'  => array(
						'type'        => 'array',
						'items'       => array( 'type' => 'string' ),
						'description' => __( 'Pattern category slugs.', 'mpc-clearvibe-wp' ),
					),
					'keywords'    => array(
						'type'        => 'array',
						'items'       => array( 'type' => 'string' ),
						'description' => __( 'Search keywords.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'name', 'title', 'content' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'name'    => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'create_pattern' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete pattern ability.
	 *
	 * @return array
	 */
	private static function delete_pattern_ability(): array {
		return array(
			'label'               => __( 'Delete Block Pattern', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Unregisters a custom block pattern by name.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name' => array(
						'type'        => 'string',
						'description' => __( 'Pattern name to unregister.', 'mpc-clearvibe-wp' ),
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
					'message' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'delete_pattern' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List pattern categories ability.
	 *
	 * @return array
	 */
	private static function list_pattern_categories_ability(): array {
		return array(
			'label'               => __( 'List Pattern Categories', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists all registered block pattern categories.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'items'   => array( 'type' => 'array' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'list_pattern_categories' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::meta( true ),
		);
	}

	// ─── Block Templates (FSE) ────────────────────────────

	/**
	 * List templates ability.
	 *
	 * @return array
	 */
	private static function list_templates_ability(): array {
		return array(
			'label'               => __( 'List Block Templates', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists block templates (FSE). Optionally filter by post type.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_type' => array(
						'type'        => 'string',
						'description' => __( 'Filter templates by post type.', 'mpc-clearvibe-wp' ),
					),
					'theme'     => array(
						'type'        => 'string',
						'description' => __( 'Filter by theme slug.', 'mpc-clearvibe-wp' ),
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'items'   => array( 'type' => 'array' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'list_templates' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get template ability.
	 *
	 * @return array
	 */
	private static function get_template_ability(): array {
		return array(
			'label'               => __( 'Get Block Template', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Gets a single block template by ID.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'    => array(
						'type'        => 'string',
						'description' => __( 'Template ID (theme//slug).', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'string' ),
					'content' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'get_template' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create template ability.
	 *
	 * @return array
	 */
	private static function create_template_ability(): array {
		return array(
			'label'               => __( 'Create Block Template', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a new block template (FSE).', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'slug'        => array(
						'type'        => 'string',
						'description' => __( 'Template slug (e.g. page-my-template).', 'mpc-clearvibe-wp' ),
					),
					'content'     => array(
						'type'        => 'string',
						'description' => __( 'Block HTML content.', 'mpc-clearvibe-wp' ),
					),
					'title'       => array(
						'type'        => 'string',
						'description' => __( 'Template title.', 'mpc-clearvibe-wp' ),
					),
					'description' => array(
						'type'        => 'string',
						'description' => __( 'Template description.', 'mpc-clearvibe-wp' ),
					),
					'post_type'   => array(
						'type'        => 'string',
						'description' => __( 'Post type this template applies to.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'slug', 'content' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'create_template' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update template ability.
	 *
	 * @return array
	 */
	private static function update_template_ability(): array {
		return array(
			'label'               => __( 'Update Block Template', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates an existing block template.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'      => array(
						'type'        => 'string',
						'description' => __( 'Template ID (theme//slug).', 'mpc-clearvibe-wp' ),
					),
					'content' => array(
						'type'        => 'string',
						'description' => __( 'New block HTML content.', 'mpc-clearvibe-wp' ),
					),
					'title'   => array(
						'type'        => 'string',
						'description' => __( 'New title.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'update_template' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete template ability.
	 *
	 * @return array
	 */
	private static function delete_template_ability(): array {
		return array(
			'label'               => __( 'Delete Block Template', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a block template by ID.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'string',
						'description' => __( 'Template ID to delete.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'delete_template' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	// ─── Template Parts ───────────────────────────────────

	/**
	 * List template parts ability.
	 *
	 * @return array
	 */
	private static function list_template_parts_ability(): array {
		return array(
			'label'               => __( 'List Template Parts', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists block template parts (header, footer, sidebar).', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'area' => array(
						'type'        => 'string',
						'description' => __( 'Filter by area (header, footer, sidebar).', 'mpc-clearvibe-wp' ),
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'items'   => array( 'type' => 'array' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'list_template_parts' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get template part ability.
	 *
	 * @return array
	 */
	private static function get_template_part_ability(): array {
		return array(
			'label'               => __( 'Get Template Part', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Gets a single template part by ID.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'string',
						'description' => __( 'Template part ID (theme//slug).', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'string' ),
					'content' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'get_template_part' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create template part ability.
	 *
	 * @return array
	 */
	private static function create_template_part_ability(): array {
		return array(
			'label'               => __( 'Create Template Part', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a new block template part.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'slug'    => array(
						'type'        => 'string',
						'description' => __( 'Template part slug.', 'mpc-clearvibe-wp' ),
					),
					'content' => array(
						'type'        => 'string',
						'description' => __( 'Block HTML content.', 'mpc-clearvibe-wp' ),
					),
					'title'   => array(
						'type'        => 'string',
						'description' => __( 'Template part title.', 'mpc-clearvibe-wp' ),
					),
					'area'    => array(
						'type'        => 'string',
						'description' => __( 'Area: header, footer, or sidebar.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'slug', 'content' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'create_template_part' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update template part ability.
	 *
	 * @return array
	 */
	private static function update_template_part_ability(): array {
		return array(
			'label'               => __( 'Update Template Part', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates an existing template part.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'      => array(
						'type'        => 'string',
						'description' => __( 'Template part ID.', 'mpc-clearvibe-wp' ),
					),
					'content' => array(
						'type'        => 'string',
						'description' => __( 'New block HTML content.', 'mpc-clearvibe-wp' ),
					),
					'title'   => array(
						'type'        => 'string',
						'description' => __( 'New title.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'update_template_part' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete template part ability.
	 *
	 * @return array
	 */
	private static function delete_template_part_ability(): array {
		return array(
			'label'               => __( 'Delete Template Part', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a template part by ID.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'string',
						'description' => __( 'Template part ID to delete.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'string' ),
					'message' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'delete_template_part' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	// ─── Reusable / Synced Blocks ─────────────────────────

	/**
	 * List reusable blocks ability.
	 *
	 * @return array
	 */
	private static function list_reusable_ability(): array {
		return array(
			'label'               => __( 'List Reusable Blocks', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists all reusable (synced) blocks.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'items'   => array( 'type' => 'array' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'list_reusable' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get reusable block ability.
	 *
	 * @return array
	 */
	private static function get_reusable_ability(): array {
		return array(
			'label'               => __( 'Get Reusable Block', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Gets a single reusable block by ID.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Reusable block post ID.', 'mpc-clearvibe-wp' ),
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
					'id'      => array( 'type' => 'integer' ),
					'content' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'get_reusable' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create reusable block ability.
	 *
	 * @return array
	 */
	private static function create_reusable_ability(): array {
		return array(
			'label'               => __( 'Create Reusable Block', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a new reusable (synced) block.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'title'   => array(
						'type'        => 'string',
						'description' => __( 'Block title.', 'mpc-clearvibe-wp' ),
					),
					'content' => array(
						'type'        => 'string',
						'description' => __( 'Block HTML content.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'title', 'content' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'integer' ),
					'message' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'create_reusable' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update reusable block ability.
	 *
	 * @return array
	 */
	private static function update_reusable_ability(): array {
		return array(
			'label'               => __( 'Update Reusable Block', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates an existing reusable block.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'      => array(
						'type'        => 'integer',
						'description' => __( 'Reusable block post ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'content' => array(
						'type'        => 'string',
						'description' => __( 'New block HTML content.', 'mpc-clearvibe-wp' ),
					),
					'title'   => array(
						'type'        => 'string',
						'description' => __( 'New title.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'integer' ),
					'message' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'update_reusable' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete reusable block ability.
	 *
	 * @return array
	 */
	private static function delete_reusable_ability(): array {
		return array(
			'label'               => __( 'Delete Reusable Block', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a reusable block by ID.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Reusable block post ID.', 'mpc-clearvibe-wp' ),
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
					'id'      => array( 'type' => 'integer' ),
					'message' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'delete_reusable' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'delete_post', 'id' ),
			'meta'                => self::meta( false, true ),
		);
	}

	// ─── Global Styles (theme.json) ───────────────────────

	/**
	 * Get global styles ability.
	 *
	 * @return array
	 */
	private static function get_global_styles_ability(): array {
		return array(
			'label'               => __( 'Get Global Styles', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns the global styles (theme.json) for the active theme.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'styles'  => array( 'type' => 'object' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'get_global_styles' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update global styles ability.
	 *
	 * @return array
	 */
	private static function update_global_styles_ability(): array {
		return array(
			'label'               => __( 'Update Global Styles', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates global styles (theme.json user variation) for the active theme.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'styles' => array(
						'type'        => 'object',
						'description' => __( 'Global styles object (palette, typography, etc.).', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'styles' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'message' => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'update_global_styles' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_theme_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	// ─── Block Categories & Types ─────────────────────────

	/**
	 * List block categories ability.
	 *
	 * @return array
	 */
	private static function list_block_categories_ability(): array {
		return array(
			'label'               => __( 'List Block Categories', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists all registered block categories.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'items'   => array( 'type' => 'array' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'list_block_categories' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * List block types ability.
	 *
	 * @return array
	 */
	private static function list_block_types_ability(): array {
		return array(
			'label'               => __( 'List Block Types', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists all registered block types.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'category' => array(
						'type'        => 'string',
						'description' => __( 'Filter by block category.', 'mpc-clearvibe-wp' ),
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'items'   => array( 'type' => 'array' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'list_block_types' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Design preflight ability.
	 *
	 * Returns palette slugs, gradients, font sizes, spacing scale, registered
	 * patterns, block styles, template parts, and classNames already in use —
	 * everything an agent needs before writing or restyling blocks.
	 *
	 * @return array
	 */
	private static function design_preflight_ability(): array {
		return array(
			'label'               => __( 'Design Preflight', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns design tokens (palette, typography, spacing), registered patterns, block styles, template parts, and classNames used in recent content. Run before writing or restyling any block markup.', 'mpc-clearvibe-wp' ),
			'category'            => 'blocks',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'scan_posts' => array(
						'type'        => 'integer',
						'description' => __( 'How many recent posts/pages to scan for className usage.', 'mpc-clearvibe-wp' ),
						'default'     => 20,
						'minimum'     => 0,
						'maximum'     => 100,
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'palette' => array( 'type' => 'array' ),
				),
			),
			'execute_callback'    => array( __CLASS__, 'design_preflight' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::meta( true ),
		);
	}

	// ═══ EXECUTION METHODS ═══════════════════════════════

	// ─── Block Patterns ───────────────────────────────────

	/**
	 * Execute list patterns.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_patterns( $input = null ): array {
		$input       = is_array( $input ) ? $input : array();
		$category    = isset( $input['category'] ) ? sanitize_text_field( $input['category'] ) : '';
		$registry    = \WP_Block_Patterns_Registry::get_instance();
		$patterns    = $registry->get_all_registered();

		if ( $category ) {
			$patterns = array_filter(
				$patterns,
				function ( $pattern ) use ( $category ) {
					return in_array( $category, $pattern['categories'] ?? array(), true );
				}
			);
		}

		$items = array();
		foreach ( $patterns as $pattern ) {
			$items[] = array(
				'name'        => $pattern['name'],
				'title'       => $pattern['title'] ?? '',
				'description' => $pattern['description'] ?? '',
				'categories'  => $pattern['categories'] ?? array(),
			);
		}

		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute get pattern.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_pattern( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$name  = sanitize_text_field( $input['name'] ?? '' );

		$registry = \WP_Block_Patterns_Registry::get_instance();
		if ( ! $registry->is_registered( $name ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Block pattern not found.', 'mpc-clearvibe-wp' ) );
		}

		$pattern = $registry->get_registered( $name );

		return array(
			'success'    => true,
			'name'       => $pattern['name'],
			'title'      => $pattern['title'] ?? '',
			'description'=> $pattern['description'] ?? '',
			'content'    => $pattern['content'] ?? '',
			'categories' => $pattern['categories'] ?? array(),
			'keywords'   => $pattern['keywords'] ?? array(),
		);
	}

	/**
	 * Execute create pattern.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_pattern( $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$name        = sanitize_text_field( $input['name'] ?? '' );
		$title       = sanitize_text_field( $input['title'] ?? '' );
		$content     = $input['content'] ?? '';
		$description = sanitize_text_field( $input['description'] ?? '' );
		$categories  = isset( $input['categories'] ) ? array_map( 'sanitize_text_field', (array) $input['categories'] ) : array();
		$keywords    = isset( $input['keywords'] ) ? array_map( 'sanitize_text_field', (array) $input['keywords'] ) : array();

		if ( ! $name || ! $title || ! $content ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_input', __( 'Name, title, and content are required.', 'mpc-clearvibe-wp' ) );
		}

		$registry = \WP_Block_Patterns_Registry::get_instance();
		if ( $registry->is_registered( $name ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_exists', __( 'Pattern already exists.', 'mpc-clearvibe-wp' ) );
		}

		$props = array(
			'title'       => $title,
			'content'     => $content,
			'description' => $description,
			'categories'  => $categories,
			'keywords'    => $keywords,
		);

		register_block_pattern( $name, $props );

		$stored = get_option( self::PATTERNS_OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$stored[ $name ] = $props;
		update_option( self::PATTERNS_OPTION, $stored, false );

		return array(
			'success' => true,
			'name'    => $name,
			'message' => __( 'Block pattern created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete pattern.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_pattern( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$name  = sanitize_text_field( $input['name'] ?? '' );

		$registry = \WP_Block_Patterns_Registry::get_instance();
		if ( ! $registry->is_registered( $name ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Block pattern not found.', 'mpc-clearvibe-wp' ) );
		}

		unregister_block_pattern( $name );

		$stored = get_option( self::PATTERNS_OPTION, array() );
		if ( is_array( $stored ) && isset( $stored[ $name ] ) ) {
			unset( $stored[ $name ] );
			update_option( self::PATTERNS_OPTION, $stored, false );
		}

		return array(
			'success' => true,
			'name'    => $name,
			'message' => __( 'Block pattern deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute list pattern categories.
	 *
	 * @return array
	 */
	public static function list_pattern_categories(): array {
		$registry   = \WP_Block_Pattern_Categories_Registry::get_instance();
		$categories = $registry->get_all_registered();

		$items = array();
		foreach ( $categories as $cat ) {
			$items[] = array(
				'name'  => $cat['name'],
				'label' => $cat['label'] ?? $cat['name'],
			);
		}

		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	// ─── Block Templates ──────────────────────────────────

	/**
	 * Execute list templates.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_templates( $input = null ): array {
		$input     = is_array( $input ) ? $input : array();
		$post_type = isset( $input['post_type'] ) ? sanitize_text_field( $input['post_type'] ) : '';
		$theme     = isset( $input['theme'] ) ? sanitize_text_field( $input['theme'] ) : wp_get_theme()->get_stylesheet();

		$args = array(
			'post_type' => $post_type,
			'theme'     => $theme,
		);

		$templates = get_block_templates( $args );
		$items     = array();

		foreach ( $templates as $template ) {
			$items[] = array(
				'id'             => $template->id,
				'slug'           => $template->slug,
				'title'          => $template->title,
				'description'    => $template->description,
				'type'           => $template->type,
				'area'           => $template->area ?? '',
				'post_types'     => $template->post_types ?? array(),
				'is_custom'      => $template->is_custom,
				'has_content'    => ! empty( $template->content ),
			);
		}

		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute get template.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_template( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_text_field( $input['id'] ?? '' );

		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_input', __( 'Template ID is required.', 'mpc-clearvibe-wp' ) );
		}

		$template = get_block_template( $id, 'wp_template' );
		if ( ! $template ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Block template not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success'  => true,
			'id'       => $template->id,
			'slug'     => $template->slug,
			'title'    => $template->title,
			'content'  => $template->content,
			'type'     => $template->type,
			'area'     => $template->area ?? '',
		);
	}

	/**
	 * Execute create template.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_template( $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$slug        = sanitize_title( $input['slug'] ?? '' );
		$content     = $input['content'] ?? '';
		$title       = sanitize_text_field( $input['title'] ?? '' );
		$description = sanitize_text_field( $input['description'] ?? '' );
		$post_type   = sanitize_text_field( $input['post_type'] ?? '' );

		if ( ! $slug || ! $content ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_input', __( 'Slug and content are required.', 'mpc-clearvibe-wp' ) );
		}

		$gate = self::design_gate( $content, $input );
		if ( is_wp_error( $gate ) ) {
			return $gate;
		}

		// Create template as a wp_template custom post type.
		$post_id = wp_insert_post(
			array(
				'post_title'   => $title ?: $slug,
				'post_name'    => $slug,
				'post_content' => $content,
				'post_excerpt' => $description,
				'post_type'    => 'wp_template',
				'post_status'  => 'publish',
			)
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		$theme = wp_get_theme()->get_stylesheet();
		self::assign_template_theme( (int) $post_id, $theme );

		if ( $post_type ) {
			update_post_meta( $post_id, 'origin', $post_type );
		}

		return array(
			'success' => true,
			'id'      => $theme . '//' . $slug,
			'message' => __( 'Block template created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute update template.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_template( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$id      = sanitize_text_field( $input['id'] ?? '' );
		$content = $input['content'] ?? null;
		$title   = isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : null;

		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_input', __( 'Template ID is required.', 'mpc-clearvibe-wp' ) );
		}

		$post = self::find_template_post( 'wp_template', $id );
		if ( ! $post ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Block template not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( null !== $content ) {
			$gate = self::design_gate( (string) $content, $input );
			if ( is_wp_error( $gate ) ) {
				return $gate;
			}
		}

		$post_data = array(
			'ID' => $post->ID,
		);

		if ( null !== $content ) {
			$post_data['post_content'] = $content;
		}
		if ( null !== $title ) {
			$post_data['post_title'] = $title;
		}

		$result = wp_update_post( $post_data, true );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Block template updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete template.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_template( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_text_field( $input['id'] ?? '' );

		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_input', __( 'Template ID is required.', 'mpc-clearvibe-wp' ) );
		}

		$post = self::find_template_post( 'wp_template', $id );
		if ( ! $post ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Block template not found.', 'mpc-clearvibe-wp' ) );
		}

		wp_delete_post( $post->ID, true );

		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Block template deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	// ─── Template Parts ───────────────────────────────────

	/**
	 * Execute list template parts.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_template_parts( $input = null ): array {
		$input = is_array( $input ) ? $input : array();
		$area  = isset( $input['area'] ) ? sanitize_text_field( $input['area'] ) : '';
		$theme = wp_get_theme()->get_stylesheet();

		$args = array(
			'theme' => $theme,
		);
		if ( $area ) {
			$args['area'] = $area;
		}

		$parts = get_block_templates( $args, 'wp_template_part' );

		$items = array();
		foreach ( $parts as $part ) {
			$items[] = array(
				'id'          => $part->id,
				'slug'        => $part->slug,
				'title'       => $part->title,
				'description' => $part->description,
				'area'        => $part->area ?? '',
				'has_content' => ! empty( $part->content ),
			);
		}

		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute get template part.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_template_part( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_text_field( $input['id'] ?? '' );

		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_input', __( 'Template part ID is required.', 'mpc-clearvibe-wp' ) );
		}

		$parts = explode( '//', $id );
		if ( 2 !== count( $parts ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_invalid_id', __( 'Invalid ID format. Expected theme//slug.', 'mpc-clearvibe-wp' ) );
		}

		$template = get_block_template( $id, 'wp_template_part' );

		if ( ! $template ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Template part not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'id'      => $template->id,
			'slug'    => $template->slug,
			'title'   => $template->title,
			'content' => $template->content,
			'area'    => $template->area ?? '',
		);
	}

	/**
	 * Execute create template part.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_template_part( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$slug    = sanitize_title( $input['slug'] ?? '' );
		$content = $input['content'] ?? '';
		$title   = sanitize_text_field( $input['title'] ?? '' );
		$area    = sanitize_text_field( $input['area'] ?? '' );

		if ( ! $slug || ! $content ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_input', __( 'Slug and content are required.', 'mpc-clearvibe-wp' ) );
		}

		$gate = self::design_gate( $content, $input );
		if ( is_wp_error( $gate ) ) {
			return $gate;
		}

		$post_id = wp_insert_post(
			array(
				'post_title'   => $title ?: $slug,
				'post_name'    => $slug,
				'post_content' => $content,
				'post_type'    => 'wp_template_part',
				'post_status'  => 'publish',
			)
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		$theme = wp_get_theme()->get_stylesheet();
		self::assign_template_theme( (int) $post_id, $theme, $area );

		return array(
			'success' => true,
			'id'      => $theme . '//' . $slug,
			'message' => __( 'Template part created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute update template part.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_template_part( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$id      = sanitize_text_field( $input['id'] ?? '' );
		$content = $input['content'] ?? null;
		$title   = isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : null;

		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_input', __( 'Template part ID is required.', 'mpc-clearvibe-wp' ) );
		}

		$post = self::find_template_post( 'wp_template_part', $id );
		if ( ! $post ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Template part not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( null !== $content ) {
			$gate = self::design_gate( (string) $content, $input );
			if ( is_wp_error( $gate ) ) {
				return $gate;
			}
		}

		$post_data = array( 'ID' => $post->ID );
		if ( null !== $content ) {
			$post_data['post_content'] = $content;
		}
		if ( null !== $title ) {
			$post_data['post_title'] = $title;
		}

		$result = wp_update_post( $post_data, true );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Template part updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Enforce the design-lint gate on template/template-part markup.
	 *
	 * Mirrors Content::design_gate() — dirty markup needs an explicit
	 * design_dirty acknowledgement, same as post content writes.
	 *
	 * @param string               $content Block markup.
	 * @param array<string, mixed> $input   Ability input.
	 * @return true|\WP_Error
	 */
	private static function design_gate( string $content, array $input ) {
		$warnings = MPC_ClearVibe_WP_Security::design_lint_blocks( $content );
		if ( empty( $warnings ) ) {
			return true;
		}

		if ( ! empty( $input['design_dirty'] ) && '' !== trim( (string) ( $input['design_dirty_reason'] ?? '' ) ) ) {
			return true;
		}

		return new \WP_Error(
			'mpc_clearvibe_wp_design_dirty',
			__( 'Block markup failed design lint (non-canonical markup, classes that do not match block attrs, inline styles duplicating palette tokens, or repeated spacing signatures). Either fix the markup, or retry with design_dirty=true and design_dirty_reason.', 'mpc-clearvibe-wp' ),
			array( 'warnings' => $warnings )
		);
	}

	/**
	 * Execute delete template part.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_template_part( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = sanitize_text_field( $input['id'] ?? '' );

		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_input', __( 'Template part ID is required.', 'mpc-clearvibe-wp' ) );
		}

		$post = self::find_template_post( 'wp_template_part', $id );
		if ( ! $post ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Template part not found.', 'mpc-clearvibe-wp' ) );
		}

		wp_delete_post( $post->ID, true );

		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Template part deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	// ─── Reusable Blocks ──────────────────────────────────

	/**
	 * Execute list reusable blocks.
	 *
	 * @return array
	 */
	public static function list_reusable(): array {
		$posts = get_posts(
			array(
				'post_type'      => 'wp_block',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$items = array();
		foreach ( $posts as $post ) {
			$items[] = array(
				'id'    => (int) $post->ID,
				'title' => $post->post_title,
				'date'  => $post->post_date,
			);
		}

		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute get reusable block.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_reusable( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$post = get_post( $id );
		if ( ! $post || 'wp_block' !== $post->post_type ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Reusable block not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'id'      => (int) $post->ID,
			'title'   => $post->post_title,
			'content' => $post->post_content,
			'date'    => $post->post_date,
		);
	}

	/**
	 * Execute create reusable block.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_reusable( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$title   = sanitize_text_field( $input['title'] ?? '' );
		$content = $input['content'] ?? '';

		if ( ! $title || ! $content ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_input', __( 'Title and content are required.', 'mpc-clearvibe-wp' ) );
		}

		$post_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_content' => $content,
				'post_type'    => 'wp_block',
				'post_status'  => 'publish',
			)
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		return array(
			'success' => true,
			'id'      => (int) $post_id,
			'message' => __( 'Reusable block created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute update reusable block.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_reusable( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$id      = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$content = $input['content'] ?? null;
		$title   = isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : null;

		$post = get_post( $id );
		if ( ! $post || 'wp_block' !== $post->post_type ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Reusable block not found.', 'mpc-clearvibe-wp' ) );
		}

		$post_data = array( 'ID' => $id );
		if ( null !== $content ) {
			$post_data['post_content'] = $content;
		}
		if ( null !== $title ) {
			$post_data['post_title'] = $title;
		}

		$result = wp_update_post( $post_data, true );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Reusable block updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete reusable block.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_reusable( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$post = get_post( $id );
		if ( ! $post || 'wp_block' !== $post->post_type ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Reusable block not found.', 'mpc-clearvibe-wp' ) );
		}

		wp_delete_post( $id, true );

		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Reusable block deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	// ─── Global Styles ────────────────────────────────────

	/**
	 * Execute get global styles.
	 *
	 * @return array
	 */
	public static function get_global_styles(): array {
		$theme = wp_get_theme()->get_stylesheet();

		// Get the user variation (customizer-style overrides).
		$posts = get_posts(
			array(
				'post_type'      => 'wp_global_styles',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'tax_query'      => array(
					array(
						'taxonomy' => 'wp_theme',
						'field'    => 'name',
						'terms'    => $theme,
					),
				),
			)
		);

		$user_styles = array();
		if ( ! empty( $posts ) ) {
			$user_styles = json_decode( $posts[0]->post_content, true );
		}

		// Get theme.json data.
		$theme_json = \WP_Theme_JSON_Resolver::get_theme_data();
		$raw        = $theme_json->get_raw_data();

		return array(
			'success'      => true,
			'theme'        => $theme,
			'theme_json'   => $raw,
			'user_styles'  => $user_styles,
		);
	}

	/**
	 * Execute update global styles.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_global_styles( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$styles = $input['styles'] ?? array();

		if ( ! is_array( $styles ) || empty( $styles ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_input', __( 'Styles object is required.', 'mpc-clearvibe-wp' ) );
		}

		$theme = wp_get_theme()->get_stylesheet();

		// Find existing global styles post.
		$posts = get_posts(
			array(
				'post_type'      => 'wp_global_styles',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'tax_query'      => array(
					array(
						'taxonomy' => 'wp_theme',
						'field'    => 'name',
						'terms'    => $theme,
					),
				),
			)
		);

		$json = wp_json_encode( $styles );

		if ( empty( $posts ) ) {
			// Create new.
			$post_id = wp_insert_post(
				array(
					'post_type'    => 'wp_global_styles',
					'post_status'  => 'publish',
					'post_title'   => 'Custom Styles',
					'post_content' => $json,
				)
			);

			if ( is_wp_error( $post_id ) ) {
				return $post_id;
			}

			wp_set_object_terms( $post_id, $theme, 'wp_theme' );
		} else {
			// Update existing.
			$result = wp_update_post(
				array(
					'ID'           => $posts[0]->ID,
					'post_content' => $json,
				),
				true
			);

			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		return array(
			'success' => true,
			'theme'   => $theme,
			'message' => __( 'Global styles updated.', 'mpc-clearvibe-wp' ),
		);
	}

	// ─── Block Categories & Types ─────────────────────────

	/**
	 * Execute list block categories.
	 *
	 * @return array
	 */
	public static function list_block_categories(): array {
		$context    = class_exists( '\WP_Block_Editor_Context' ) ? new \WP_Block_Editor_Context( array( 'name' => 'core/edit-post' ) ) : null;
		$categories = $context ? get_block_categories( $context ) : array();

		$items = array();
		foreach ( $categories as $cat ) {
			$items[] = array(
				'slug'  => $cat['slug'],
				'title' => $cat['title'],
				'icon'  => $cat['icon'] ?? '',
			);
		}

		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute list block types.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_block_types( $input = null ): array {
		$input       = is_array( $input ) ? $input : array();
		$category    = isset( $input['category'] ) ? sanitize_text_field( $input['category'] ) : '';
		$registry    = \WP_Block_Type_Registry::get_instance();
		$all_blocks  = $registry->get_all_registered();

		$items = array();
		foreach ( $all_blocks as $block ) {
			if ( $category && ( ! isset( $block->category ) || $block->category !== $category ) ) {
				continue;
			}

			$items[] = array(
				'name'        => $block->name,
				'title'       => $block->title ?? $block->name,
				'description' => $block->description ?? '',
				'category'    => $block->category ?? '',
				'icon'        => $block->icon ?? '',
				'supports'    => array_keys( (array) ( $block->supports ?? array() ) ),
			);
		}

		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Find a custom template or template part post by theme//slug ID.
	 *
	 * @param string $post_type wp_template or wp_template_part.
	 * @param string $id        theme//slug.
	 * @return \WP_Post|null
	 */
	private static function find_template_post( string $post_type, string $id ) {
		$parts = explode( '//', $id );
		if ( 2 !== count( $parts ) ) {
			return null;
		}

		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'name'           => $parts[1],
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'tax_query'      => array(
					array(
						'taxonomy' => 'wp_theme',
						'field'    => 'name',
						'terms'    => $parts[0],
					),
				),
			)
		);

		return empty( $posts ) ? null : $posts[0];
	}

	/**
	 * Execute design preflight — collect everything an agent needs before
	 * writing or restyling block markup.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function design_preflight( $input = null ): array {
		$input      = is_array( $input ) ? $input : array();
		$scan_posts = max( 0, min( 100, (int) ( $input['scan_posts'] ?? 20 ) ) );

		// ── Tokens from merged theme.json (theme + user global styles) ──
		$palette    = array();
		$gradients  = array();
		$font_sizes = array();
		$spacing    = array();

		if ( class_exists( 'WP_Theme_JSON_Resolver' ) ) {
			$merged = \WP_Theme_JSON_Resolver::get_merged_data();
			$raw    = $merged->get_raw_data();
			$sets   = array( 'default', 'theme', 'custom' );

			foreach ( $sets as $origin ) {
				foreach ( (array) ( $raw['settings']['color']['palette'][ $origin ] ?? array() ) as $c ) {
					if ( is_array( $c ) && isset( $c['slug'], $c['color'] ) ) {
						$palette[ $c['slug'] ] = array( 'slug' => $c['slug'], 'color' => $c['color'], 'name' => $c['name'] ?? '', 'origin' => $origin );
					}
				}
				foreach ( (array) ( $raw['settings']['color']['gradients'][ $origin ] ?? array() ) as $g ) {
					if ( is_array( $g ) && isset( $g['slug'], $g['gradient'] ) ) {
						$gradients[ $g['slug'] ] = array( 'slug' => $g['slug'], 'gradient' => $g['gradient'], 'name' => $g['name'] ?? '', 'origin' => $origin );
					}
				}
			}
			// flat palette (older format)
			foreach ( (array) ( $raw['settings']['color']['palette'] ?? array() ) as $c ) {
				if ( is_array( $c ) && isset( $c['slug'], $c['color'] ) && ! isset( $palette[ $c['slug'] ] ) ) {
					$palette[ $c['slug'] ] = array( 'slug' => $c['slug'], 'color' => $c['color'], 'name' => $c['name'] ?? '', 'origin' => 'theme' );
				}
			}

			foreach ( $sets as $origin ) {
				foreach ( (array) ( $raw['settings']['typography']['fontSizes'][ $origin ] ?? array() ) as $f ) {
					if ( is_array( $f ) && isset( $f['slug'], $f['size'] ) ) {
						$font_sizes[ $f['slug'] ] = array( 'slug' => $f['slug'], 'size' => $f['size'], 'name' => $f['name'] ?? '' );
					}
				}
			}

			foreach ( (array) ( $raw['settings']['spacing']['spacingSizes'] ?? array() ) as $s ) {
				if ( is_array( $s ) && isset( $s['slug'], $s['size'] ) ) {
					$spacing[ $s['slug'] ] = array( 'slug' => $s['slug'], 'size' => $s['size'], 'name' => $s['name'] ?? '' );
				}
			}
		}

		// ── Registered block patterns ──
		$patterns = array();
		if ( class_exists( 'WP_Block_Patterns_Registry' ) ) {
			foreach ( \WP_Block_Patterns_Registry::get_instance()->get_all_registered() as $p ) {
				$patterns[] = array( 'name' => $p['name'] ?? '', 'title' => $p['title'] ?? '', 'categories' => $p['categories'] ?? array() );
			}
		}

		// ── Registered block styles ──
		$block_styles = array();
		if ( class_exists( 'WP_Block_Styles_Registry' ) ) {
			foreach ( \WP_Block_Styles_Registry::get_instance()->get_all_registered() as $block_name => $styles ) {
				foreach ( $styles as $s ) {
					$block_styles[] = array( 'block' => $block_name, 'name' => $s['name'] ?? '', 'label' => $s['label'] ?? '' );
				}
			}
		}

		// ── Template parts ──
		$template_parts = array();
		foreach ( get_posts( array( 'post_type' => 'wp_template_part', 'post_status' => 'publish', 'posts_per_page' => 50 ) ) as $tp ) {
			$template_parts[] = array( 'id' => $tp->ID, 'slug' => $tp->post_name, 'title' => $tp->post_title );
		}

		// ── classNames in recent content ──
		$classnames = array();
		if ( $scan_posts > 0 ) {
			$recent = get_posts( array(
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => $scan_posts,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			) );
			foreach ( $recent as $post ) {
				if ( preg_match_all( '/className\\":\\"([^"]+)\\"/', $post->post_content, $m ) ) {
					foreach ( $m[1] as $cls ) {
						foreach ( explode( ' ', $cls ) as $c ) {
							$c = trim( $c );
							if ( '' !== $c ) {
								$classnames[ $c ] = ( $classnames[ $c ] ?? 0 ) + 1;
							}
						}
					}
				}
			}
			arsort( $classnames );
		}

		return array(
			'success'        => true,
			'theme'          => wp_get_theme()->get_stylesheet(),
			'palette'        => array_values( $palette ),
			'gradients'      => array_values( $gradients ),
			'font_sizes'     => array_values( $font_sizes ),
			'spacing_sizes'  => array_values( $spacing ),
			'patterns'       => $patterns,
			'block_styles'   => $block_styles,
			'template_parts' => $template_parts,
			'classnames'     => $classnames,
		);
	}

	/**
	 * Attach a template post to the active theme (and optional area).
	 *
	 * @param int    $post_id Post ID.
	 * @param string $theme   Theme stylesheet.
	 * @param string $area    Template part area.
	 * @return void
	 */
	private static function assign_template_theme( int $post_id, string $theme, string $area = '' ): void {
		if ( taxonomy_exists( 'wp_theme' ) ) {
			wp_set_object_terms( $post_id, $theme, 'wp_theme' );
		}
		if ( $area && taxonomy_exists( 'wp_template_part_area' ) ) {
			wp_set_object_terms( $post_id, $area, 'wp_template_part_area' );
		}
	}
}
