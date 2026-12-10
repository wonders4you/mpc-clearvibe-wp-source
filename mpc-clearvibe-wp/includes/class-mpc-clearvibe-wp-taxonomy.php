<?php
/**
 * Taxonomy abilities.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Taxonomy abilities.
 */
class MPC_ClearVibe_WP_Taxonomy {

	/**
	 * Option that persists taxonomy-to-post-type associations.
	 *
	 * @var string
	 */
	const MAP_OPTION = 'simple_press_mpc_taxonomy_map';

	/**
	 * Option that persists custom taxonomy definitions.
	 *
	 * @var string
	 */
	const TAX_OPTION = 'mpc_clearvibe_wp_taxonomies';

	/**
	 * Re-apply stored associations and custom taxonomies on every request.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'apply_stored_taxonomies' ), 5 );
		add_action( 'init', array( __CLASS__, 'apply_stored_associations' ), 20 );
	}

	/**
	 * Re-register stored custom taxonomies.
	 *
	 * @return void
	 */
	public static function apply_stored_taxonomies(): void {
		$taxonomies = get_option( self::TAX_OPTION, array() );
		if ( ! is_array( $taxonomies ) ) {
			return;
		}

		foreach ( $taxonomies as $taxonomy => $data ) {
			if ( ! is_array( $data ) ) {
				continue;
			}
			$object_type = isset( $data['object_type'] ) ? (array) $data['object_type'] : array( 'post' );
			$args        = isset( $data['args'] ) ? (array) $data['args'] : array();
			register_taxonomy( $taxonomy, $object_type, $args );
		}
	}

	/**
	 * Register stored taxonomy/post type pairs.
	 *
	 * @return void
	 */
	public static function apply_stored_associations(): void {
		$map = get_option( self::MAP_OPTION, array() );
		if ( ! is_array( $map ) ) {
			return;
		}

		foreach ( $map as $pair ) {
			$taxonomy  = isset( $pair['taxonomy'] ) ? (string) $pair['taxonomy'] : '';
			$post_type = isset( $pair['post_type'] ) ? (string) $pair['post_type'] : '';
			if ( $taxonomy && $post_type && taxonomy_exists( $taxonomy ) && post_type_exists( $post_type ) ) {
				register_taxonomy_for_object_type( $taxonomy, $post_type );
			}
		}
	}

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/taxonomy-associate-with-post-type'   => self::associate_ability(),
			'mpc-clearvibe-wp/taxonomy-disassociate-from-post-type' => self::disassociate_ability(),
			'mpc-clearvibe-wp/taxonomy-create'                     => self::create_ability(),
			'mpc-clearvibe-wp/taxonomy-delete'                     => self::delete_ability(),
			'mpc-clearvibe-wp/taxonomy-list-post-terms'            => self::list_post_terms_ability(),
			'mpc-clearvibe-wp/taxonomy-merge-terms'                => self::merge_terms_ability(),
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
	 * Associate taxonomy with post type.
	 *
	 * @return array
	 */
	private static function associate_ability(): array {
		return array(
			'label'               => __( 'Associate Taxonomy with Post Type', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Registers an existing taxonomy for a post type.', 'mpc-clearvibe-wp' ),
			'category'            => 'taxonomy',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'taxonomy'  => array(
						'type'        => 'string',
						'description' => __( 'Taxonomy slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'post_type' => array(
						'type'        => 'string',
						'description' => __( 'Post type slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'taxonomy', 'post_type' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'taxonomy'  => array( 'type' => 'string' ),
					'post_type' => array( 'type' => 'string' ),
					'message'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'associate' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Disassociate taxonomy from post type.
	 *
	 * @return array
	 */
	private static function disassociate_ability(): array {
		return array(
			'label'               => __( 'Disassociate Taxonomy from Post Type', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Removes the association between a taxonomy and a post type.', 'mpc-clearvibe-wp' ),
			'category'            => 'taxonomy',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'taxonomy'  => array(
						'type'        => 'string',
						'description' => __( 'Taxonomy slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'post_type' => array(
						'type'        => 'string',
						'description' => __( 'Post type slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'taxonomy', 'post_type' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'taxonomy'  => array( 'type' => 'string' ),
					'post_type' => array( 'type' => 'string' ),
					'message'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'disassociate' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Create taxonomy ability.
	 *
	 * @return array
	 */
	private static function create_ability(): array {
		return array(
			'label'               => __( 'Create Taxonomy', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Registers a custom taxonomy. The definition is stored and re-applied on every request.', 'mpc-clearvibe-wp' ),
			'category'            => 'taxonomy',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'taxonomy'    => array(
						'type'        => 'string',
						'description' => __( 'Taxonomy slug. Max 32 characters.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
						'maxLength'   => 32,
					),
					'object_type' => array(
						'description' => __( 'Post type slug or array of post type slugs. Defaults to post.', 'mpc-clearvibe-wp' ),
						'anyOf'       => array(
							array( 'type' => 'string' ),
							array(
								'type'  => 'array',
								'items' => array( 'type' => 'string' ),
							),
						),
						'default'     => 'post',
					),
					'label'       => array(
						'type'        => 'string',
						'description' => __( 'Singular label.', 'mpc-clearvibe-wp' ),
					),
					'labels'      => array(
						'type'        => 'object',
						'description' => __( 'Labels array, e.g. name, singular_name, menu_name.', 'mpc-clearvibe-wp' ),
					),
					'hierarchical' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether the taxonomy is hierarchical (like categories).', 'mpc-clearvibe-wp' ),
						'default'     => false,
					),
					'public'      => array(
						'type'        => 'boolean',
						'description' => __( 'Whether the taxonomy is publicly queryable.', 'mpc-clearvibe-wp' ),
						'default'     => true,
					),
					'show_ui'     => array(
						'type'        => 'boolean',
						'description' => __( 'Whether to show a UI in the admin.', 'mpc-clearvibe-wp' ),
						'default'     => true,
					),
					'show_in_rest' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether to expose the taxonomy in the REST API.', 'mpc-clearvibe-wp' ),
						'default'     => true,
					),
					'rewrite'     => array(
						'description' => __( 'Rewrite rules. Boolean or array with slug, with_front, hierarchical.', 'mpc-clearvibe-wp' ),
						'anyOf'       => array(
							array( 'type' => 'boolean' ),
							array( 'type' => 'object' ),
						),
					),
				),
				'required'             => array( 'taxonomy' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'taxonomy'  => array( 'type' => 'string' ),
					'message'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'create' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete taxonomy ability.
	 *
	 * @return array
	 */
	private static function delete_ability(): array {
		return array(
			'label'               => __( 'Delete Taxonomy', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Deletes a custom taxonomy created by this plugin. Terms are not deleted.', 'mpc-clearvibe-wp' ),
			'category'            => 'taxonomy',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'taxonomy' => array(
						'type'        => 'string',
						'description' => __( 'Taxonomy slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'taxonomy' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'taxonomy'  => array( 'type' => 'string' ),
					'message'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'delete' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_options' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List post terms ability.
	 *
	 * @return array
	 */
	private static function list_post_terms_ability(): array {
		return array(
			'label'               => __( 'List Post Terms', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Lists all terms assigned to a post for a given taxonomy.', 'mpc-clearvibe-wp' ),
			'category'            => 'taxonomy',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id'  => array(
						'type'        => 'integer',
						'description' => __( 'Post ID.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'taxonomy' => array(
						'type'        => 'string',
						'description' => __( 'Taxonomy slug.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'post_id', 'taxonomy' ),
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
								'term_id' => array( 'type' => 'integer' ),
								'name'    => array( 'type' => 'string' ),
								'slug'    => array( 'type' => 'string' ),
								'count'   => array( 'type' => 'integer' ),
								'parent'  => array( 'type' => 'integer' ),
							),
						),
					),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_post_terms' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_post', 'post_id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Merge terms ability.
	 *
	 * @return array
	 */
	private static function merge_terms_ability(): array {
		return array(
			'label'               => __( 'Merge Terms', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Moves all posts from a source term to a target term and deletes the source term.', 'mpc-clearvibe-wp' ),
			'category'            => 'taxonomy',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'source_id' => array(
						'type'        => 'integer',
						'description' => __( 'Source term ID to merge from.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'target_id' => array(
						'type'        => 'integer',
						'description' => __( 'Target term ID to merge into.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'source_id', 'target_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success'   => array( 'type' => 'boolean' ),
					'source_id' => array( 'type' => 'integer' ),
					'target_id' => array( 'type' => 'integer' ),
					'moved'     => array( 'type' => 'integer' ),
					'message'   => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'merge_terms' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_categories' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Execute associate.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function associate( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$taxonomy = $input['taxonomy'] ?? '';
		$post_type = $input['post_type'] ?? '';

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_taxonomy_not_found', __( 'Taxonomy not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! post_type_exists( $post_type ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_post_type_not_found', __( 'Post type not found.', 'mpc-clearvibe-wp' ) );
		}

		$tax_obj = get_taxonomy( $taxonomy );
		if ( ! $tax_obj ) {
			return new \WP_Error( 'mpc_clearvibe_wp_taxonomy_invalid', __( 'Invalid taxonomy.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! is_array( $tax_obj->object_type ) || ! in_array( $post_type, $tax_obj->object_type, true ) ) {
			register_taxonomy_for_object_type( $taxonomy, $post_type );
		}

		$map     = get_option( self::MAP_OPTION, array() );
		$map     = is_array( $map ) ? $map : array();
		$exists  = false;
		foreach ( $map as $pair ) {
			if ( ( $pair['taxonomy'] ?? '' ) === $taxonomy && ( $pair['post_type'] ?? '' ) === $post_type ) {
				$exists = true;
				break;
			}
		}
		if ( ! $exists ) {
			$map[] = array(
				'taxonomy'  => $taxonomy,
				'post_type' => $post_type,
			);
			update_option( self::MAP_OPTION, $map, false );
		}

		return array(
			'success'   => true,
			'taxonomy'  => $taxonomy,
			'post_type' => $post_type,
			'message'   => __( 'Taxonomy associated with post type.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute disassociate.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function disassociate( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$taxonomy = $input['taxonomy'] ?? '';
		$post_type = $input['post_type'] ?? '';

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_taxonomy_not_found', __( 'Taxonomy not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( ! post_type_exists( $post_type ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_post_type_not_found', __( 'Post type not found.', 'mpc-clearvibe-wp' ) );
		}

		$result = unregister_taxonomy_for_object_type( $taxonomy, $post_type );
		if ( ! $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_disassociate_failed', __( 'Failed to disassociate taxonomy.', 'mpc-clearvibe-wp' ) );
		}

		$map = get_option( self::MAP_OPTION, array() );
		$map = is_array( $map ) ? $map : array();
		$map = array_values(
			array_filter(
				$map,
				static function ( $pair ) use ( $taxonomy, $post_type ) {
					return ! ( ( $pair['taxonomy'] ?? '' ) === $taxonomy && ( $pair['post_type'] ?? '' ) === $post_type );
				}
			)
		);
		update_option( self::MAP_OPTION, $map, false );

		return array(
			'success'   => true,
			'taxonomy'  => $taxonomy,
			'post_type' => $post_type,
			'message'   => __( 'Taxonomy disassociated from post type.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute create taxonomy.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$taxonomy  = isset( $input['taxonomy'] ) ? sanitize_key( $input['taxonomy'] ) : '';
		$object_type = $input['object_type'] ?? 'post';

		if ( '' === $taxonomy || strlen( $taxonomy ) > 32 ) {
			return new \WP_Error( 'mpc_clearvibe_wp_invalid_taxonomy', __( 'Invalid taxonomy slug.', 'mpc-clearvibe-wp' ) );
		}

		if ( taxonomy_exists( $taxonomy ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_taxonomy_exists', __( 'Taxonomy already exists.', 'mpc-clearvibe-wp' ) );
		}

		if ( is_string( $object_type ) ) {
			$object_type = array( $object_type );
		}
		if ( ! is_array( $object_type ) ) {
			$object_type = array( 'post' );
		}
		$object_type = array_values( array_filter( array_map( 'sanitize_key', $object_type ) ) );
		if ( empty( $object_type ) ) {
			$object_type = array( 'post' );
		}

		foreach ( $object_type as $type ) {
			if ( ! post_type_exists( $type ) ) {
				return new \WP_Error(
					'mpc_clearvibe_wp_post_type_not_found',
					sprintf(
						/* translators: %s: post type slug. */
						__( 'Post type %s not found.', 'mpc-clearvibe-wp' ),
						$type
					)
				);
			}
		}

		$args = array(
			'labels'        => array(),
			'hierarchical'  => ! empty( $input['hierarchical'] ),
			'public'        => ! isset( $input['public'] ) || $input['public'],
			'show_ui'       => ! isset( $input['show_ui'] ) || $input['show_ui'],
			'show_in_rest'  => ! isset( $input['show_in_rest'] ) || $input['show_in_rest'],
		);

		$label = isset( $input['label'] ) ? sanitize_text_field( $input['label'] ) : $taxonomy;
		$args['labels']['name']          = $label;
		$args['labels']['singular_name'] = $label;

		if ( isset( $input['labels'] ) && is_array( $input['labels'] ) ) {
			foreach ( $input['labels'] as $key => $value ) {
				$args['labels'][ sanitize_key( $key ) ] = sanitize_text_field( $value );
			}
		}

		if ( isset( $input['rewrite'] ) ) {
			$args['rewrite'] = $input['rewrite'];
		} else {
			$args['rewrite'] = array( 'slug' => $taxonomy );
		}

		register_taxonomy( $taxonomy, $object_type, $args );

		$stored           = get_option( self::TAX_OPTION, array() );
		$stored           = is_array( $stored ) ? $stored : array();
		$stored[ $taxonomy ] = array(
			'object_type' => $object_type,
			'args'        => $args,
		);
		update_option( self::TAX_OPTION, $stored, false );

		return array(
			'success'  => true,
			'taxonomy' => $taxonomy,
			'message'  => __( 'Taxonomy created.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute delete taxonomy.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function delete( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$taxonomy = isset( $input['taxonomy'] ) ? sanitize_key( $input['taxonomy'] ) : '';

		if ( '' === $taxonomy ) {
			return new \WP_Error( 'mpc_clearvibe_wp_missing_taxonomy', __( 'Taxonomy slug is required.', 'mpc-clearvibe-wp' ) );
		}

		$stored = get_option( self::TAX_OPTION, array() );
		if ( ! is_array( $stored ) || ! isset( $stored[ $taxonomy ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_managed', __( 'This taxonomy was not created by this plugin.', 'mpc-clearvibe-wp' ) );
		}

		unregister_taxonomy( $taxonomy );

		unset( $stored[ $taxonomy ] );
		update_option( self::TAX_OPTION, $stored, false );

		$map = get_option( self::MAP_OPTION, array() );
		$map = is_array( $map ) ? $map : array();
		$map = array_values(
			array_filter(
				$map,
				static function ( $pair ) use ( $taxonomy ) {
					return ( $pair['taxonomy'] ?? '' ) !== $taxonomy;
				}
			)
		);
		update_option( self::MAP_OPTION, $map, false );

		return array(
			'success'  => true,
			'taxonomy' => $taxonomy,
			'message'  => __( 'Taxonomy deleted. Terms are not removed.', 'mpc-clearvibe-wp' ),
		);
	}

	/**
	 * Execute list post terms.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function list_post_terms( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$post_id  = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		$taxonomy = isset( $input['taxonomy'] ) ? sanitize_key( $input['taxonomy'] ) : '';

		if ( $post_id <= 0 || ! get_post( $post_id ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Post not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( '' === $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_taxonomy_not_found', __( 'Taxonomy not found.', 'mpc-clearvibe-wp' ) );
		}

		$terms = wp_get_object_terms( $post_id, $taxonomy );
		if ( is_wp_error( $terms ) ) {
			return $terms;
		}

		$items = array();
		foreach ( $terms as $term ) {
			$items[] = array(
				'term_id' => $term->term_id,
				'name'    => $term->name,
				'slug'    => $term->slug,
				'count'   => $term->count,
				'parent'  => $term->parent,
			);
		}

		return array(
			'success' => true,
			'items'   => $items,
		);
	}

	/**
	 * Execute merge terms.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function merge_terms( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$source_id = isset( $input['source_id'] ) ? (int) $input['source_id'] : 0;
		$target_id = isset( $input['target_id'] ) ? (int) $input['target_id'] : 0;

		if ( $source_id <= 0 || $target_id <= 0 ) {
			return new \WP_Error( 'mpc_clearvibe_wp_invalid_ids', __( 'Source and target term IDs are required.', 'mpc-clearvibe-wp' ) );
		}

		if ( $source_id === $target_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_same_term', __( 'Source and target terms must be different.', 'mpc-clearvibe-wp' ) );
		}

		$source = get_term( $source_id );
		$target = get_term( $target_id );
		if ( ! $source || is_wp_error( $source ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_source_not_found', __( 'Source term not found.', 'mpc-clearvibe-wp' ) );
		}
		if ( ! $target || is_wp_error( $target ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_target_not_found', __( 'Target term not found.', 'mpc-clearvibe-wp' ) );
		}

		if ( $source->taxonomy !== $target->taxonomy ) {
			return new \WP_Error( 'mpc_clearvibe_wp_taxonomy_mismatch', __( 'Source and target terms must belong to the same taxonomy.', 'mpc-clearvibe-wp' ) );
		}

		$taxonomy = $source->taxonomy;

		$objects = get_objects_in_term( $source_id, $taxonomy );
		$moved   = 0;

		foreach ( $objects as $object_id ) {
			$result = wp_set_object_terms( $object_id, $target_id, $taxonomy, true );
			if ( ! is_wp_error( $result ) ) {
				$moved++;
			}
		}

		$deleted = wp_delete_term( $source_id, $taxonomy );
		if ( is_wp_error( $deleted ) ) {
			return $deleted;
		}

		return array(
			'success'   => true,
			'source_id' => $source_id,
			'target_id' => $target_id,
			'moved'     => $moved,
			'message'   => sprintf(
				/* translators: %d: number of posts moved. */
				__( 'Merged terms. %d posts moved.', 'mpc-clearvibe-wp' ),
				$moved
			),
		);
	}
}
