<?php
/**
 * Content abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Content abilities: posts, pages, categories, tags, media, revisions, search.
 */
class MPC_ClearVibe_WP_Content {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/content-list-posts'          => self::list_posts_ability(),
			'mpc-clearvibe-wp/content-get-post'            => self::get_post_ability( 'post' ),
			'mpc-clearvibe-wp/content-create-post'         => self::create_post_ability( 'post' ),
			'mpc-clearvibe-wp/content-update-post'         => self::update_post_ability( 'post' ),
			'mpc-clearvibe-wp/content-delete-post'         => self::delete_post_ability( 'post' ),
			'mpc-clearvibe-wp/content-list-pages'          => self::list_pages_ability(),
			'mpc-clearvibe-wp/content-get-page'            => self::get_post_ability( 'page' ),
			'mpc-clearvibe-wp/content-create-page'         => self::create_post_ability( 'page' ),
			'mpc-clearvibe-wp/content-update-page'         => self::update_post_ability( 'page' ),
			'mpc-clearvibe-wp/content-delete-page'         => self::delete_post_ability( 'page' ),
			'mpc-clearvibe-wp/content-list-categories'     => self::list_categories_ability(),
			'mpc-clearvibe-wp/content-create-category'     => self::create_category_ability(),
			'mpc-clearvibe-wp/content-update-category'     => self::update_category_ability(),
			'mpc-clearvibe-wp/content-list-tags'           => self::list_tags_ability(),
			'mpc-clearvibe-wp/content-create-tag'          => self::create_tag_ability(),
			'mpc-clearvibe-wp/content-update-tag'          => self::update_tag_ability(),
			'mpc-clearvibe-wp/content-get-term'            => self::get_term_ability(),
			'mpc-clearvibe-wp/content-list-media'          => self::list_media_ability(),
			'mpc-clearvibe-wp/content-upload-media'        => self::upload_media_ability(),
			'mpc-clearvibe-wp/content-upload-media-base64' => self::upload_media_base64_ability(),
			'mpc-clearvibe-wp/content-set-featured-image'  => self::set_featured_image_ability(),
			'mpc-clearvibe-wp/content-assign-terms'        => self::assign_terms_ability(),
			'mpc-clearvibe-wp/content-remove-terms'        => self::remove_terms_ability(),
			'mpc-clearvibe-wp/content-delete-term'         => self::delete_term_ability(),
			'mpc-clearvibe-wp/content-list-revisions'      => self::list_revisions_ability(),
			'mpc-clearvibe-wp/content-get-revision'        => self::get_revision_ability(),
			'mpc-clearvibe-wp/content-restore-revision'    => self::restore_revision_ability(),
			'mpc-clearvibe-wp/content-patch-post'          => self::patch_post_ability( 'post' ),
			'mpc-clearvibe-wp/content-patch-page'          => self::patch_post_ability( 'page' ),
			'mpc-clearvibe-wp/content-duplicate'           => self::duplicate_ability(),
			'mpc-clearvibe-wp/content-bulk-update-status'  => self::bulk_update_status_ability(),
			'mpc-clearvibe-wp/content-bulk-delete'         => self::bulk_delete_ability(),
			'mpc-clearvibe-wp/content-search'              => self::search_ability(),
			'mpc-clearvibe-wp/content-list-custom-posts'   => self::list_custom_posts_ability(),
			'mpc-clearvibe-wp/content-get-custom-post'     => self::get_custom_post_ability(),
			'mpc-clearvibe-wp/content-create-custom-post'  => self::create_custom_post_ability(),
			'mpc-clearvibe-wp/content-update-custom-post'  => self::update_custom_post_ability(),
			'mpc-clearvibe-wp/content-delete-custom-post'  => self::delete_custom_post_ability(),
		);
	}

	/* ============================================================
	 * Posts and pages
	 * ============================================================ */

	/**
	 * List posts.
	 *
	 * @return array
	 */
	private static function list_posts_ability(): array {
		return array(
			'label'               => __( 'List Posts', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists WordPress posts with pagination and filters.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::list_input_schema(),
			'output_schema'       => self::list_output_schema(),
			'execute_callback'    => array( __CLASS__, 'list_posts' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::content_meta( true ),
		);
	}

	/**
	 * List pages.
	 *
	 * @return array
	 */
	private static function list_pages_ability(): array {
		return array(
			'label'               => __( 'List Pages', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists WordPress pages with pagination and filters.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::list_input_schema(),
			'output_schema'       => self::list_output_schema(),
			'execute_callback'    => array( __CLASS__, 'list_pages' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_pages' ),
			'meta'                => self::content_meta( true ),
		);
	}

	/**
	 * List input schema.
	 *
	 * @return array
	 */
	private static function list_input_schema(): array {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'per_page' => array(
					'type'        => 'integer',
					'description' => __( 'Number of items per page.', 'mpc-clearvibe-wp' ),
					'default'     => 10,
					'minimum'     => 1,
					'maximum'     => 100,
				),
				'page'     => array(
					'type'        => 'integer',
					'description' => __( 'Page number.', 'mpc-clearvibe-wp' ),
					'default'     => 1,
					'minimum'     => 1,
				),
				'orderby'  => array(
					'type'        => 'string',
					'description' => __( 'Field to order by.', 'mpc-clearvibe-wp' ),
					'default'     => 'date',
					'enum'        => array( 'date', 'title', 'ID', 'modified' ),
				),
				'order'    => array(
					'type'        => 'string',
					'description' => __( 'Sort order.', 'mpc-clearvibe-wp' ),
					'default'     => 'desc',
					'enum'        => array( 'asc', 'desc' ),
				),
				'status'   => array(
					'type'        => 'string',
					'description' => __( 'Post status filter.', 'mpc-clearvibe-wp' ),
					'default'     => 'any',
					'enum'        => array( 'any', 'publish', 'draft', 'future', 'private', 'pending', 'trash' ),
				),
				'author'   => array(
					'type'        => array( 'integer', 'null' ),
					'description' => __( 'Filter by author ID.', 'mpc-clearvibe-wp' ),
					'default'     => null,
				),
			),
			'additionalProperties' => false,
		);
	}

	/**
	 * List output schema.
	 *
	 * @return array
	 */
	private static function list_output_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'success' => array(
					'type'        => 'boolean',
					'description' => __( 'Whether the call succeeded.', 'mpc-clearvibe-wp' ),
				),
				'total'   => array(
					'type'        => 'integer',
					'description' => __( 'Total number of items found.', 'mpc-clearvibe-wp' ),
				),
				'page'    => array(
					'type'        => 'integer',
					'description' => __( 'Current page.', 'mpc-clearvibe-wp' ),
				),
				'pages'   => array(
					'type'        => 'integer',
					'description' => __( 'Total number of pages.', 'mpc-clearvibe-wp' ),
				),
				'items'   => array(
					'type'        => 'array',
					'description' => __( 'List of items.', 'mpc-clearvibe-wp' ),
					'items'       => array(
						'type'       => 'object',
						'properties' => array(
							'id'        => array( 'type' => 'integer' ),
							'title'     => array( 'type' => 'string' ),
							'url'       => array( 'type' => 'string' ),
							'status'    => array( 'type' => 'string' ),
							'author'    => array( 'type' => 'integer' ),
							'date'      => array( 'type' => 'string' ),
							'modified'  => array( 'type' => 'string' ),
						),
					),
				),
			),
			'required'   => array( 'success', 'items' ),
		);
	}

	/**
	 * Get a post or page.
	 *
	 * @param string $post_type Post type.
	 * @return array
	 */
	private static function get_post_ability( string $post_type ): array {
		$label       = 'post' === $post_type ? __( 'Get Post', 'mpc-clearvibe-wp' ) : __( 'Get Page', 'mpc-clearvibe-wp' );
		$description = 'post' === $post_type ? __( 'Retrieves a single post by ID.', 'mpc-clearvibe-wp' ) : __( 'Retrieves a single page by ID.', 'mpc-clearvibe-wp' );
		$cap         = 'post' === $post_type ? 'edit_post' : 'edit_page';

		return array(
			'label'               => $label,
			'description'         => $description,
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the item.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::item_output_schema(),
			'execute_callback'    => array( __CLASS__, 'get_post' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( $cap, 'id' ),
			'meta'                => self::content_meta( true ),
		);
	}

	/**
	 * Create post/page.
	 *
	 * @param string $post_type Post type.
	 * @return array
	 */
	private static function create_post_ability( string $post_type ): array {
		$label       = 'post' === $post_type ? __( 'Create Post', 'mpc-clearvibe-wp' ) : __( 'Create Page', 'mpc-clearvibe-wp' );
		$description = 'post' === $post_type ? __( 'Creates a new post.', 'mpc-clearvibe-wp' ) : __( 'Creates a new page.', 'mpc-clearvibe-wp' );
		$cap         = 'post' === $post_type ? 'publish_posts' : 'publish_pages';

		return array(
			'label'               => $label,
			'description'         => $description,
			'category'            => 'content',
			'input_schema'        => self::post_input_schema( $post_type, true ),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'create_' . $post_type ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( $cap ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Update post/page.
	 *
	 * @param string $post_type Post type.
	 * @return array
	 */
	private static function update_post_ability( string $post_type ): array {
		$label       = 'post' === $post_type ? __( 'Update Post', 'mpc-clearvibe-wp' ) : __( 'Update Page', 'mpc-clearvibe-wp' );
		$description = 'post' === $post_type ? __( 'Updates an existing post.', 'mpc-clearvibe-wp' ) : __( 'Updates an existing page.', 'mpc-clearvibe-wp' );
		$cap         = 'post' === $post_type ? 'edit_post' : 'edit_page';

		return array(
			'label'               => $label,
			'description'         => $description,
			'category'            => 'content',
			'input_schema'        => self::post_input_schema( $post_type, false ),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'update_' . $post_type ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( $cap, 'id' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Delete post/page.
	 *
	 * @param string $post_type Post type.
	 * @return array
	 */
	private static function delete_post_ability( string $post_type ): array {
		$label       = 'post' === $post_type ? __( 'Delete Post', 'mpc-clearvibe-wp' ) : __( 'Delete Page', 'mpc-clearvibe-wp' );
		$description = 'post' === $post_type ? __( 'Moves a post to trash or deletes it permanently.', 'mpc-clearvibe-wp' ) : __( 'Moves a page to trash or deletes it permanently.', 'mpc-clearvibe-wp' );
		$cap         = 'post' === $post_type ? 'delete_post' : 'delete_page';

		return array(
			'label'               => $label,
			'description'         => $description,
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'    => array(
						'type'        => 'integer',
						'description' => __( 'ID of the item.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'force' => array(
						'type'        => 'boolean',
						'description' => __( 'Skip trash and delete permanently.', 'mpc-clearvibe-wp' ),
						'default'     => false,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'delete_post' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( $cap, 'id' ),
			'meta'                => self::content_meta( false, true ),
		);
	}

	/**
	 * Post input schema.
	 *
	 * @param string  $post_type Post type.
	 * @param boolean $create    Whether this is a create schema.
	 * @return array
	 */
	private static function post_input_schema( string $post_type, bool $create ): array {
		$properties = array(
			'id'         => array(
				'type'        => 'integer',
				'description' => __( 'ID of the item.', 'mpc-clearvibe-wp' ),
				'minimum'     => 1,
			),
			'post_type'  => array(
				'type'        => 'string',
				'description' => __( 'Post type. Only used internally; leave empty to use the ability default.', 'mpc-clearvibe-wp' ),
				'enum'        => array( 'post', 'page' ),
				'default'     => $post_type,
			),
			'title'      => array(
				'type'        => 'string',
				'description' => __( 'Title.', 'mpc-clearvibe-wp' ),
			),
			'content'    => array(
				'type'        => 'string',
				'description' => __( 'Content.', 'mpc-clearvibe-wp' ),
			),
			'excerpt'    => array(
				'type'        => 'string',
				'description' => __( 'Excerpt.', 'mpc-clearvibe-wp' ),
			),
			'status'     => array(
				'type'        => 'string',
				'description' => __( 'Post status.', 'mpc-clearvibe-wp' ),
				'enum'        => array( 'draft', 'publish', 'future', 'private', 'pending' ),
			),
			'template'   => array(
				'type'        => 'string',
				'description' => __( 'Page template slug or "default".', 'mpc-clearvibe-wp' ),
			),
			'author'     => array(
				'type'        => 'integer',
				'description' => __( 'Author user ID.', 'mpc-clearvibe-wp' ),
				'minimum'     => 1,
			),
			'categories' => array(
				'type'        => 'array',
				'description' => __( 'Category IDs or slugs.', 'mpc-clearvibe-wp' ),
				'items'       => array(
					'type' => array( 'integer', 'string' ),
				),
			),
			'tags'       => array(
				'type'        => 'array',
				'description' => __( 'Tag IDs or slugs.', 'mpc-clearvibe-wp' ),
				'items'       => array(
					'type' => array( 'integer', 'string' ),
				),
			),
			'meta'       => array(
				'type'        => 'object',
				'description' => __( 'Custom fields as key-value pairs.', 'mpc-clearvibe-wp' ),
				'additionalProperties' => true,
			),
		);

		if ( $create ) {
			unset( $properties['id'] );
		} else {
			$properties['id']['description'] = __( 'ID of the item to update.', 'mpc-clearvibe-wp' );
		}

		if ( ! $create ) {
			$properties['content_write_mode'] = array(
				'type'        => 'string',
				'description' => __( 'Set to "full_rebuild" to overwrite page-builder markup. Default is "guarded".', 'mpc-clearvibe-wp' ),
				'enum'        => array( 'guarded', 'full_rebuild' ),
				'default'     => 'guarded',
			);
			$properties['allow_design_markup_loss'] = array(
				'type'        => 'boolean',
				'description' => __( 'Allow content update even if it removes detected design markup (Gutenberg layout blocks, GenerateBlocks). Use only when intentionally simplifying the page.', 'mpc-clearvibe-wp' ),
				'default'     => false,
			);
		}

		$properties['dry_run'] = array(
			'type'        => 'boolean',
			'description' => __( 'When dry run is enabled in settings, return a preview instead of persisting changes.', 'mpc-clearvibe-wp' ),
			'default'     => false,
		);

		$properties['design_dirty'] = array(
			'type'        => 'boolean',
			'description' => __( 'Acknowledge that the markup intentionally uses inline styles despite lint warnings. Required to persist content flagged by design lint.', 'mpc-clearvibe-wp' ),
			'default'     => false,
		);
		$properties['design_dirty_reason'] = array(
			'type'        => 'string',
			'description' => __( 'Why dirty markup is justified (one-off section, no preset exists, etc.). Required when design_dirty is true.', 'mpc-clearvibe-wp' ),
		);

		$schema = array(
			'type'                 => 'object',
			'properties'           => $properties,
			'additionalProperties' => false,
		);

		if ( ! $create ) {
			$schema['minProperties'] = 2;
			$schema['required']      = array( 'id' );
		} else {
			$schema['required'] = array( 'title' );
		}

		return $schema;
	}

	/**
	 * Custom post type list input schema.
	 *
	 * @return array
	 */
	private static function custom_post_list_input_schema(): array {
		$schema = self::list_input_schema();

		$schema['properties'] = array_merge(
			array(
				'post_type' => array(
					'type'        => 'string',
					'description' => __( 'Registered post type slug.', 'mpc-clearvibe-wp' ),
					'minLength'   => 1,
				),
			),
			$schema['properties']
		);
		$schema['required'] = array( 'post_type' );

		return $schema;
	}

	/**
	 * Custom post input schema.
	 *
	 * @param boolean $id_only  Whether only the ID is required (delete/get).
	 * @param boolean $requires_id Whether the schema requires an ID.
	 * @return array
	 */
	private static function custom_post_input_schema( bool $id_only = false, bool $requires_id = false ): array {
		// id_only needs the non-create schema so the "id" property exists.
		$schema = self::post_input_schema( 'post', $id_only ? false : ! $requires_id );

		$schema['properties']['post_type'] = array(
			'type'        => 'string',
			'description' => __( 'Registered post type slug.', 'mpc-clearvibe-wp' ),
			'minLength'   => 1,
		);
		$schema['properties']['post_type']['default'] = 'post';
		unset( $schema['properties']['post_type']['enum'] );

		if ( $id_only ) {
			$schema['properties'] = array(
				'id'        => $schema['properties']['id'],
				'post_type' => $schema['properties']['post_type'],
				'force'     => array(
					'type'        => 'boolean',
					'description' => __( 'Skip trash and delete permanently.', 'mpc-clearvibe-wp' ),
					'default'     => false,
				),
			);
			$schema['required'] = array( 'id' );
			unset( $schema['minProperties'] );
		} else {
			$schema['required'] = $requires_id ? array( 'id', 'post_type' ) : array( 'title', 'post_type' );
		}

		return $schema;
	}

	/**
	 * Item output schema.
	 *
	 * @return array
	 */
	private static function item_output_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'success' => array( 'type' => 'boolean' ),
				'id'      => array( 'type' => 'integer' ),
				'title'   => array( 'type' => 'string' ),
				'content' => array( 'type' => 'string' ),
				'excerpt' => array( 'type' => 'string' ),
				'status'  => array( 'type' => 'string' ),
				'url'     => array( 'type' => 'string' ),
				'author'  => array( 'type' => 'integer' ),
				'date'    => array( 'type' => 'string' ),
			),
			'required'   => array( 'success' ),
		);
	}

	/**
	 * Post CRUD output schema.
	 *
	 * @return array
	 */
	private static function post_crud_output_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'success' => array( 'type' => 'boolean' ),
				'id'      => array( 'type' => 'integer' ),
				'url'     => array( 'type' => 'string' ),
				'status'  => array( 'type' => 'string' ),
				'message' => array( 'type' => 'string' ),
			),
			'required'   => array( 'success', 'message' ),
		);
	}

	/**
	 * Meta for content abilities.
	 *
	 * @param boolean $readonly    Whether the ability is read-only.
	 * @param boolean $destructive Whether the ability is destructive.
	 * @return array
	 */
	private static function content_meta( bool $readonly = false, bool $destructive = false, bool $idempotent = false ): array {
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
	 * Taxonomies
	 * ============================================================ */

	/**
	 * List categories.
	 *
	 * @return array
	 */
	private static function list_categories_ability(): array {
		return array(
			'label'               => __( 'List Categories', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists WordPress categories.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::taxonomy_list_input_schema(),
			'output_schema'       => self::term_list_output_schema(),
			'execute_callback'    => array( __CLASS__, 'list_categories' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_categories' ),
			'meta'                => self::content_meta( true ),
		);
	}

	/**
	 * Create category.
	 *
	 * @return array
	 */
	private static function create_category_ability(): array {
		return array(
			'label'               => __( 'Create Category', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a new category.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::term_input_schema( false, 'category' ),
			'output_schema'       => self::term_output_schema(),
			'execute_callback'    => array( __CLASS__, 'create_category' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_categories' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Update category.
	 *
	 * @return array
	 */
	private static function update_category_ability(): array {
		return array(
			'label'               => __( 'Update Category', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates an existing category.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::term_input_schema( true, 'category' ),
			'output_schema'       => self::term_output_schema(),
			'execute_callback'    => array( __CLASS__, 'update_category' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_categories' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * List tags.
	 *
	 * @return array
	 */
	private static function list_tags_ability(): array {
		return array(
			'label'               => __( 'List Tags', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists WordPress tags.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::taxonomy_list_input_schema(),
			'output_schema'       => self::term_list_output_schema(),
			'execute_callback'    => array( __CLASS__, 'list_tags' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_categories' ),
			'meta'                => self::content_meta( true ),
		);
	}

	/**
	 * Create tag.
	 *
	 * @return array
	 */
	private static function create_tag_ability(): array {
		return array(
			'label'               => __( 'Create Tag', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a new tag.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::term_input_schema(),
			'output_schema'       => self::term_output_schema(),
			'execute_callback'    => array( __CLASS__, 'create_tag' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_categories' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Update tag.
	 *
	 * @return array
	 */
	private static function update_tag_ability(): array {
		return array(
			'label'               => __( 'Update Tag', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates an existing tag.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::term_input_schema( true ),
			'output_schema'       => self::term_output_schema(),
			'execute_callback'    => array( __CLASS__, 'update_tag' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_categories' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Get term.
	 *
	 * @return array
	 */
	private static function get_term_ability(): array {
		return array(
			'label'               => __( 'Get Term', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Gets a single taxonomy term with its description.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'       => array(
						'type'        => 'integer',
						'description' => __( 'Term ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'taxonomy' => array(
						'type'        => 'string',
						'description' => __( 'Taxonomy name.', 'mpc-clearvibe-wp' ),
						'default'     => 'category',
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::term_get_output_schema(),
			'execute_callback'    => array( __CLASS__, 'get_term' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_categories' ),
			'meta'                => self::content_meta( true ),
		);
	}

	/**
	 * Term get output schema.
	 *
	 * @return array
	 */
	private static function term_get_output_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'success'     => array( 'type' => 'boolean' ),
				'id'          => array( 'type' => 'integer' ),
				'taxonomy'    => array( 'type' => 'string' ),
				'name'        => array( 'type' => 'string' ),
				'slug'        => array( 'type' => 'string' ),
				'description' => array( 'type' => 'string' ),
				'count'       => array( 'type' => 'integer' ),
				'parent'      => array( 'type' => 'integer' ),
			),
			'required'   => array( 'success', 'id' ),
		);
	}

	/**
	 * Taxonomy list input schema.
	 *
	 * @return array
	 */
	private static function taxonomy_list_input_schema(): array {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'per_page'    => array(
					'type'        => 'integer',
					'description' => __( 'Number of items per page.', 'mpc-clearvibe-wp' ),
					'default'     => 50,
					'minimum'     => 1,
					'maximum'     => 100,
				),
				'page'        => array(
					'type'        => 'integer',
					'description' => __( 'Page number.', 'mpc-clearvibe-wp' ),
					'default'     => 1,
					'minimum'     => 1,
				),
				'orderby'     => array(
					'type'        => 'string',
					'description' => __( 'Field to order by.', 'mpc-clearvibe-wp' ),
					'default'     => 'name',
					'enum'        => array( 'name', 'id', 'slug', 'count' ),
				),
				'order'       => array(
					'type'        => 'string',
					'description' => __( 'Sort order.', 'mpc-clearvibe-wp' ),
					'default'     => 'asc',
					'enum'        => array( 'asc', 'desc' ),
				),
				'hide_empty'  => array(
					'type'        => 'boolean',
					'description' => __( 'Hide empty terms.', 'mpc-clearvibe-wp' ),
					'default'     => false,
				),
				'search'      => array(
					'type'        => 'string',
					'description' => __( 'Search term.', 'mpc-clearvibe-wp' ),
				),
			),
			'additionalProperties' => false,
		);
	}

	/**
	 * Term input schema.
	 *
	 * @param boolean $update Whether this is an update schema.
	 * @param string  $type   Term type: 'category' or 'post_tag'.
	 * @return array
	 */
	private static function term_input_schema( bool $update = false, string $type = 'post_tag' ): array {
		$properties = array(
			'name'        => array(
				'type'        => 'string',
				'description' => __( 'Term name.', 'mpc-clearvibe-wp' ),
				'minLength'   => 1,
			),
			'slug'        => array(
				'type'        => 'string',
				'description' => __( 'Term slug.', 'mpc-clearvibe-wp' ),
			),
			'description' => array(
				'type'        => 'string',
				'description' => __( 'Term description.', 'mpc-clearvibe-wp' ),
			),
		);

		if ( 'category' === $type ) {
			$properties['parent'] = array(
				'type'        => 'integer',
				'description' => __( 'Parent category ID.', 'mpc-clearvibe-wp' ),
				'default'     => 0,
			);
		}

		if ( $update ) {
			$properties = array_merge(
				array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Term ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				$properties
			);
		}

		$schema = array(
			'type'                 => 'object',
			'properties'           => $properties,
			'additionalProperties' => false,
		);

		if ( $update ) {
			$schema['required'] = array( 'id' );
		} else {
			$schema['required'] = array( 'name' );
		}

		return $schema;
	}

	/**
	 * Term list output schema.
	 *
	 * @return array
	 */
	private static function term_list_output_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'success' => array( 'type' => 'boolean' ),
				'total'   => array( 'type' => 'integer' ),
				'items'   => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'id'          => array( 'type' => 'integer' ),
							'name'        => array( 'type' => 'string' ),
							'slug'        => array( 'type' => 'string' ),
							'description' => array( 'type' => 'string' ),
							'count'       => array( 'type' => 'integer' ),
						),
					),
				),
			),
			'required'   => array( 'success', 'items' ),
		);
	}

	/**
	 * Term output schema.
	 *
	 * @return array
	 */
	private static function term_output_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'success'     => array( 'type' => 'boolean' ),
				'id'          => array( 'type' => 'integer' ),
				'name'        => array( 'type' => 'string' ),
				'slug'        => array( 'type' => 'string' ),
				'description' => array( 'type' => 'string' ),
				'message'     => array( 'type' => 'string' ),
			),
			'required'   => array( 'success', 'message' ),
		);
	}

	/* ============================================================
	 * Media
	 * ============================================================ */

	/**
	 * List media.
	 *
	 * @return array
	 */
	private static function list_media_ability(): array {
		return array(
			'label'               => __( 'List Media', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists media attachments.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'per_page'  => array(
						'type'        => 'integer',
						'description' => __( 'Number of items per page.', 'mpc-clearvibe-wp' ),
						'default'     => 10,
						'minimum'     => 1,
						'maximum'     => 100,
					),
					'page'      => array(
						'type'        => 'integer',
						'description' => __( 'Page number.', 'mpc-clearvibe-wp' ),
						'default'     => 1,
						'minimum'     => 1,
					),
					'mime_type' => array(
						'type'        => 'string',
						'description' => __( 'MIME type filter, e.g. image.', 'mpc-clearvibe-wp' ),
						'default'     => '',
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => self::list_output_schema(),
			'execute_callback'    => array( __CLASS__, 'list_media' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'upload_files' ),
			'meta'                => self::content_meta( true ),
		);
	}

	/* ============================================================
	 * Revisions
	 * ============================================================ */

	/**
	 * List revisions.
	 *
	 * @return array
	 */
	private static function list_revisions_ability(): array {
		return array(
			'label'               => __( 'List Revisions', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists revisions for a post or page.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the post or page.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'post_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'post_id'   => array( 'type' => 'integer' ),
					'revisions' => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'id'       => array( 'type' => 'integer' ),
								'date'     => array( 'type' => 'string' ),
								'author'   => array( 'type' => 'integer' ),
								'title'    => array( 'type' => 'string' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'revisions' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_revisions' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'post_id' ),
			'meta'                => self::content_meta( true ),
		);
	}

	/**
	 * Get revision.
	 *
	 * @return array
	 */
	private static function get_revision_ability(): array {
		return array(
			'label'               => __( 'Get Revision', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Retrieves a single revision by ID.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the revision.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::item_output_schema(),
			'execute_callback'    => array( __CLASS__, 'get_revision' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'id' ),
			'meta'                => self::content_meta( true ),
		);
	}

	/**
	 * Restore revision.
	 *
	 * @return array
	 */
	private static function restore_revision_ability(): array {
		return array(
			'label'               => __( 'Restore Revision', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Restores a post or page to a specific revision.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the revision.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'restore_revision' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'id' ),
			'meta'                => self::content_meta(),
		);
	}

	/* ============================================================
	 * Patch and search
	 * ============================================================ */

	/**
	 * Patch a post or page.
	 *
	 * @param string $post_type Post type.
	 * @return array
	 */
	private static function patch_post_ability( string $post_type ): array {
		$label       = 'post' === $post_type ? __( 'Patch Post', 'mpc-clearvibe-wp' ) : __( 'Patch Page', 'mpc-clearvibe-wp' );
		$description = 'post' === $post_type ? __( 'Find and replace text in a post.', 'mpc-clearvibe-wp' ) : __( 'Find and replace text in a page.', 'mpc-clearvibe-wp' );
		$cap         = 'post' === $post_type ? 'edit_post' : 'edit_page';

		return array(
			'label'               => $label,
			'description'         => $description,
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'      => array(
						'type'        => 'integer',
						'description' => __( 'ID of the item.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'find'    => array(
						'type'        => 'string',
						'description' => __( 'Text or pattern to find.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'replace' => array(
						'type'        => 'string',
						'description' => __( 'Replacement text.', 'mpc-clearvibe-wp' ),
					),
					'regex'   => array(
						'type'        => 'boolean',
						'description' => __( 'Treat find as a regular expression. Patterns are limited to 200 characters.', 'mpc-clearvibe-wp' ),
						'default'     => false,
					),
					'dry_run' => array(
						'type'        => 'boolean',
						'description' => __( 'When dry run is enabled in settings, return a preview instead of persisting changes.', 'mpc-clearvibe-wp' ),
						'default'     => false,
					),
				),
				'required'             => array( 'id', 'find' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'patch_post' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( $cap, 'id' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Search content.
	 *
	 * @return array
	 */
	private static function search_ability(): array {
		return array(
			'label'               => __( 'Search', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Searches posts and pages by content.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'query'     => array(
						'type'        => 'string',
						'description' => __( 'Search query.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'post_type' => array(
						'type'        => array( 'string', 'array' ),
						'description' => __( 'Post types to search.', 'mpc-clearvibe-wp' ),
						'default'     => 'any',
						'items'       => array( 'type' => 'string' ),
					),
					'per_page'  => array(
						'type'        => 'integer',
						'description' => __( 'Number of results per page.', 'mpc-clearvibe-wp' ),
						'default'     => 10,
						'minimum'     => 1,
						'maximum'     => 100,
					),
					'page'      => array(
						'type'        => 'integer',
						'description' => __( 'Page number.', 'mpc-clearvibe-wp' ),
						'default'     => 1,
						'minimum'     => 1,
					),
				),
				'required'             => array( 'query' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::list_output_schema(),
			'execute_callback'    => array( __CLASS__, 'search' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::content_meta( true ),
		);
	}

	/**
	 * List custom posts.
	 *
	 * @return array
	 */
	private static function list_custom_posts_ability(): array {
		return array(
			'label'               => __( 'List Custom Posts', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists posts of any registered post type.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::custom_post_list_input_schema(),
			'output_schema'       => self::list_output_schema(),
			'execute_callback'    => array( __CLASS__, 'list_custom_posts' ),
			'permission_callback' => array( __CLASS__, 'check_custom_post_type_cap' ),
			'meta'                => self::content_meta( true ),
		);
	}

	/**
	 * Get custom post.
	 *
	 * @return array
	 */
	private static function get_custom_post_ability(): array {
		return array(
			'label'               => __( 'Get Custom Post', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Gets a single post of any registered post type.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::custom_post_input_schema( true ),
			'output_schema'       => self::item_output_schema(),
			'execute_callback'    => array( __CLASS__, 'get_custom_post' ),
			'permission_callback' => array( __CLASS__, 'check_custom_post_object_cap' ),
			'meta'                => self::content_meta( true ),
		);
	}

	/**
	 * Create custom post.
	 *
	 * @return array
	 */
	private static function create_custom_post_ability(): array {
		return array(
			'label'               => __( 'Create Custom Post', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Creates a new post of any registered post type.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::custom_post_input_schema( false ),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'create_custom_post' ),
			'permission_callback' => array( __CLASS__, 'check_custom_post_type_create_cap' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Update custom post.
	 *
	 * @return array
	 */
	private static function update_custom_post_ability(): array {
		return array(
			'label'               => __( 'Update Custom Post', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates an existing post of any registered post type.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::custom_post_input_schema( false, true ),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'update_custom_post' ),
			'permission_callback' => array( __CLASS__, 'check_custom_post_object_cap' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Delete custom post.
	 *
	 * @return array
	 */
	private static function delete_custom_post_ability(): array {
		return array(
			'label'               => __( 'Delete Custom Post', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Moves a post of any registered post type to trash or deletes it permanently.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => self::custom_post_input_schema( true, false ),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'delete_post' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'delete_post', 'id' ),
			'meta'                => self::content_meta( false, true ),
		);
	}

	/**
	 * Duplicate post or page.
	 *
	 * @return array
	 */
	private static function duplicate_ability(): array {
		return array(
			'label'               => __( 'Duplicate Post', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Duplicates a post or page.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'    => array(
						'type'        => 'integer',
						'description' => __( 'Post or page ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'title' => array(
						'type'        => 'string',
						'description' => __( 'Optional new title.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'duplicate_post' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'id' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Bulk update status.
	 *
	 * @return array
	 */
	private static function bulk_update_status_ability(): array {
		return array(
			'label'               => __( 'Bulk Update Status', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Updates the status of multiple posts or pages.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'ids'    => array(
						'type'        => 'array',
						'description' => __( 'Post or page IDs.', 'mpc-clearvibe-wp' ),
						'items'       => array( 'type' => 'integer' ),
						'minItems'    => 1,
					),
					'status' => array(
						'type'        => 'string',
						'description' => __( 'New post status.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'ids', 'status' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'bulk_update_status' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_others_posts' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Bulk delete.
	 *
	 * @return array
	 */
	private static function bulk_delete_ability(): array {
		return array(
			'label'               => __( 'Bulk Delete', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Moves multiple posts or pages to trash or deletes them permanently.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'ids'   => array(
						'type'        => 'array',
						'description' => __( 'Post or page IDs.', 'mpc-clearvibe-wp' ),
						'items'       => array( 'type' => 'integer' ),
						'minItems'    => 1,
					),
					'force' => array(
						'type'        => 'boolean',
						'description' => __( 'Delete permanently instead of trash.', 'mpc-clearvibe-wp' ),
						'default'     => false,
					),
				),
				'required'             => array( 'ids' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'bulk_delete' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'delete_others_posts' ),
			'meta'                => self::content_meta( false, true ),
		);
	}

	/* ============================================================
	 * Execute callbacks
	 * ============================================================ */

	/**
	 * Normalized input.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	private static function input( $input = null ): array {
		return is_array( $input ) ? $input : array();
	}

	/**
	 * Build WP_Query args from input.
	 *
	 * @param mixed  $input Input data.
	 * @param string $post_type Post type.
	 * @return array
	 */
	private static function query_args( $input, string $post_type ): array {
		$input   = self::input( $input );
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 10;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;
		$orderby  = isset( $input['orderby'] ) ? sanitize_text_field( $input['orderby'] ) : 'date';
		$order    = isset( $input['order'] ) ? strtoupper( sanitize_text_field( $input['order'] ) ) : 'DESC';
		$status   = isset( $input['status'] ) ? sanitize_text_field( $input['status'] ) : 'any';

		$args = array(
			'post_type'      => $post_type,
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => $orderby,
			'order'          => $order,
			'post_status'    => $status,
			'perm'           => 'editable',
			'no_found_rows'  => false,
		);

		if ( isset( $input['author'] ) && null !== $input['author'] ) {
			$args['author'] = (int) $input['author'];
		}

		return $args;
	}

	/**
	 * Format a post for output.
	 *
	 * @param \WP_Post $post Post object.
	 * @return array
	 */
	private static function format_post( \WP_Post $post ): array {
		return array(
			'id'       => (int) $post->ID,
			'title'    => $post->post_title,
			'url'      => get_permalink( $post->ID ),
			'status'   => $post->post_status,
			'author'   => (int) $post->post_author,
			'date'     => $post->post_date,
			'modified' => $post->post_modified,
		);
	}

	/**
	 * List posts.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_posts( $input = null ): array {
		return self::list_posts_of_type( $input, 'post' );
	}

	/**
	 * List pages.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_pages( $input = null ): array {
		return self::list_posts_of_type( $input, 'page' );
	}

	/**
	 * List posts of a given type.
	 *
	 * @param mixed  $input Input data.
	 * @param string $post_type Post type.
	 * @return array
	 */
	private static function list_posts_of_type( $input, string $post_type ): array {
		$args  = self::query_args( $input, $post_type );
		$query = new \WP_Query( $args );

		$items = array();
		foreach ( $query->posts as $post ) {
			$items[] = self::format_post( $post );
		}

		return array(
			'success' => true,
			'total'   => (int) $query->found_posts,
			'page'    => (int) $args['paged'],
			'pages'   => (int) $query->max_num_pages,
			'items'   => $items,
		);
	}

	/**
	 * Get a post or page.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_post( $input = null ): array|\WP_Error {
		$input = self::input( $input );
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$post = get_post( $id );
		if ( ! $post ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Item not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'id'      => (int) $post->ID,
			'title'   => $post->post_title,
			'content' => $post->post_content,
			'excerpt' => $post->post_excerpt,
			'status'  => $post->post_status,
			'url'     => get_permalink( $post->ID ),
			'author'  => (int) $post->post_author,
			'date'    => $post->post_date,
		);
	}

	/**
	 * Enforce the design-lint gate: dirty markup requires explicit acknowledgement.
	 *
	 * @param array $warnings Lint warnings from Security::design_lint_blocks().
	 * @param array $input    Ability input.
	 * @return true|\WP_Error
	 */
	private static function design_gate( array $warnings, array $input ) {
		if ( empty( $warnings ) ) {
			return true;
		}

		$dirty = ! empty( $input['design_dirty'] );
		if ( $dirty && '' !== trim( (string) ( $input['design_dirty_reason'] ?? '' ) ) ) {
			return true;
		}

		return new \WP_Error(
			'mpc_clearvibe_wp_design_dirty',
			__( 'Block markup failed design lint (non-canonical markup, classes that do not match block attrs, inline styles duplicating palette tokens, or repeated spacing signatures). Either refactor to presets/classes, or retry with design_dirty=true and design_dirty_reason.', 'mpc-clearvibe-wp' ),
			array( 'warnings' => $warnings )
		);
	}

	/**
	 * Build a dry-run response.
	 *
	 * @param string $message Message to include.
	 * @param array  $preview Post array preview.
	 * @return array
	 */
	private static function dry_run_response( string $message, array $preview ): array {
		return array(
			'success'  => true,
			'dry_run'  => true,
			'message'  => $message,
			'preview'  => $preview,
		);
	}

	/**
	 * Create a post or page.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_post( $input = null ): array|\WP_Error {
		$input    = self::input( $input );
		$postarr  = self::build_postarr( $input, true, 'post' );

		if ( 'page' === $postarr['post_type'] && ! empty( $postarr['page_template'] ) ) {
			$template = MPC_ClearVibe_WP_Security::validate_page_template( (string) $postarr['page_template'] );
			if ( is_wp_error( $template ) ) {
				return $template;
			}
		}

		if ( MPC_ClearVibe_WP_Security::is_dry_run_request( $input ) ) {
			return self::dry_run_response( __( 'Item would be created.', 'mpc-clearvibe-wp' ), $postarr );
		}

		$preflight = MPC_ClearVibe_WP_Security::content_preflight( $postarr, 0, $input );
		if ( is_wp_error( $preflight ) ) {
			return $preflight;
		}

		$design_warnings = array();
		if ( isset( $input['content'] ) && is_string( $input['content'] ) ) {
			$design_warnings = MPC_ClearVibe_WP_Security::design_lint_blocks( $input['content'] );
		}
		$design_gate = self::design_gate( $design_warnings, $input );
		if ( is_wp_error( $design_gate ) ) {
			return $design_gate;
		}

		$post_id  = wp_insert_post( $postarr, true );

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		if ( 0 === $post_id ) {
			return new \WP_Error( 'simple_press_mpc_create_failed', __( 'Failed to create item.', 'mpc-clearvibe-wp' ) );
		}

		$target_status = $postarr['post_status'] ?? '';
		$read_back     = MPC_ClearVibe_WP_Security::read_back_content_status( $post_id, $target_status );
		if ( is_wp_error( $read_back ) ) {
			return $read_back;
		}

		if ( ! empty( $input['meta'] ) && is_array( $input['meta'] ) ) {
			self::apply_post_meta( $post_id, $input['meta'] );
		}

		$response = array(
			'success' => true,
			'id'      => (int) $post_id,
			'url'     => get_permalink( $post_id ),
			'status'  => get_post_status( $post_id ),
			'message' => __( 'Item created.', 'mpc-clearvibe-wp' ),
		);
		if ( $design_warnings ) {
			$response['warnings']           = $design_warnings;
			$response['design_dirty']       = true;
			$response['design_dirty_reason'] = sanitize_text_field( (string) ( $input['design_dirty_reason'] ?? '' ) );
		}
		return $response;
	}

	/**
	 * Create a page.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_page( $input = null ): array|\WP_Error {
		$input            = self::input( $input );
		$input['post_type'] = 'page';
		return self::create_post( $input );
	}

	/**
	 * Update a post or page.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_post( $input = null ): array|\WP_Error {
		$input = self::input( $input );
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		if ( $id <= 0 || ! get_post( $id ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Item not found.', 'mpc-clearvibe-wp' ) );
		}

		$guard = MPC_ClearVibe_WP_Security::require_content_write_allowed( $id, $input );
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}

		$post        = get_post( $id );
		$post_type   = $post ? $post->post_type : 'post';
		$postarr     = self::build_postarr( $input, false, $post_type );
		$postarr['ID'] = $id;

		// Clear stale invalid template metadata before content writes.
		MPC_ClearVibe_WP_Security::normalize_assigned_template( $id, $post_type );

		if ( 'page' === $post_type && ! empty( $postarr['page_template'] ) ) {
			$template = MPC_ClearVibe_WP_Security::validate_page_template( (string) $postarr['page_template'] );
			if ( is_wp_error( $template ) ) {
				return $template;
			}
		}

		if ( MPC_ClearVibe_WP_Security::is_dry_run_request( $input ) ) {
			return self::dry_run_response( __( 'Item would be updated.', 'mpc-clearvibe-wp' ), $postarr );
		}

		$lock = MPC_ClearVibe_WP_Security::acquire_post_write_lock( $id );
		if ( is_wp_error( $lock ) ) {
			return $lock;
		}

		try {
			return MPC_ClearVibe_WP_Security::with_translation_guard(
				$id,
				static function () use ( $id, $postarr, $input ) {
					$preflight = MPC_ClearVibe_WP_Security::content_preflight( $postarr, $id, $input );
					if ( is_wp_error( $preflight ) ) {
						return $preflight;
					}

					$design_warnings = array();
					if ( isset( $input['content'] ) && is_string( $input['content'] ) ) {
						$design_warnings = MPC_ClearVibe_WP_Security::design_lint_blocks( $input['content'] );
					}
					$design_gate = self::design_gate( $design_warnings, $input );
					if ( is_wp_error( $design_gate ) ) {
						return $design_gate;
					}

					$updated_id = wp_update_post( $postarr, true );

					if ( is_wp_error( $updated_id ) ) {
						return $updated_id;
					}

					$target_status = $postarr['post_status'] ?? '';
					$read_back     = MPC_ClearVibe_WP_Security::read_back_content_status( $updated_id, $target_status );
					if ( is_wp_error( $read_back ) ) {
						return $read_back;
					}

					if ( ! empty( $input['meta'] ) && is_array( $input['meta'] ) ) {
						self::apply_post_meta( $updated_id, $input['meta'] );
					}

					$response = array(
						'success' => true,
						'id'      => (int) $updated_id,
						'url'     => get_permalink( $updated_id ),
						'status'  => get_post_status( $updated_id ),
						'message' => __( 'Item updated.', 'mpc-clearvibe-wp' ),
					);
					if ( $design_warnings ) {
						$response['warnings']           = $design_warnings;
						$response['design_dirty']       = true;
						$response['design_dirty_reason'] = sanitize_text_field( (string) ( $input['design_dirty_reason'] ?? '' ) );
					}
					return $response;
				}
			);
		} finally {
			MPC_ClearVibe_WP_Security::release_post_write_lock( $id, $lock );
		}
	}

	/**
	 * Update a page.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_page( $input = null ): array|\WP_Error {
		$input            = self::input( $input );
		$input['post_type'] = 'page';
		return self::update_post( $input );
	}

	/**
	 * Build post array for wp_insert_post / wp_update_post.
	 *
	 * @param array   $input Input data.
	 * @param boolean $create Whether creating.
	 * @return array
	 */
	private static function build_postarr( array $input, bool $create, string $default_type = 'post' ): array {
		$post_type = $input['post_type'] ?? $default_type;
		if ( ! post_type_exists( $post_type ) ) {
			$post_type = $default_type;
		}

		$postarr = array(
			'post_type' => $post_type,
		);

		if ( isset( $input['title'] ) ) {
			$postarr['post_title'] = wp_slash( $input['title'] );
		}
		if ( isset( $input['content'] ) ) {
			$postarr['post_content'] = wp_slash( $input['content'] );
		}
		if ( isset( $input['excerpt'] ) ) {
			$postarr['post_excerpt'] = wp_slash( $input['excerpt'] );
		}
		if ( isset( $input['status'] ) ) {
			$postarr['post_status'] = $input['status'];
		}
		if ( isset( $input['author'] ) ) {
			$author_id = (int) $input['author'];
			if ( $author_id === get_current_user_id() || current_user_can( 'edit_others_posts' ) ) {
				$postarr['post_author'] = $author_id;
			}
		}
		if ( isset( $input['categories'] ) && 'post' === $postarr['post_type'] ) {
			$postarr['post_category'] = self::resolve_category_ids( (array) $input['categories'] );
		}
		if ( isset( $input['tags'] ) && 'post' === $postarr['post_type'] ) {
			$postarr['tags_input'] = (array) $input['tags'];
		}
		if ( isset( $input['template'] ) ) {
			$postarr['page_template'] = $input['template'];
		}

		return $postarr;
	}

	/**
	 * Apply custom fields to a post.
	 *
	 * @param integer $post_id Post ID.
	 * @param array   $meta    Key-value pairs of custom fields.
	 * @return void
	 */
	private static function apply_post_meta( int $post_id, array $meta ): void {
		$yoast_keys = array();

		foreach ( $meta as $key => $value ) {
			$key = sanitize_text_field( (string) $key );
			if ( '' === $key || ! MPC_ClearVibe_WP_Security::is_meta_key_allowed( $key, 'post' ) ) {
				continue;
			}
			update_post_meta( $post_id, $key, $value );

			if ( str_starts_with( $key, '_yoast_wpseo_' ) ) {
				$yoast_keys[] = $key;
			}
		}

		if ( ! empty( $yoast_keys ) ) {
			self::refresh_yoast_indexable( $post_id );
		}
	}

	/**
	 * Refresh Yoast SEO indexable after Yoast meta changes.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	private static function refresh_yoast_indexable( int $post_id ): void {
		if ( ! defined( 'WPSEO_VERSION' ) ) {
			return;
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			return;
		}

		clean_post_cache( $post_id );
		wp_update_post(
			array(
				'ID' => $post_id,
			)
		);
	}

	/**
	 * Resolve category values (ID or slug) to category IDs.
	 *
	 * @param array $values Input category values.
	 * @return array
	 */
	private static function resolve_category_ids( array $values ): array {
		$ids = array();
		foreach ( $values as $value ) {
			if ( is_numeric( $value ) ) {
				$ids[] = (int) $value;
				continue;
			}
			$term = get_category_by_slug( sanitize_text_field( $value ) );
			if ( $term ) {
				$ids[] = (int) $term->term_id;
			}
		}
		return array_filter( $ids );
	}

	/**
	 * Delete a post or page.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_post( $input = null ): array|\WP_Error {
		$input = self::input( $input );
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$force = ! empty( $input['force'] );

		$post = get_post( $id );
		if ( $id <= 0 || ! $post ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Item not found.', 'mpc-clearvibe-wp' ) );
		}

		$allowed = MPC_ClearVibe_WP_Security::assert_post_type_allowed( $post->post_type );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		$result = wp_delete_post( $id, $force );
		if ( false === $result || null === $result ) {
			return new \WP_Error( 'simple_press_mpc_delete_failed', __( 'Failed to delete item.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'id'      => $id,
			'url'     => '',
			'status'  => 'trash',
			'message' => __( 'Item deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/* ============================================================
	 * Taxonomies callbacks
	 * ============================================================ */

	/**
	 * List categories.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_categories( $input = null ): array {
		return self::list_terms( $input, 'category' );
	}

	/**
	 * Create category.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_category( $input = null ): array|\WP_Error {
		$input = self::input( $input );
		$name  = $input['name'] ?? '';

		$term_id = wp_insert_category(
			array(
				'cat_name'        => $name,
				'category_nicename' => $input['slug'] ?? '',
				'category_description' => $input['description'] ?? '',
				'category_parent' => isset( $input['parent'] ) ? (int) $input['parent'] : 0,
			)
		);

		if ( is_wp_error( $term_id ) ) {
			return $term_id;
		}
		if ( 0 === $term_id ) {
			return new \WP_Error( 'simple_press_mpc_create_failed', __( 'Failed to create category.', 'mpc-clearvibe-wp' ) );
		}

		$term = get_term( $term_id, 'category' );
		return array(
			'success'     => true,
			'id'          => (int) $term_id,
			'name'        => $term ? $term->name : $name,
			'slug'        => $term ? $term->slug : '',
			'description' => $term ? $term->description : '',
			'message'     => __( 'Category created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Update category.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_category( $input = null ): array|\WP_Error {
		$input = self::input( $input );
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$args = array();
		if ( isset( $input['name'] ) ) {
			$args['name'] = $input['name'];
		}
		if ( isset( $input['slug'] ) ) {
			$args['slug'] = $input['slug'];
		}
		if ( isset( $input['description'] ) ) {
			$args['description'] = $input['description'];
		}
		if ( isset( $input['parent'] ) ) {
			$args['parent'] = (int) $input['parent'];
		}

		$result = wp_update_term( $id, 'category', $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( is_array( $result ) && isset( $result['term_id'] ) ) {
			$result = $result['term_id'];
		}

		$term = get_term( $result, 'category' );
		return array(
			'success'     => true,
			'id'          => (int) $result,
			'name'        => $term ? $term->name : '',
			'slug'        => $term ? $term->slug : '',
			'description' => $term ? $term->description : '',
			'message'     => __( 'Category updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * List tags.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_tags( $input = null ): array {
		return self::list_terms( $input, 'post_tag' );
	}

	/**
	 * Create tag.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_tag( $input = null ): array|\WP_Error {
		$input = self::input( $input );
		$name  = $input['name'] ?? '';

		$term_result = wp_create_tag( $name );
		if ( is_wp_error( $term_result ) ) {
			return $term_result;
		}

		$term_id = is_array( $term_result ) ? (int) $term_result['term_id'] : (int) $term_result;

		if ( ! empty( $input['slug'] ) || ! empty( $input['description'] ) ) {
			$args = array();
			if ( ! empty( $input['slug'] ) ) {
				$args['slug'] = $input['slug'];
			}
			if ( ! empty( $input['description'] ) ) {
				$args['description'] = $input['description'];
			}
			wp_update_term( $term_id, 'post_tag', $args );
		}

		$term = get_term( $term_id, 'post_tag' );
		return array(
			'success'     => true,
			'id'          => (int) $term_id,
			'name'        => $term ? $term->name : $name,
			'slug'        => $term ? $term->slug : '',
			'description' => $term ? $term->description : '',
			'message'     => __( 'Tag created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Update tag.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_tag( $input = null ): array|\WP_Error {
		$input = self::input( $input );
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$args = array();
		if ( isset( $input['name'] ) ) {
			$args['name'] = $input['name'];
		}
		if ( isset( $input['slug'] ) ) {
			$args['slug'] = $input['slug'];
		}
		if ( isset( $input['description'] ) ) {
			$args['description'] = $input['description'];
		}

		$result = wp_update_term( $id, 'post_tag', $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( is_array( $result ) && isset( $result['term_id'] ) ) {
			$result = $result['term_id'];
		}

		$term = get_term( $result, 'post_tag' );
		return array(
			'success'     => true,
			'id'          => (int) $result,
			'name'        => $term ? $term->name : '',
			'slug'        => $term ? $term->slug : '',
			'description' => $term ? $term->description : '',
			'message'     => __( 'Tag updated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Get a single term by ID.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_term( $input = null ): array|\WP_Error {
		$input    = self::input( $input );
		$id       = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$taxonomy = $input['taxonomy'] ?? 'category';

		if ( $id <= 0 ) {
			return new \WP_Error( 'simple_press_mpc_invalid_input', __( 'Term ID is required.', 'mpc-clearvibe-wp' ) );
		}

		$term = get_term( $id, $taxonomy );
		if ( is_wp_error( $term ) || ! $term ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Term not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success'     => true,
			'id'          => (int) $term->term_id,
			'taxonomy'    => $term->taxonomy,
			'name'        => $term->name,
			'slug'        => $term->slug,
			'description' => $term->description,
			'count'       => (int) $term->count,
			'parent'      => (int) $term->parent,
		);
	}

	/**
	 * List terms helper.
	 *
	 * @param mixed  $input Input data.
	 * @param string $taxonomy Taxonomy slug.
	 * @return array
	 */
	private static function list_terms( $input, string $taxonomy ): array {
		$input      = self::input( $input );
		$per_page   = isset( $input['per_page'] ) ? (int) $input['per_page'] : 50;
		$page       = isset( $input['page'] ) ? (int) $input['page'] : 1;
		$orderby    = isset( $input['orderby'] ) ? sanitize_text_field( $input['orderby'] ) : 'name';
		$order      = isset( $input['order'] ) ? strtoupper( sanitize_text_field( $input['order'] ) ) : 'ASC';
		$hide_empty = isset( $input['hide_empty'] ) ? (bool) $input['hide_empty'] : false;
		$search     = isset( $input['search'] ) ? sanitize_text_field( $input['search'] ) : '';

		$args = array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => $hide_empty,
			'orderby'    => $orderby,
			'order'      => $order,
			'number'     => $per_page,
			'offset'     => ( $page - 1 ) * $per_page,
			'search'     => $search,
		);

		$terms  = get_terms( $args );
		$total  = wp_count_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		$total  = is_wp_error( $total ) ? 0 : (int) $total;
		$items  = array();

		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$items[] = array(
					'id'          => (int) $term->term_id,
					'name'        => $term->name,
					'slug'        => $term->slug,
					'description' => $term->description,
					'count'       => (int) $term->count,
				);
			}
		}

		return array(
			'success' => true,
			'total'   => $total,
			'items'   => $items,
		);
	}

	/* ============================================================
	 * Media callbacks
	 * ============================================================ */

	/**
	 * List media.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_media( $input = null ): array {
		$input    = self::input( $input );
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 10;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;
		$mime     = isset( $input['mime_type'] ) ? sanitize_text_field( $input['mime_type'] ) : '';

		$args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( $mime ) {
			$args['post_mime_type'] = $mime;
		}

		$query = new \WP_Query( $args );
		$items = array();

		foreach ( $query->posts as $post ) {
			$items[] = array(
				'id'        => (int) $post->ID,
				'title'     => $post->post_title,
				'url'       => wp_get_attachment_url( $post->ID ),
				'mime_type' => $post->post_mime_type,
				'author'    => (int) $post->post_author,
				'date'      => $post->post_date,
			);
		}

		return array(
			'success' => true,
			'total'   => (int) $query->found_posts,
			'page'    => $page,
			'pages'   => (int) $query->max_num_pages,
			'items'   => $items,
		);
	}

	/**
	 * Upload media.
	 *
	 * @return array
	 */
	private static function upload_media_ability(): array {
		return array(
			'label'               => __( 'Upload Media', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Uploads a file to the media library.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'source'    => array(
						'type'        => 'string',
						'description' => __( 'Remote URL, or a file path inside the WordPress uploads directory.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'title'     => array(
						'type'        => 'string',
						'description' => __( 'Attachment title.', 'mpc-clearvibe-wp' ),
					),
					'alt_text'  => array(
						'type'        => 'string',
						'description' => __( 'Image alt text.', 'mpc-clearvibe-wp' ),
					),
					'caption'   => array(
						'type'        => 'string',
						'description' => __( 'Attachment caption.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'source' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'upload_media' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'upload_files' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Upload media from base64.
	 *
	 * @return array
	 */
	private static function upload_media_base64_ability(): array {
		return array(
			'label'               => __( 'Upload Media Base64', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Uploads a base64-encoded file to the media library.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'base64'   => array(
						'type'        => 'string',
						'description' => __( 'Base64-encoded file data.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'file_name' => array(
						'type'        => 'string',
						'description' => __( 'File name with extension, e.g. "image.png".', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'title'    => array(
						'type'        => 'string',
						'description' => __( 'Attachment title.', 'mpc-clearvibe-wp' ),
					),
					'alt_text' => array(
						'type'        => 'string',
						'description' => __( 'Image alt text.', 'mpc-clearvibe-wp' ),
					),
					'caption'  => array(
						'type'        => 'string',
						'description' => __( 'Attachment caption.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'             => array( 'base64', 'file_name' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'upload_media_base64' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'upload_files' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Set featured image.
	 *
	 * @return array
	 */
	private static function set_featured_image_ability(): array {
		return array(
			'label'               => __( 'Set Featured Image', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Sets or removes the featured image for a post or page.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id'        => array(
						'type'        => 'integer',
						'description' => __( 'Post or page ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'attachment_id'  => array(
						'type'        => array( 'integer', 'null' ),
						'description' => __( 'Attachment ID, or null to remove.', 'mpc-clearvibe-wp' ),
						'default'     => null,
					),
				),
				'required'             => array( 'post_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'set_featured_image' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'post_id' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Assign terms.
	 *
	 * @return array
	 */
	private static function assign_terms_ability(): array {
		return array(
			'label'               => __( 'Assign Terms', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Assigns categories or tags to a post.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id'    => array(
						'type'        => 'integer',
						'description' => __( 'Post or page ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'taxonomy'   => array(
						'type'        => 'string',
						'description' => __( 'Taxonomy slug (category, post_tag, etc.).', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'terms'      => array(
						'type'        => 'array',
						'description' => __( 'Term IDs, slugs or names to assign.', 'mpc-clearvibe-wp' ),
						'items'       => array(
							'type' => array( 'string', 'integer' ),
						),
					),
					'append'     => array(
						'type'        => 'boolean',
						'description' => __( 'Append to existing terms instead of replacing.', 'mpc-clearvibe-wp' ),
						'default'     => false,
					),
				),
				'required'             => array( 'post_id', 'taxonomy', 'terms' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'assign_terms' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'post_id' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Remove terms.
	 *
	 * @return array
	 */
	private static function remove_terms_ability(): array {
		return array(
			'label'               => __( 'Remove Terms', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Removes specific terms from a post.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id'  => array(
						'type'        => 'integer',
						'description' => __( 'Post or page ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'taxonomy' => array(
						'type'        => 'string',
						'description' => __( 'Taxonomy slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'terms'    => array(
						'type'        => 'array',
						'description' => __( 'Term IDs, slugs or names to remove.', 'mpc-clearvibe-wp' ),
						'items'       => array(
							'type' => array( 'string', 'integer' ),
						),
					),
				),
				'required'             => array( 'post_id', 'taxonomy', 'terms' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::post_crud_output_schema(),
			'execute_callback'    => array( __CLASS__, 'remove_terms' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'post_id' ),
			'meta'                => self::content_meta(),
		);
	}

	/**
	 * Delete term.
	 *
	 * @return array
	 */
	private static function delete_term_ability(): array {
		return array(
			'label'               => __( 'Delete Term', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a taxonomy term.', 'mpc-clearvibe-wp' ),
			'category'            => 'content',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'         => array(
						'type'        => 'integer',
						'description' => __( 'Term ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'taxonomy'   => array(
						'type'        => 'string',
						'description' => __( 'Taxonomy slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'reassign'   => array(
						'type'        => array( 'integer', 'null' ),
						'description' => __( 'Term ID to reassign posts to, or null for default.', 'mpc-clearvibe-wp' ),
						'default'     => null,
					),
				),
				'required'             => array( 'id', 'taxonomy' ),
				'additionalProperties' => false,
			),
			'output_schema'       => self::term_output_schema(),
			'execute_callback'    => array( __CLASS__, 'delete_term' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_categories' ),
			'meta'                => self::content_meta( false, true ),
		);
	}

	/* ============================================================
	 * Revisions callbacks
	 * ============================================================ */

	/**
	 * List revisions.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function list_revisions( $input = null ): array|\WP_Error {
		$input   = self::input( $input );
		$post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;

		if ( ! get_post( $post_id ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Post not found.', 'mpc-clearvibe-wp' ) );
		}

		$revisions = wp_get_post_revisions( $post_id, array( 'posts_per_page' => 50 ) );
		$items     = array();

		foreach ( $revisions as $revision ) {
			$items[] = array(
				'id'     => (int) $revision->ID,
				'date'   => $revision->post_date,
				'author' => (int) $revision->post_author,
				'title'  => $revision->post_title,
			);
		}

		return array(
			'success'   => true,
			'post_id'   => $post_id,
			'revisions' => $items,
		);
	}

	/**
	 * Get revision.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_revision( $input = null ): array|\WP_Error {
		$input = self::input( $input );
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$revision = wp_get_post_revision( $id );
		if ( ! $revision ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Revision not found.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'id'      => (int) $revision->ID,
			'title'   => $revision->post_title,
			'content' => $revision->post_content,
			'excerpt' => $revision->post_excerpt,
			'status'  => $revision->post_status,
			'url'     => '',
			'author'  => (int) $revision->post_author,
			'date'    => $revision->post_date,
		);
	}

	/**
	 * Restore revision.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function restore_revision( $input = null ): array|\WP_Error {
		$input = self::input( $input );
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		$revision = wp_get_post_revision( $id );
		if ( ! $revision ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Revision not found.', 'mpc-clearvibe-wp' ) );
		}

		// Clear stale invalid template metadata before restoring.
		$parent_id = (int) $revision->post_parent;
		if ( $parent_id > 0 ) {
			$parent = get_post( $parent_id );
			if ( $parent ) {
				MPC_ClearVibe_WP_Security::normalize_assigned_template( $parent_id, $parent->post_type );
			}
		}

		$post_id = wp_restore_post_revision( $id );
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}
		if ( false === $post_id ) {
			return new \WP_Error( 'simple_press_mpc_restore_failed', __( 'Failed to restore revision.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'id'      => (int) $post_id,
			'url'     => get_permalink( $post_id ),
			'status'  => get_post_status( $post_id ),
			'message' => __( 'Revision restored.', 'mpc-clearvibe-wp' ),
		);
	}

	/* ============================================================
	 * Patch and search callbacks
	 * ============================================================ */

	/**
	 * Patch a post or page.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function patch_post( $input = null ): array|\WP_Error {
		$input = self::input( $input );
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$find  = $input['find'] ?? '';
		$replace = $input['replace'] ?? '';
		$regex = ! empty( $input['regex'] );

		$post = get_post( $id );
		if ( ! $post ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Item not found.', 'mpc-clearvibe-wp' ) );
		}

		// Clear stale invalid template metadata before content writes.
		MPC_ClearVibe_WP_Security::normalize_assigned_template( $id, $post->post_type );

		$replaced = MPC_ClearVibe_WP_Security::safe_replace( $post->post_content, (string) $find, (string) $replace, $regex );
		if ( is_wp_error( $replaced ) ) {
			return $replaced;
		}

		if ( MPC_ClearVibe_WP_Security::is_dry_run_request( $input ) ) {
			return self::dry_run_response(
				__( 'Item would be patched.', 'mpc-clearvibe-wp' ),
				array(
					'post_content' => $replaced,
				)
			);
		}

		$lock = MPC_ClearVibe_WP_Security::acquire_post_write_lock( $id );
		if ( is_wp_error( $lock ) ) {
			return $lock;
		}

		try {
			return MPC_ClearVibe_WP_Security::with_translation_guard(
				$id,
				static function () use ( $id, $replaced ) {
					$updated = wp_update_post(
						array(
							'ID'           => $id,
							'post_content' => wp_slash( $replaced ),
						),
						true
					);

					if ( is_wp_error( $updated ) ) {
						return $updated;
					}

					return array(
						'success' => true,
						'id'      => $id,
						'url'     => get_permalink( $id ),
						'status'  => get_post_status( $id ),
						'message' => __( 'Item patched.', 'mpc-clearvibe-wp' ),
					);
				}
			);
		} finally {
			MPC_ClearVibe_WP_Security::release_post_write_lock( $id, $lock );
		}
	}

	/**
	 * Search content.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function search( $input = null ): array|\WP_Error {
		$input     = self::input( $input );
		$query     = $input['query'] ?? '';
		$post_type = $input['post_type'] ?? 'any';
		$per_page  = isset( $input['per_page'] ) ? (int) $input['per_page'] : 10;
		$page      = isset( $input['page'] ) ? (int) $input['page'] : 1;

		if ( is_string( $post_type ) ) {
			$post_type = explode( ',', $post_type );
		}
		$post_type = array_map( 'sanitize_text_field', (array) $post_type );

		if ( in_array( 'any', $post_type, true ) || array() === $post_type ) {
			$post_type = array_values(
				array_diff(
					get_post_types( array( 'show_ui' => true ), 'names' ),
					MPC_ClearVibe_WP_Security::blocked_post_types()
				)
			);
		} else {
			$post_type = array_values(
				array_filter(
					$post_type,
					static function ( $type ) {
						return MPC_ClearVibe_WP_Security::is_post_type_allowed( $type ) && post_type_exists( $type );
					}
				)
			);
		}

		if ( array() === $post_type ) {
			return new \WP_Error( 'simple_press_mpc_post_type_blocked', __( 'This post type cannot be managed through content abilities.', 'mpc-clearvibe-wp' ) );
		}

		$args = array(
			's'              => $query,
			'post_type'      => $post_type,
			'post_status'    => 'any',
			'perm'           => 'editable',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'no_found_rows'  => false,
		);

		$wp_query = new \WP_Query( $args );
		$items    = array();

		foreach ( $wp_query->posts as $post ) {
			$items[] = self::format_post( $post );
		}

		return array(
			'success' => true,
			'total'   => (int) $wp_query->found_posts,
			'page'    => $page,
			'pages'   => (int) $wp_query->max_num_pages,
			'items'   => $items,
		);
	}

	/* ============================================================
	 * Custom post type callbacks
	 * ============================================================ */

	/**
	 * Check edit permission for a custom post type.
	 *
	 * @param mixed $input Input data.
	 * @return bool
	 */
	public static function check_custom_post_type_cap( $input = null ): bool {
		$input     = self::input( $input );
		$post_type = $input['post_type'] ?? 'post';
		$pto       = get_post_type_object( $post_type );

		if ( ! $pto || ! MPC_ClearVibe_WP_Security::is_post_type_allowed( $post_type ) ) {
			return false;
		}

		return current_user_can( $pto->cap->edit_posts );
	}

	/**
	 * Check create permission for a custom post type.
	 *
	 * @param mixed $input Input data.
	 * @return bool
	 */
	public static function check_custom_post_type_create_cap( $input = null ): bool {
		$input     = self::input( $input );
		$post_type = $input['post_type'] ?? 'post';
		$pto       = get_post_type_object( $post_type );

		if ( ! $pto || ! MPC_ClearVibe_WP_Security::is_post_type_allowed( $post_type ) ) {
			return false;
		}

		return current_user_can( $pto->cap->publish_posts );
	}

	/**
	 * Check object permission for a custom post.
	 *
	 * @param mixed $input Input data.
	 * @return bool
	 */
	public static function check_custom_post_object_cap( $input = null ): bool {
		$input = self::input( $input );
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;

		if ( $id <= 0 ) {
			return false;
		}

		$post = get_post( $id );
		if ( ! $post || ! MPC_ClearVibe_WP_Security::is_post_type_allowed( $post->post_type ) ) {
			return false;
		}

		return current_user_can( 'edit_post', $id );
	}

	/**
	 * List custom posts.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function list_custom_posts( $input = null ): array|\WP_Error {
		$input     = self::input( $input );
		$post_type = sanitize_text_field( $input['post_type'] ?? 'post' );

		$allowed = MPC_ClearVibe_WP_Security::assert_post_type_allowed( $post_type );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		return self::list_posts_of_type( $input, $post_type );
	}

	/**
	 * Get a custom post.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_custom_post( $input = null ): array|\WP_Error {
		$input     = self::input( $input );
		$id        = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$post_type = sanitize_text_field( $input['post_type'] ?? '' );

		$post = get_post( $id );
		if ( ! $post ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Item not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( '' !== $post_type && $post->post_type !== $post_type ) {
			return new \WP_Error( 'simple_press_mpc_invalid_post_type', __( 'Post type mismatch.', 'mpc-clearvibe-wp' ) );
		}

		$allowed = MPC_ClearVibe_WP_Security::assert_post_type_allowed( $post->post_type );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		return array(
			'success' => true,
			'item'    => self::format_post( $post ),
		);
	}

	/**
	 * Create a custom post.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_custom_post( $input = null ): array|\WP_Error {
		$input     = self::input( $input );
		$post_type = sanitize_text_field( $input['post_type'] ?? '' );
		$allowed   = MPC_ClearVibe_WP_Security::assert_post_type_allowed( $post_type );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		return self::create_post( $input );
	}

	/**
	 * Update a custom post.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_custom_post( $input = null ): array|\WP_Error {
		$input = self::input( $input );
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$post  = get_post( $id );
		if ( ! $post ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Item not found.', 'mpc-clearvibe-wp' ) );
		}

		$allowed = MPC_ClearVibe_WP_Security::assert_post_type_allowed( $post->post_type );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		return self::update_post( $input );
	}

	/* ============================================================
	 * Extra content callbacks
	 * ============================================================ */

	/**
	 * Execute upload media.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function upload_media( $input = null ): array|\WP_Error {
		$input  = self::input( $input );
		$source = $input['source'] ?? '';

		if ( ! $source ) {
			return new \WP_Error( 'simple_press_mpc_missing_source', __( 'Media source is required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}
		if ( ! function_exists( 'media_handle_sideload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
		}

		$is_url      = (bool) filter_var( $source, FILTER_VALIDATE_URL );
		$downloaded  = false;
		$remote_name = '';

		if ( $is_url ) {
			$remote_path = wp_parse_url( $source, PHP_URL_PATH );
			$remote_name = is_string( $remote_path ) ? sanitize_file_name( basename( $remote_path ) ) : '';

			$source = MPC_ClearVibe_WP_Security::download_limited_file( $source, MPC_ClearVibe_WP_Security::max_media_download_bytes() );
			if ( is_wp_error( $source ) ) {
				return $source;
			}
			$downloaded = true;
		} else {
			$source = MPC_ClearVibe_WP_Security::resolve_path_in_uploads( $source );
			if ( is_wp_error( $source ) ) {
				return $source;
			}
			if ( filesize( $source ) > MPC_ClearVibe_WP_Security::max_media_bytes() ) {
				return new \WP_Error( 'simple_press_mpc_file_too_large', __( 'File exceeds the allowed upload size.', 'mpc-clearvibe-wp' ) );
			}
		}

		// Validate against the intended file name — downloaded temp files end
		// in .tmp, so checking basename( $source ) would always fail.
		$file_name = '' !== $remote_name ? $remote_name : basename( $source );
		$filetype  = wp_check_filetype_and_ext( $source, $file_name, null );

		if ( empty( $filetype['type'] ) && function_exists( 'wp_get_image_mime' ) ) {
			// Extensionless or unmapped name: accept real images by content.
			$real_mime = wp_get_image_mime( $source );
			if ( is_string( $real_mime ) && in_array( $real_mime, get_allowed_mime_types(), true ) ) {
				foreach ( wp_get_mime_types() as $exts => $mime ) {
					if ( $mime === $real_mime ) {
						$ext       = explode( '|', $exts )[0];
						$stem      = (string) preg_replace( '|\.[^.]*$|', '', $file_name );
						$file_name = ( '' !== $stem ? $stem : 'media' ) . '.' . $ext;
						$filetype  = array(
							'ext'             => $ext,
							'type'            => $real_mime,
							'proper_filename' => $file_name,
						);
						break;
					}
				}
			}
		}

		if ( empty( $filetype['type'] ) ) {
			if ( $downloaded ) {
				wp_delete_file( $source );
			}
			return new \WP_Error( 'simple_press_mpc_invalid_file_type', __( 'File type is not allowed.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! empty( $filetype['proper_filename'] ) ) {
			$file_name = $filetype['proper_filename'];
		}

		$title = $input['title'] ?? $file_name;

		if ( $downloaded ) {
			$file_array = array(
				'name'     => sanitize_file_name( $file_name ),
				'tmp_name' => $source,
			);
			$attach_id  = media_handle_sideload( $file_array, 0, sanitize_text_field( $title ) );
			if ( is_wp_error( $attach_id ) ) {
				wp_delete_file( $source );
				return $attach_id;
			}
		} else {
			$attachment = array(
				'post_mime_type' => $filetype['type'],
				'post_title'     => sanitize_text_field( $title ),
				'post_content'   => '',
				'post_status'    => 'inherit',
			);

			$attach_id = wp_insert_attachment( $attachment, $source );
			if ( is_wp_error( $attach_id ) ) {
				return $attach_id;
			}

			$metadata = wp_generate_attachment_metadata( $attach_id, $source );
			if ( ! is_wp_error( $metadata ) && ! empty( $metadata ) ) {
				wp_update_attachment_metadata( $attach_id, $metadata );
			}
		}

		if ( ! empty( $input['alt_text'] ) ) {
			update_post_meta( $attach_id, '_wp_attachment_image_alt', sanitize_text_field( $input['alt_text'] ) );
		}
		if ( ! empty( $input['caption'] ) ) {
			wp_update_post(
				array(
					'ID'           => $attach_id,
					'post_excerpt' => sanitize_text_field( $input['caption'] ),
				)
			);
		}

		return array(
			'success' => true,
			'id'      => (int) $attach_id,
			'url'     => wp_get_attachment_url( $attach_id ),
			'status'  => 'inherit',
			'message' => __( 'Media uploaded.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute upload media from base64.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function upload_media_base64( $input = null ): array|\WP_Error {
		$input     = self::input( $input );
		$base64    = $input['base64'] ?? '';
		$file_name = $input['file_name'] ?? '';

		if ( ! $base64 || ! $file_name ) {
			return new \WP_Error( 'simple_press_mpc_missing_base64', __( 'base64 and file_name are required.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}
		if ( ! function_exists( 'media_handle_sideload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
		}

		$decoded = base64_decode( $base64, true );
		if ( false === $decoded ) {
			return new \WP_Error( 'simple_press_mpc_invalid_base64', __( 'Invalid base64 data.', 'mpc-clearvibe-wp' ) );
		}

		if ( strlen( $decoded ) > MPC_ClearVibe_WP_Security::max_media_bytes() ) {
			return new \WP_Error( 'simple_press_mpc_file_too_large', __( 'File exceeds the allowed upload size.', 'mpc-clearvibe-wp' ) );
		}

		$safe_name = sanitize_file_name( $file_name );
		if ( $safe_name !== $file_name ) {
			return new \WP_Error( 'simple_press_mpc_invalid_file_name', __( 'File name contains invalid characters.', 'mpc-clearvibe-wp' ) );
		}

		$filetype = wp_check_filetype( $safe_name, null );
		if ( empty( $filetype['type'] ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_file_type', __( 'File extension is not allowed.', 'mpc-clearvibe-wp' ) );
		}

		$temp_file = trailingslashit( get_temp_dir() ) . $safe_name;
		if ( false === file_put_contents( $temp_file, $decoded ) ) {
			return new \WP_Error( 'simple_press_mpc_write_failed', __( 'Could not write temporary media file.', 'mpc-clearvibe-wp' ) );
		}

		$finfo_mime = '';
		if ( function_exists( 'finfo_open' ) ) {
			$finfo      = finfo_open( FILEINFO_MIME_TYPE );
			$finfo_mime = is_resource( $finfo ) ? finfo_file( $finfo, $temp_file ) : '';
			finfo_close( $finfo );
		}

		if ( '' !== $finfo_mime && $finfo_mime !== $filetype['type'] ) {
			wp_delete_file( $temp_file );
			return new \WP_Error( 'simple_press_mpc_mime_mismatch', __( 'File contents do not match the declared file extension.', 'mpc-clearvibe-wp' ) );
		}

		$file_array = array(
			'name'     => $safe_name,
			'tmp_name' => $temp_file,
		);
		$title      = $input['title'] ?? $safe_name;
		$attach_id  = media_handle_sideload( $file_array, 0, sanitize_text_field( $title ) );
		if ( is_wp_error( $attach_id ) ) {
			wp_delete_file( $temp_file );
			return $attach_id;
		}

		if ( ! empty( $input['alt_text'] ) ) {
			update_post_meta( $attach_id, '_wp_attachment_image_alt', sanitize_text_field( $input['alt_text'] ) );
		}
		if ( ! empty( $input['caption'] ) ) {
			wp_update_post(
				array(
					'ID'           => $attach_id,
					'post_excerpt' => sanitize_text_field( $input['caption'] ),
				)
			);
		}

		return array(
			'success' => true,
			'id'      => (int) $attach_id,
			'url'     => wp_get_attachment_url( $attach_id ),
			'status'  => 'inherit',
			'message' => __( 'Media uploaded.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute set featured image.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function set_featured_image( $input = null ): array|\WP_Error {
		$input         = self::input( $input );
		$post_id       = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		$attachment_id = $input['attachment_id'] ?? null;

		if ( $post_id <= 0 || ! get_post( $post_id ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Post not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( null === $attachment_id ) {
			delete_post_thumbnail( $post_id );
			return array(
				'success' => true,
				'id'      => $post_id,
				'url'     => get_permalink( $post_id ),
				'status'  => get_post_status( $post_id ),
				'message' => __( 'Featured image removed.', 'mpc-clearvibe-wp' ),
			);
		}

		$attachment_id = (int) $attachment_id;
		if ( ! get_post( $attachment_id ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Attachment not found.', 'mpc-clearvibe-wp' ) );
		}

		// Idempotent: if the requested image is already assigned, skip the write.
		$current_thumb = (int) get_post_thumbnail_id( $post_id );
		if ( $current_thumb === $attachment_id ) {
			return array(
				'success' => true,
				'id'      => $post_id,
				'url'     => get_permalink( $post_id ),
				'status'  => get_post_status( $post_id ),
				'message' => __( 'Featured image already set.', 'mpc-clearvibe-wp' ),
			);
		}

		$result = set_post_thumbnail( $post_id, $attachment_id );
		if ( false === $result ) {
			return new \WP_Error( 'simple_press_mpc_featured_failed', __( 'Could not set featured image.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'id'      => $post_id,
			'url'     => get_permalink( $post_id ),
			'status'  => get_post_status( $post_id ),
			'message' => __( 'Featured image set.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute assign terms.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function assign_terms( $input = null ): array|\WP_Error {
		$input    = self::input( $input );
		$post_id  = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		$taxonomy = $input['taxonomy'] ?? '';
		$terms    = $input['terms'] ?? array();
		$append   = ! empty( $input['append'] );

		if ( $post_id <= 0 || ! get_post( $post_id ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Post not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return new \WP_Error( 'simple_press_mpc_taxonomy_not_found', __( 'Taxonomy not found.', 'mpc-clearvibe-wp' ) );
		}

		$term_ids = self::resolve_term_values( (array) $terms, $taxonomy );
		if ( empty( $term_ids ) ) {
			return new \WP_Error( 'simple_press_mpc_no_terms', __( 'No valid terms found.', 'mpc-clearvibe-wp' ) );
		}

		$result = wp_set_object_terms( $post_id, array_map( 'intval', $term_ids ), $taxonomy, $append );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'id'      => $post_id,
			'url'     => get_permalink( $post_id ),
			'status'  => get_post_status( $post_id ),
			'message' => __( 'Terms assigned.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute remove terms.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function remove_terms( $input = null ): array|\WP_Error {
		$input    = self::input( $input );
		$post_id  = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		$taxonomy = $input['taxonomy'] ?? '';
		$terms    = $input['terms'] ?? array();

		if ( $post_id <= 0 || ! get_post( $post_id ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Post not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return new \WP_Error( 'simple_press_mpc_taxonomy_not_found', __( 'Taxonomy not found.', 'mpc-clearvibe-wp' ) );
		}

		$term_ids = self::resolve_term_values( (array) $terms, $taxonomy );
		if ( empty( $term_ids ) ) {
			return new \WP_Error( 'simple_press_mpc_no_terms', __( 'No valid terms found.', 'mpc-clearvibe-wp' ) );
		}

		$result = wp_remove_object_terms( $post_id, array_map( 'intval', $term_ids ), $taxonomy );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return array(
			'success' => true,
			'id'      => $post_id,
			'url'     => get_permalink( $post_id ),
			'status'  => get_post_status( $post_id ),
			'message' => __( 'Terms removed.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete term.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete_term( $input = null ): array|\WP_Error {
		$input    = self::input( $input );
		$id       = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$taxonomy = $input['taxonomy'] ?? '';
		$reassign = isset( $input['reassign'] ) && null !== $input['reassign'] ? (int) $input['reassign'] : null;

		if ( $id <= 0 || ! taxonomy_exists( $taxonomy ) ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Term or taxonomy not found.', 'mpc-clearvibe-wp' ) );
		}

		$args = array();
		if ( null !== $reassign ) {
			$args['default'] = $reassign;
		}

		$result = wp_delete_term( $id, $taxonomy, $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( false === $result || 0 === $result ) {
			return new \WP_Error( 'simple_press_mpc_delete_failed', __( 'Could not delete term.', 'mpc-clearvibe-wp' ) );
		}

		return array(
			'success' => true,
			'id'      => $id,
			'name'    => '',
			'slug'    => '',
			'message' => __( 'Term deleted.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Resolve term values (ID, slug or name) to term IDs.
	 *
	 * @param array  $values   Input term values.
	 * @param string $taxonomy Taxonomy slug.
	 * @return array
	 */
	private static function resolve_term_values( array $values, string $taxonomy ): array {
		$ids = array();
		foreach ( $values as $value ) {
			if ( is_numeric( $value ) ) {
				$term = get_term( (int) $value, $taxonomy );
				if ( $term && ! is_wp_error( $term ) ) {
					$ids[] = (int) $term->term_id;
				}
				continue;
			}
			$value = sanitize_text_field( $value );
			$term  = get_term_by( 'slug', $value, $taxonomy );
			if ( ! $term ) {
				$term = get_term_by( 'name', $value, $taxonomy );
			}
			if ( $term && ! is_wp_error( $term ) ) {
				$ids[] = (int) $term->term_id;
			}
		}
		return array_filter( array_unique( $ids ) );
	}

	/**
	 * Execute duplicate post.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function duplicate_post( $input = null ): array|\WP_Error {
		$input     = self::input( $input );
		$id        = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$new_title = $input['title'] ?? '';

		$post = get_post( $id, 'ARRAY_A' );
		if ( ! $post ) {
			return new \WP_Error( 'simple_press_mpc_not_found', __( 'Post not found.', 'mpc-clearvibe-wp' ) );
		}

		$allowed = MPC_ClearVibe_WP_Security::assert_post_type_allowed( (string) ( $post['post_type'] ?? '' ) );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		unset( $post['ID'], $post['guid'], $post['post_date'], $post['post_date_gmt'], $post['post_modified'], $post['post_modified_gmt'] );
		$post['post_status'] = 'draft';

		if ( $new_title ) {
			$post['post_title'] = $new_title;
		} else {
			$post['post_title'] .= ' ' . __( '(Copy)', 'mpc-clearvibe-wp' );
		}

		$new_id = wp_insert_post( $post, true );
		if ( is_wp_error( $new_id ) ) {
			return $new_id;
		}

		$taxonomies = get_object_taxonomies( $post['post_type'] );
		foreach ( $taxonomies as $taxonomy ) {
			$terms = wp_get_object_terms( $id, $taxonomy, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				wp_set_object_terms( $new_id, $terms, $taxonomy );
			}
		}

		$thumb = get_post_thumbnail_id( $id );
		if ( $thumb ) {
			set_post_thumbnail( $new_id, $thumb );
		}

		$all_meta = get_post_meta( $id );
		if ( is_array( $all_meta ) ) {
			foreach ( $all_meta as $key => $values ) {
				if ( ! MPC_ClearVibe_WP_Security::is_meta_key_allowed( (string) $key, 'post' ) ) {
					continue;
				}
				foreach ( (array) $values as $value ) {
					add_post_meta( $new_id, $key, maybe_unserialize( $value ) );
				}
			}
		}

		return array(
			'success' => true,
			'id'      => (int) $new_id,
			'url'     => get_permalink( $new_id ),
			'status'  => get_post_status( $new_id ),
			'message' => __( 'Post duplicated.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute bulk update status.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function bulk_update_status( $input = null ): array|\WP_Error {
		$input  = self::input( $input );
		$ids    = isset( $input['ids'] ) ? (array) $input['ids'] : array();
		$status = $input['status'] ?? '';

		if ( ! $status ) {
			return new \WP_Error( 'simple_press_mpc_missing_status', __( 'Status is required.', 'mpc-clearvibe-wp' ) );
		}

		$allowed_statuses = get_post_stati();
		if ( ! isset( $allowed_statuses[ $status ] ) ) {
			return new \WP_Error( 'simple_press_mpc_invalid_status', __( 'Invalid post status.', 'mpc-clearvibe-wp' ) );
		}

		$processed = 0;
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( $id <= 0 ) {
				continue;
			}
			if ( ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			$result = wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => $status,
				),
				true
			);
			if ( ! is_wp_error( $result ) ) {
				++$processed;
			}
		}

		return array(
			'success'   => true,
			'processed' => $processed,
			'message'   => sprintf(
				/* translators: %d: Number of posts updated. */
				__( 'Updated %d items.', 'mpc-clearvibe-wp' ),
				$processed
			),
		);
	}

	/**
	 * Execute bulk delete.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function bulk_delete( $input = null ): array|\WP_Error {
		$input = self::input( $input );
		$ids   = isset( $input['ids'] ) ? (array) $input['ids'] : array();
		$force = ! empty( $input['force'] );

		$processed = 0;
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( $id <= 0 ) {
				continue;
			}
			if ( ! current_user_can( 'delete_post', $id ) ) {
				continue;
			}
			$result = wp_delete_post( $id, $force );
			if ( $result ) {
				++$processed;
			}
		}

		return array(
			'success'   => true,
			'processed' => $processed,
			'message'   => sprintf(
				/* translators: %d: Number of posts deleted. */
				__( 'Deleted %d items.', 'mpc-clearvibe-wp' ),
				$processed
			),
		);
	}
}
