<?php
/**
 * WooCommerce product abilities.
 *
 * @package MPC_ClearVibe_WP_For_Woo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Products, variations, attributes, reviews, downloads, taxonomy, stock, bulk, and product meta abilities.
 */
class MPC_ClearVibe_WP_Woo_Products extends MPC_ClearVibe_WP_For_Woo {



	/**
	 * Ability definitions for this domain.
	 *
	 * @return array<string, array>
	 */
	public static function abilities(): array {
		return array(
			// Products.
			'mpc-clearvibe-wp/for-woo-list-products'        => self::list_products_ability(),
			'mpc-clearvibe-wp/for-woo-get-product'          => self::get_product_ability(),
			'mpc-clearvibe-wp/for-woo-create-product'       => self::create_product_ability(),
			'mpc-clearvibe-wp/for-woo-update-product'       => self::update_product_ability(),
			'mpc-clearvibe-wp/for-woo-delete-product'       => self::delete_product_ability(),
			// Product categories & tags.
			'mpc-clearvibe-wp/for-woo-list-product-categories' => self::list_product_categories_ability(),
			'mpc-clearvibe-wp/for-woo-create-product-category' => self::create_product_category_ability(),
			'mpc-clearvibe-wp/for-woo-delete-product-category' => self::delete_product_category_ability(),
			'mpc-clearvibe-wp/for-woo-list-product-tags'    => self::list_product_tags_ability(),
			// Product variations.
			'mpc-clearvibe-wp/for-woo-list-variations'      => self::list_variations_ability(),
			'mpc-clearvibe-wp/for-woo-get-variation'        => self::get_variation_ability(),
			'mpc-clearvibe-wp/for-woo-create-variation'     => self::create_variation_ability(),
			'mpc-clearvibe-wp/for-woo-update-variation'     => self::update_variation_ability(),
			'mpc-clearvibe-wp/for-woo-delete-variation'     => self::delete_variation_ability(),
			// Product attributes.
			'mpc-clearvibe-wp/for-woo-list-attributes'      => self::list_attributes_ability(),
			'mpc-clearvibe-wp/for-woo-create-attribute'     => self::create_attribute_ability(),
			'mpc-clearvibe-wp/for-woo-update-attribute'     => self::update_attribute_ability(),
			'mpc-clearvibe-wp/for-woo-delete-attribute'     => self::delete_attribute_ability(),
			// Product reviews.
			'mpc-clearvibe-wp/for-woo-list-reviews'         => self::list_reviews_ability(),
			'mpc-clearvibe-wp/for-woo-update-review-status' => self::update_review_status_ability(),
			'mpc-clearvibe-wp/for-woo-delete-review'        => self::delete_review_ability(),
			// Downloads.
			'mpc-clearvibe-wp/for-woo-list-downloads'       => self::list_downloads_ability(),
			'mpc-clearvibe-wp/for-woo-create-download'      => self::create_download_ability(),
			'mpc-clearvibe-wp/for-woo-update-download'      => self::update_download_ability(),
			'mpc-clearvibe-wp/for-woo-delete-download'      => self::delete_download_ability(),
			'mpc-clearvibe-wp/for-woo-update-stock'         => self::update_stock_ability(),
			'mpc-clearvibe-wp/for-woo-assign-shipping-class'  => self::assign_shipping_class_ability(),
			// Product tags CRUD.
			'mpc-clearvibe-wp/for-woo-create-product-tag' => self::create_product_tag_ability(),
			'mpc-clearvibe-wp/for-woo-update-product-tag' => self::update_product_tag_ability(),
			'mpc-clearvibe-wp/for-woo-delete-product-tag' => self::delete_product_tag_ability(),
			// Product bulk actions.
			'mpc-clearvibe-wp/for-woo-bulk-update-price'  => self::bulk_update_price_ability(),
			'mpc-clearvibe-wp/for-woo-bulk-update-status' => self::bulk_update_status_ability(),
			'mpc-clearvibe-wp/for-woo-bulk-update-stock'  => self::bulk_update_stock_ability(),
			// Product attribute terms.
			'mpc-clearvibe-wp/for-woo-list-attribute-terms' => self::list_attribute_terms_ability(),
			'mpc-clearvibe-wp/for-woo-create-attribute-term' => self::create_attribute_term_ability(),
			'mpc-clearvibe-wp/for-woo-delete-attribute-term' => self::delete_attribute_term_ability(),
			// Product gallery + cross-sells/up-sells.
			'mpc-clearvibe-wp/for-woo-set-gallery'        => self::set_gallery_ability(),
			'mpc-clearvibe-wp/for-woo-set-cross-sells'    => self::set_cross_sells_ability(),
			'mpc-clearvibe-wp/for-woo-set-up-sells'       => self::set_up_sells_ability(),
			'mpc-clearvibe-wp/for-woo-set-related'        => self::set_related_ability(),
			// Product meta.
			'mpc-clearvibe-wp/for-woo-get-product-meta'   => self::get_product_meta_ability(),
			'mpc-clearvibe-wp/for-woo-update-product-meta' => self::update_product_meta_ability(),
			'mpc-clearvibe-wp/for-woo-delete-product-meta' => self::delete_product_meta_ability(),
		);
	}

	/**
	 * List products.
	 *
	 * @return array
	 */
	private static function list_products_ability(): array {
		return array(
			'label'               => __( 'List Products', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists WooCommerce products.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'per_page' => array(
						'type'        => 'integer',
						'description' => __( 'Products per page.', 'mpc-clearvibe-wp-for-woo' ),
						'default'     => 20,
						'minimum'     => 1,
						'maximum'     => 100,
					),
					'page'     => array(
						'type'        => 'integer',
						'description' => __( 'Page number.', 'mpc-clearvibe-wp-for-woo' ),
						'default'     => 1,
						'minimum'     => 1,
					),
					'status'   => array(
						'type'        => 'string',
						'description' => __( 'Product status.', 'mpc-clearvibe-wp-for-woo' ),
						'enum'        => array( 'publish', 'draft', 'pending', 'private', 'any' ),
						'default'     => 'any',
					),
					'search'   => array(
						'type'        => 'string',
						'description' => __( 'Filter by exact SKU.', 'mpc-clearvibe-wp-for-woo' ),
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'total'   => array( 'type' => 'integer' ),
					'items'   => array( 'type' => 'array' ),
				),
				'required'   => array( 'success', 'items' ),
			),
			'execute_callback'    => array( __CLASS__, 'list_products' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_products' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get product.
	 *
	 * @return array
	 */
	private static function get_product_ability(): array {
		return array(
			'label'               => __( 'Get Product', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Gets a WooCommerce product by ID.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Product ID.', 'mpc-clearvibe-wp-for-woo' ),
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
				),
				'required'   => array( 'success' ),
			),
			'execute_callback'    => array( __CLASS__, 'get_product' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create product.
	 *
	 * @return array
	 */
	private static function create_product_ability(): array {
		return array(
			'label'               => __( 'Create Product', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a simple WooCommerce product.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name'          => array(
						'type'        => 'string',
						'description' => __( 'Product name.', 'mpc-clearvibe-wp-for-woo' ),
						'minLength'   => 1,
					),
					'regular_price' => array(
						'type'        => 'string',
						'description' => __( 'Regular price.', 'mpc-clearvibe-wp-for-woo' ),
					),
					'sku'           => array(
						'type'        => 'string',
						'description' => __( 'SKU.', 'mpc-clearvibe-wp-for-woo' ),
					),
					'status'        => array(
						'type'        => 'string',
						'description' => __( 'Product status.', 'mpc-clearvibe-wp-for-woo' ),
						'enum'        => array( 'publish', 'draft', 'pending', 'private' ),
						'default'     => 'draft',
					),
					'description'   => array(
						'type'        => 'string',
						'description' => __( 'Product description.', 'mpc-clearvibe-wp-for-woo' ),
					),
				),
				'required'             => array( 'name' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array( 'type' => 'boolean' ),
					'id'      => array( 'type' => 'integer' ),
					'message' => array( 'type' => 'string' ),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'create_product' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'publish_products' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update product.
	 *
	 * @return array
	 */
	private static function update_product_ability(): array {
		return array(
			'label'               => __( 'Update Product', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates a simple WooCommerce product.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'            => array(
						'type'        => 'integer',
						'description' => __( 'Product ID.', 'mpc-clearvibe-wp-for-woo' ),
						'minimum'     => 1,
					),
					'name'          => array(
						'type'        => 'string',
						'description' => __( 'Product name.', 'mpc-clearvibe-wp-for-woo' ),
					),
					'regular_price' => array(
						'type'        => 'string',
						'description' => __( 'Regular price.', 'mpc-clearvibe-wp-for-woo' ),
					),
					'sku'           => array(
						'type'        => 'string',
						'description' => __( 'SKU.', 'mpc-clearvibe-wp-for-woo' ),
					),
					'status'        => array(
						'type'        => 'string',
						'description' => __( 'Product status.', 'mpc-clearvibe-wp-for-woo' ),
						'enum'        => array( 'publish', 'draft', 'pending', 'private' ),
					),
					'description'   => array(
						'type'        => 'string',
						'description' => __( 'Product description.', 'mpc-clearvibe-wp-for-woo' ),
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
			'execute_callback'    => array( __CLASS__, 'update_product' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'id' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Execute list products.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_products( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 20;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;
		$status   = isset( $input['status'] ) ? sanitize_key( (string) $input['status'] ) : 'any';
		$search   = isset( $input['search'] ) ? sanitize_text_field( (string) $input['search'] ) : '';

		$args = array(
			'limit'  => $per_page,
			'page'   => $page,
			'status' => $status,
			'return' => 'objects',
			'paginate' => true,
		);
		if ( '' !== $search ) {
			$args['sku'] = $search;
		}

		$query = new WC_Product_Query( $args );
		$result = $query->get_products();
		$products = is_object( $result ) && isset( $result->products ) ? $result->products : (array) $result;
		$total    = is_object( $result ) && isset( $result->total ) ? (int) $result->total : count( $products );

		$items = array();
		foreach ( $products as $product ) {
			if ( $product instanceof WC_Product ) {
				$items[] = self::format_product( $product );
			}
		}

		return array(
			'success' => true,
			'total'   => $total,
			'items'   => $items,
		);
	}

	/**
	 * Execute get product.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_product( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['id'] ) ? (int) $input['id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}

		return array_merge(
			array( 'success' => true ),
			self::format_product( $product, true )
		);
	}

	/**
	 * Execute create product.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function create_product( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$name  = isset( $input['name'] ) ? sanitize_text_field( (string) $input['name'] ) : '';
		if ( '' === $name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_name', __( 'Product name is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}

		$product = new WC_Product_Simple();
		self::apply_product_fields( $product, $input );
		$id = $product->save();
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_create_failed', __( 'Failed to create product.', 'mpc-clearvibe-wp-for-woo' ) );
		}

		return array(
			'success' => true,
			'id'      => (int) $id,
			'message' => __( 'Product created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute update product.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_product( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['id'] ) ? (int) $input['id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}

		self::apply_product_fields( $product, $input );
		$product->save();

		return array(
			'success' => true,
			'id'      => (int) $product->get_id(),
			'message' => __( 'Product updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	// ─── Ability definitions: new ─────────────────────────

	/**
	 * Delete product ability.
	 */
	private static function delete_product_ability(): array {
		return array(
			'label'               => __( 'Delete Product', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a WooCommerce product.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'      => array( 'type' => 'integer', 'minimum' => 1, 'description' => __( 'Product ID.', 'mpc-clearvibe-wp-for-woo' ) ),
					'force'   => array( 'type' => 'boolean', 'default' => false, 'description' => __( 'Delete permanently (skip trash).', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_product' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'delete_product', 'id' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List product categories ability.
	 */
	private static function list_product_categories_ability(): array {
		return array(
			'label'               => __( 'List Product Categories', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists product categories.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_product_categories' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create product category ability.
	 */
	private static function create_product_category_ability(): array {
		return array(
			'label'               => __( 'Create Product Category', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a product category.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name'        => array( 'type' => 'string', 'description' => __( 'Category name.', 'mpc-clearvibe-wp-for-woo' ) ),
					'description' => array( 'type' => 'string', 'format' => 'html' ),
					'parent'      => array( 'type' => 'integer', 'description' => __( 'Parent category ID.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'name' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_product_category' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete product category ability.
	 */
	private static function delete_product_category_ability(): array {
		return array(
			'label'               => __( 'Delete Product Category', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a product category.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_product_category' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List product tags ability.
	 */
	private static function list_product_tags_ability(): array {
		return array(
			'label'               => __( 'List Product Tags', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists product tags.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_product_tags' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( true ),
		);
	}

	// ─── Execute methods: new ─────────────────────────────

	/**
	 * Execute delete product.
	 */
	public static function delete_product( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['id'] ) ? (int) $input['id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$force = ! empty( $input['force'] );
		$product->delete( $force );
		return array(
			'success' => true,
			'id'      => (int) $input['id'],
			'message' => __( 'Product deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute list product categories.
	 */
	public static function list_product_categories( $input = null ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 100,
			)
		);
		$items = array();
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$items[] = array(
					'id'     => (int) $term->term_id,
					'name'   => $term->name,
					'slug'   => $term->slug,
					'parent' => (int) $term->parent,
					'count'  => (int) $term->count,
				);
			}
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute create product category.
	 */
	public static function create_product_category( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$name  = isset( $input['name'] ) ? sanitize_text_field( (string) $input['name'] ) : '';
		if ( '' === $name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_name', __( 'Category name is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$args = array();
		if ( isset( $input['description'] ) ) {
			$args['description'] = sanitize_text_field( (string) $input['description'] );
		}
		if ( isset( $input['parent'] ) ) {
			$args['parent'] = (int) $input['parent'];
		}
		$result = wp_insert_term( $name, 'product_cat', $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'success' => true,
			'id'      => (int) $result['term_id'],
			'message' => __( 'Product category created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete product category.
	 */
	public static function delete_product_category( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$result = wp_delete_term( $id, 'product_cat' );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Category not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Product category deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute list product tags.
	 */
	public static function list_product_tags( $input = null ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_tag',
				'hide_empty' => false,
				'number'     => 100,
			)
		);
		$items = array();
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$items[] = array(
					'id'   => (int) $term->term_id,
					'name' => $term->name,
					'slug' => $term->slug,
				);
			}
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	// ─── Ability definitions: batch 2 ─────────────────────

	/**
	 * List variations ability.
	 */
	private static function list_variations_ability(): array {
		return array(
			'label'               => __( 'List Variations', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists variations for a variable product.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'product_id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'product_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_variations' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get variation ability.
	 */
	private static function get_variation_ability(): array {
		return array(
			'label'               => __( 'Get Variation', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Gets a product variation by ID.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'   => array( 'type' => 'integer', 'minimum' => 1 ),
					'variation_id' => array( 'type' => 'integer', 'minimum' => 1 ),
				),
				'required'             => array( 'product_id', 'variation_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ) ) ),
			'execute_callback'    => array( __CLASS__, 'get_variation' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create variation ability.
	 */
	private static function create_variation_ability(): array {
		return array(
			'label'               => __( 'Create Variation', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a variation for a variable product.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'    => array( 'type' => 'integer', 'minimum' => 1 ),
					'sku'           => array( 'type' => 'string' ),
					'regular_price' => array( 'type' => 'string' ),
					'stock_qty'     => array( 'type' => 'integer' ),
					'attributes'    => array( 'type' => 'object', 'description' => __( 'Map of attribute slug → term name.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'product_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_variation' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update variation ability.
	 */
	private static function update_variation_ability(): array {
		return array(
			'label'               => __( 'Update Variation', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates a product variation.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'    => array( 'type' => 'integer', 'minimum' => 1 ),
					'variation_id'  => array( 'type' => 'integer', 'minimum' => 1 ),
					'sku'           => array( 'type' => 'string' ),
					'regular_price' => array( 'type' => 'string' ),
					'stock_qty'     => array( 'type' => 'integer' ),
					'status'        => array( 'type' => 'string', 'enum' => array( 'publish', 'private' ) ),
				),
				'required'             => array( 'product_id', 'variation_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_variation' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete variation ability.
	 */
	private static function delete_variation_ability(): array {
		return array(
			'label'               => __( 'Delete Variation', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a product variation.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'   => array( 'type' => 'integer', 'minimum' => 1 ),
					'variation_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'force'        => array( 'type' => 'boolean', 'default' => true ),
				),
				'required'             => array( 'product_id', 'variation_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_variation' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'delete_product', 'product_id' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List attributes ability.
	 */
	private static function list_attributes_ability(): array {
		return array(
			'label'               => __( 'List Attributes', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists product attributes.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_attributes' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create attribute ability.
	 */
	private static function create_attribute_ability(): array {
		return array(
			'label'               => __( 'Create Attribute', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a product attribute.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name'      => array( 'type' => 'string', 'description' => __( 'Attribute name.', 'mpc-clearvibe-wp-for-woo' ) ),
					'slug'      => array( 'type' => 'string', 'description' => __( 'Attribute slug (auto-generated if omitted).', 'mpc-clearvibe-wp-for-woo' ) ),
					'type'      => array( 'type' => 'string', 'default' => 'select' ),
					'order_by'  => array( 'type' => 'string', 'default' => 'menu_order' ),
					'has_archives' => array( 'type' => 'boolean', 'default' => false ),
				),
				'required'             => array( 'name' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_attribute' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update attribute ability.
	 */
	private static function update_attribute_ability(): array {
		return array(
			'label'               => __( 'Update Attribute', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates a product attribute.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'          => array( 'type' => 'integer', 'minimum' => 1 ),
					'name'        => array( 'type' => 'string' ),
					'slug'        => array( 'type' => 'string' ),
					'type'        => array( 'type' => 'string' ),
					'order_by'    => array( 'type' => 'string' ),
					'has_archives' => array( 'type' => 'boolean' ),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_attribute' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete attribute ability.
	 */
	private static function delete_attribute_ability(): array {
		return array(
			'label'               => __( 'Delete Attribute', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a product attribute.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_attribute' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List reviews ability.
	 */
	private static function list_reviews_ability(): array {
		return array(
			'label'               => __( 'List Reviews', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists product reviews.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id' => array( 'type' => 'integer', 'description' => __( 'Filter by product ID (0 = all).', 'mpc-clearvibe-wp-for-woo' ) ),
					'status'     => array( 'type' => 'string', 'enum' => array( 'hold', 'approved', 'spam', 'trash', 'all' ), 'default' => 'all' ),
					'per_page'   => array( 'type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100 ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'total' => array( 'type' => 'integer' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_reviews' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'moderate_comments' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update review status ability.
	 */
	private static function update_review_status_ability(): array {
		return array(
			'label'               => __( 'Update Review Status', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Approves, holds, spams, or trashes a product review.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'     => array( 'type' => 'integer', 'minimum' => 1, 'description' => __( 'Comment ID.', 'mpc-clearvibe-wp-for-woo' ) ),
					'status' => array( 'type' => 'string', 'enum' => array( 'approve', 'hold', 'spam', 'trash' ) ),
				),
				'required'             => array( 'id', 'status' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_review_status' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_comment', 'id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete review ability.
	 */
	private static function delete_review_ability(): array {
		return array(
			'label'               => __( 'Delete Review', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a product review.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ), 'force' => array( 'type' => 'boolean', 'default' => false ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_review' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'delete_comment', 'id' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List downloads ability.
	 */
	private static function list_downloads_ability(): array {
		return array(
			'label'               => __( 'List Downloads', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists downloadable product files for a product.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'product_id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'product_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_downloads' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create download ability.
	 */
	private static function create_download_ability(): array {
		return array(
			'label'               => __( 'Create Download', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Adds a downloadable file to a product.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'name'       => array( 'type' => 'string', 'description' => __( 'Download name.', 'mpc-clearvibe-wp-for-woo' ) ),
					'file_url'   => array( 'type' => 'string', 'description' => __( 'File URL or path.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'product_id', 'name', 'file_url' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'string' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_download' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update download ability.
	 */
	private static function update_download_ability(): array {
		return array(
			'label'               => __( 'Update Download', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates a downloadable file on a product.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'  => array( 'type' => 'integer', 'minimum' => 1 ),
					'download_id' => array( 'type' => 'string', 'description' => __( 'Download ID (hash).', 'mpc-clearvibe-wp-for-woo' ) ),
					'name'        => array( 'type' => 'string' ),
					'file_url'    => array( 'type' => 'string' ),
				),
				'required'             => array( 'product_id', 'download_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_download' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete download ability.
	 */
	private static function delete_download_ability(): array {
		return array(
			'label'               => __( 'Delete Download', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Removes a downloadable file from a product.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'  => array( 'type' => 'integer', 'minimum' => 1 ),
					'download_id' => array( 'type' => 'string' ),
				),
				'required'             => array( 'product_id', 'download_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_download' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Update stock ability.
	 */
	private static function update_stock_ability(): array {
		return array(
			'label'               => __( 'Update Stock', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates stock quantity for a product.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'     => array( 'type' => 'integer', 'minimum' => 1 ),
					'stock_quantity' => array( 'type' => 'integer', 'description' => __( 'New stock quantity (null to clear).', 'mpc-clearvibe-wp-for-woo' ) ),
					'manage_stock'   => array( 'type' => 'boolean', 'default' => true ),
				),
				'required'             => array( 'product_id', 'stock_quantity' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_stock' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	// ─── Execute methods: batch 2 ─────────────────────────

	/**
	 * Execute list variations.
	 */
	public static function list_variations( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$variation_ids = $product->get_children();
		$items         = array();
		foreach ( $variation_ids as $vid ) {
			$variation = wc_get_product( $vid );
			if ( $variation instanceof WC_Product_Variation ) {
				$items[] = self::format_variation( $variation );
			}
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute get variation.
	 */
	public static function get_variation( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$variation = wc_get_product( isset( $input['variation_id'] ) ? (int) $input['variation_id'] : 0 );
		if ( ! $variation instanceof WC_Product_Variation ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Variation not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array_merge( array( 'success' => true ), self::format_variation( $variation, true ) );
	}

	/**
	 * Execute create variation.
	 */
	public static function create_variation( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$product   = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $product->get_id() );
		if ( isset( $input['sku'] ) ) {
			$variation->set_sku( wc_clean( (string) $input['sku'] ) );
		}
		if ( isset( $input['regular_price'] ) ) {
			$variation->set_regular_price( wc_clean( (string) $input['regular_price'] ) );
		}
		if ( isset( $input['stock_qty'] ) ) {
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( (int) $input['stock_qty'] );
		}
		if ( isset( $input['attributes'] ) && is_array( $input['attributes'] ) ) {
			$variation->set_attributes( $input['attributes'] );
		}
		$variation->set_status( 'publish' );
		$id = $variation->save();
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_create_failed', __( 'Failed to create variation.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success' => true,
			'id'      => (int) $id,
			'message' => __( 'Variation created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute update variation.
	 */
	public static function update_variation( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$variation = wc_get_product( isset( $input['variation_id'] ) ? (int) $input['variation_id'] : 0 );
		if ( ! $variation instanceof WC_Product_Variation ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Variation not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		if ( isset( $input['sku'] ) ) {
			$variation->set_sku( wc_clean( (string) $input['sku'] ) );
		}
		if ( isset( $input['regular_price'] ) ) {
			$variation->set_regular_price( wc_clean( (string) $input['regular_price'] ) );
		}
		if ( isset( $input['stock_qty'] ) ) {
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( (int) $input['stock_qty'] );
		}
		if ( isset( $input['status'] ) ) {
			$variation->set_status( sanitize_key( (string) $input['status'] ) );
		}
		$variation->save();
		return array(
			'success' => true,
			'id'      => (int) $variation->get_id(),
			'message' => __( 'Variation updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete variation.
	 */
	public static function delete_variation( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$variation = wc_get_product( isset( $input['variation_id'] ) ? (int) $input['variation_id'] : 0 );
		if ( ! $variation instanceof WC_Product_Variation ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Variation not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$force = isset( $input['force'] ) ? (bool) $input['force'] : true;
		$variation->delete( $force );
		return array(
			'success' => true,
			'id'      => (int) $input['variation_id'],
			'message' => __( 'Variation deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute list attributes.
	 */
	public static function list_attributes(): array {
		$attributes = wc_get_attribute_taxonomies();
		$items      = array();
		foreach ( $attributes as $attr ) {
			$items[] = array(
				'id'           => (int) $attr->attribute_id,
				'name'         => $attr->attribute_label,
				'slug'         => $attr->attribute_name,
				'type'         => $attr->attribute_type,
				'order_by'     => $attr->attribute_orderby,
				'has_archives' => (bool) $attr->attribute_public,
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute create attribute.
	 */
	public static function create_attribute( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$name  = isset( $input['name'] ) ? sanitize_text_field( (string) $input['name'] ) : '';
		if ( '' === $name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_name', __( 'Attribute name is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$slug = isset( $input['slug'] ) ? sanitize_key( (string) $input['slug'] ) : wc_sanitize_taxonomy_name( $name );
		$args = array(
			'name'         => $name,
			'slug'         => $slug,
			'type'         => isset( $input['type'] ) ? sanitize_key( (string) $input['type'] ) : 'select',
			'order_by'     => isset( $input['order_by'] ) ? sanitize_key( (string) $input['order_by'] ) : 'menu_order',
			'has_archives' => ! empty( $input['has_archives'] ),
		);
		$id = wc_create_attribute( $args );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		return array(
			'success' => true,
			'id'      => (int) $id,
			'slug'    => $slug,
			'message' => __( 'Attribute created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute update attribute.
	 */
	public static function update_attribute( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Attribute ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$args = array();
		if ( isset( $input['name'] ) ) {
			$args['name'] = sanitize_text_field( (string) $input['name'] );
		}
		if ( isset( $input['slug'] ) ) {
			$args['slug'] = sanitize_key( (string) $input['slug'] );
		}
		if ( isset( $input['type'] ) ) {
			$args['type'] = sanitize_key( (string) $input['type'] );
		}
		if ( isset( $input['order_by'] ) ) {
			$args['order_by'] = sanitize_key( (string) $input['order_by'] );
		}
		if ( isset( $input['has_archives'] ) ) {
			$args['has_archives'] = (bool) $input['has_archives'];
		}
		$result = wc_update_attribute( $id, $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Attribute updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete attribute.
	 */
	public static function delete_attribute( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Attribute ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$result = wc_delete_attribute( $id );
		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Attribute not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Attribute deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute list reviews.
	 */
	public static function list_reviews( $input = null ): array {
		$input      = is_array( $input ) ? $input : array();
		$product_id = isset( $input['product_id'] ) ? (int) $input['product_id'] : 0;
		$status     = isset( $input['status'] ) ? sanitize_key( (string) $input['status'] ) : 'all';
		$per_page   = isset( $input['per_page'] ) ? (int) $input['per_page'] : 20;
		$args       = array(
			'number'  => $per_page,
			'status'  => 'all' === $status ? 'all' : $status,
			'type'    => 'review',
		);
		if ( $product_id > 0 ) {
			$args['post_id'] = $product_id;
		}
		$comments = get_comments( $args );
		$items    = array();
		foreach ( $comments as $comment ) {
			$items[] = array(
				'id'         => (int) $comment->comment_ID,
				'product_id' => (int) $comment->comment_post_ID,
				'author'     => $comment->comment_author,
				'email'      => $comment->comment_author_email,
				'content'    => $comment->comment_content,
				'status'     => wp_get_comment_status( $comment ),
				'rating'     => (int) get_comment_meta( $comment->comment_ID, 'rating', true ),
				'date'       => $comment->comment_date,
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute update review status.
	 */
	public static function update_review_status( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$id     = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$status = isset( $input['status'] ) ? sanitize_key( (string) $input['status'] ) : '';
		if ( ! $id || '' === $status ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Review ID and status are required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$result = wp_set_comment_status( $id, $status );
		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Review not found or status change failed.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success' => true,
			'id'      => $id,
			'status'  => $status,
			'message' => __( 'Review status updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete review.
	 */
	public static function delete_review( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$force = ! empty( $input['force'] );
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Review ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$result = wp_delete_comment( $id, $force );
		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Review not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Review deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute list downloads.
	 */
	public static function list_downloads( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$downloads = $product->get_downloads();
		$items     = array();
		foreach ( $downloads as $id => $download ) {
			$items[] = array(
				'id'       => $id,
				'name'     => $download->get_name(),
				'file_url' => $download->get_file(),
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute create download.
	 */
	public static function create_download( $input = null ): array|\WP_Error {
		$input     = is_array( $input ) ? $input : array();
		$product   = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$name     = isset( $input['name'] ) ? sanitize_text_field( (string) $input['name'] ) : '';
		$file_url = isset( $input['file_url'] ) ? esc_url_raw( (string) $input['file_url'] ) : '';
		if ( '' === $name || '' === $file_url ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Name and file URL are required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$download = new WC_Product_Download();
		$download->set_name( $name );
		$download->set_file( $file_url );
		$id = md5( $file_url );
		$downloads         = $product->get_downloads();
		$downloads[ $id ] = $download;
		$product->set_downloads( $downloads );
		$product->set_downloadable( true );
		$product->save();
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Download added.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute update download.
	 */
	public static function update_download( $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$product     = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$download_id = isset( $input['download_id'] ) ? sanitize_key( (string) $input['download_id'] ) : '';
		$downloads   = $product->get_downloads();
		if ( ! isset( $downloads[ $download_id ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Download not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$download = $downloads[ $download_id ];
		if ( isset( $input['name'] ) ) {
			$download->set_name( sanitize_text_field( (string) $input['name'] ) );
		}
		if ( isset( $input['file_url'] ) ) {
			$download->set_file( esc_url_raw( (string) $input['file_url'] ) );
		}
		$downloads[ $download_id ] = $download;
		$product->set_downloads( $downloads );
		$product->save();
		return array(
			'success' => true,
			'id'      => $download_id,
			'message' => __( 'Download updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete download.
	 */
	public static function delete_download( $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$product     = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$download_id = isset( $input['download_id'] ) ? sanitize_key( (string) $input['download_id'] ) : '';
		$downloads   = $product->get_downloads();
		if ( ! isset( $downloads[ $download_id ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Download not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		unset( $downloads[ $download_id ] );
		$product->set_downloads( $downloads );
		if ( empty( $downloads ) ) {
			$product->set_downloadable( false );
		}
		$product->save();
		return array(
			'success' => true,
			'id'      => $download_id,
			'message' => __( 'Download deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute update stock.
	 */
	public static function update_stock( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$manage_stock = isset( $input['manage_stock'] ) ? (bool) $input['manage_stock'] : true;
		$product->set_manage_stock( $manage_stock );
		if ( isset( $input['stock_quantity'] ) ) {
			$product->set_stock_quantity( (int) $input['stock_quantity'] );
		}
		$product->save();
		return array(
			'success'        => true,
			'id'             => (int) $product->get_id(),
			'stock_quantity' => $product->get_stock_quantity(),
			'stock_status'   => $product->get_stock_status(),
			'message'        => __( 'Stock updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Assign shipping class ability.
	 */
	private static function assign_shipping_class_ability(): array {
		return array(
			'label'               => __( 'Assign Shipping Class', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Assigns a shipping class to a product.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'        => array( 'type' => 'integer', 'minimum' => 1 ),
					'shipping_class_id' => array( 'type' => 'integer', 'description' => __( '0 to remove.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'product_id', 'shipping_class_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'assign_shipping_class' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Create product tag ability.
	 */
	private static function create_product_tag_ability(): array {
		return array(
			'label'               => __( 'Create Product Tag', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a product tag.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name'        => array( 'type' => 'string' ),
					'description' => array( 'type' => 'string', 'format' => 'html' ),
					'slug'        => array( 'type' => 'string' ),
				),
				'required'             => array( 'name' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_product_tag' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update product tag ability.
	 */
	private static function update_product_tag_ability(): array {
		return array(
			'label'               => __( 'Update Product Tag', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates a product tag.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'          => array( 'type' => 'integer', 'minimum' => 1 ),
					'name'        => array( 'type' => 'string' ),
					'description' => array( 'type' => 'string', 'format' => 'html' ),
					'slug'        => array( 'type' => 'string' ),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_product_tag' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete product tag ability.
	 */
	private static function delete_product_tag_ability(): array {
		return array(
			'label'               => __( 'Delete Product Tag', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a product tag.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_product_tag' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Bulk update price ability.
	 */
	private static function bulk_update_price_ability(): array {
		return array(
			'label'               => __( 'Bulk Update Price', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates regular price for multiple products.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_ids'    => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => __( 'Product IDs.', 'mpc-clearvibe-wp-for-woo' ) ),
					'regular_price'  => array( 'type' => 'string', 'description' => __( 'New price.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'product_ids', 'regular_price' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'updated' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'bulk_update_price' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_products' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Bulk update status ability.
	 */
	private static function bulk_update_status_ability(): array {
		return array(
			'label'               => __( 'Bulk Update Status', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates status for multiple products.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_ids' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
					'status'      => array( 'type' => 'string', 'enum' => array( 'publish', 'draft', 'pending', 'private' ) ),
				),
				'required'             => array( 'product_ids', 'status' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'updated' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'bulk_update_status' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_products' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Bulk update stock ability.
	 */
	private static function bulk_update_stock_ability(): array {
		return array(
			'label'               => __( 'Bulk Update Stock', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates stock quantity for multiple products.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_ids'    => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
					'stock_quantity' => array( 'type' => 'integer' ),
				),
				'required'             => array( 'product_ids', 'stock_quantity' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'updated' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'bulk_update_stock' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_products' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * List attribute terms ability.
	 */
	private static function list_attribute_terms_ability(): array {
		return array(
			'label'               => __( 'List Attribute Terms', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists terms for a product attribute.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'attribute_id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'attribute_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_attribute_terms' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create attribute term ability.
	 */
	private static function create_attribute_term_ability(): array {
		return array(
			'label'               => __( 'Create Attribute Term', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a term for a product attribute.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'attribute_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'name'         => array( 'type' => 'string' ),
					'slug'         => array( 'type' => 'string' ),
				),
				'required'             => array( 'attribute_id', 'name' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_attribute_term' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete attribute term ability.
	 */
	private static function delete_attribute_term_ability(): array {
		return array(
			'label'               => __( 'Delete Attribute Term', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a term from a product attribute.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'attribute_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'term_id'      => array( 'type' => 'integer', 'minimum' => 1 ),
				),
				'required'             => array( 'attribute_id', 'term_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_attribute_term' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Set gallery ability.
	 */
	private static function set_gallery_ability(): array {
		return array(
			'label'               => __( 'Set Product Gallery', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Sets the image gallery for a product.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'   => array( 'type' => 'integer', 'minimum' => 1 ),
					'attachment_ids' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => __( 'Attachment IDs.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'product_id', 'attachment_ids' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'set_gallery' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Set cross-sells ability.
	 */
	private static function set_cross_sells_ability(): array {
		return array(
			'label'               => __( 'Set Cross-sells', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Sets cross-sell products.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'   => array( 'type' => 'integer', 'minimum' => 1 ),
					'product_ids'  => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
				),
				'required'             => array( 'product_id', 'product_ids' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'set_cross_sells' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Set up-sells ability.
	 */
	private static function set_up_sells_ability(): array {
		return array(
			'label'               => __( 'Set Up-sells', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Sets up-sell products.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'   => array( 'type' => 'integer', 'minimum' => 1 ),
					'product_ids'  => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
				),
				'required'             => array( 'product_id', 'product_ids' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'set_up_sells' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Set related ability.
	 */
	private static function set_related_ability(): array {
		return array(
			'label'               => __( 'Set Related Products', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Sets related products (overrides automatic matching).', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id'   => array( 'type' => 'integer', 'minimum' => 1 ),
					'product_ids'  => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
				),
				'required'             => array( 'product_id', 'product_ids' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'set_related' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Get product meta ability.
	 */
	private static function get_product_meta_ability(): array {
		return array(
			'label'               => __( 'Get Product Meta', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Gets product meta by key.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'key'        => array( 'type' => 'string' ),
				),
				'required'             => array( 'product_id', 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ) ) ),
			'execute_callback'    => array( __CLASS__, 'get_product_meta' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update product meta ability.
	 */
	private static function update_product_meta_ability(): array {
		return array(
			'label'               => __( 'Update Product Meta', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Adds or updates product meta.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'key'        => array( 'type' => 'string' ),
					'value'      => array( 'type' => 'string' ),
				),
				'required'             => array( 'product_id', 'key', 'value' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_product_meta' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete product meta ability.
	 */
	private static function delete_product_meta_ability(): array {
		return array(
			'label'               => __( 'Delete Product Meta', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes product meta by key.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'product_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'key'        => array( 'type' => 'string' ),
				),
				'required'             => array( 'product_id', 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_product_meta' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_product', 'product_id' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Execute assign shipping class.
	 */
	public static function assign_shipping_class( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$class_id = isset( $input['shipping_class_id'] ) ? (int) $input['shipping_class_id'] : 0;
		$product->set_shipping_class_id( $class_id );
		$product->save();
		return array(
			'success' => true,
			'id'      => (int) $product->get_id(),
			'shipping_class_id' => $class_id,
			'message' => __( 'Shipping class assigned.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute create product tag.
	 */
	public static function create_product_tag( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$name  = isset( $input['name'] ) ? sanitize_text_field( (string) $input['name'] ) : '';
		if ( '' === $name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_name', __( 'Tag name is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$args = array();
		if ( isset( $input['slug'] ) ) {
			$args['slug'] = sanitize_key( (string) $input['slug'] );
		}
		if ( isset( $input['description'] ) ) {
			$args['description'] = sanitize_text_field( (string) $input['description'] );
		}
		$result = wp_insert_term( $name, 'product_tag', $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'success' => true,
			'id'      => (int) $result['term_id'],
			'message' => __( 'Product tag created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute update product tag.
	 */
	public static function update_product_tag( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Tag ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$args = array();
		if ( isset( $input['name'] ) ) {
			$args['name'] = sanitize_text_field( (string) $input['name'] );
		}
		if ( isset( $input['slug'] ) ) {
			$args['slug'] = sanitize_key( (string) $input['slug'] );
		}
		if ( isset( $input['description'] ) ) {
			$args['description'] = sanitize_text_field( (string) $input['description'] );
		}
		$result = wp_update_term( $id, 'product_tag', $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Product tag updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete product tag.
	 */
	public static function delete_product_tag( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Tag ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$result = wp_delete_term( $id, 'product_tag' );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product tag not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Product tag deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute bulk update price.
	 */
	public static function bulk_update_price( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$ids      = isset( $input['product_ids'] ) && is_array( $input['product_ids'] ) ? array_map( 'intval', $input['product_ids'] ) : array();
		$price    = isset( $input['regular_price'] ) ? wc_clean( (string) $input['regular_price'] ) : '';
		if ( empty( $ids ) || '' === $price ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Product IDs and price are required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$updated = 0;
		foreach ( $ids as $pid ) {
			$product = wc_get_product( $pid );
			if ( $product instanceof WC_Product ) {
				$product->set_regular_price( $price );
				$product->save();
				++$updated;
			}
		}
		return array(
			'success' => true,
			'updated' => $updated,
			'message' => sprintf( /* translators: %d: count */ __( '%d products updated.', 'mpc-clearvibe-wp-for-woo' ), $updated ),
		);
	}

	/**
	 * Execute bulk update status.
	 */
	public static function bulk_update_status( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$ids    = isset( $input['product_ids'] ) && is_array( $input['product_ids'] ) ? array_map( 'intval', $input['product_ids'] ) : array();
		$status = isset( $input['status'] ) ? sanitize_key( (string) $input['status'] ) : '';
		if ( empty( $ids ) || '' === $status ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Product IDs and status are required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$updated = 0;
		foreach ( $ids as $pid ) {
			$product = wc_get_product( $pid );
			if ( $product instanceof WC_Product ) {
				$product->set_status( $status );
				$product->save();
				++$updated;
			}
		}
		return array(
			'success' => true,
			'updated' => $updated,
			'message' => sprintf( /* translators: %d: count */ __( '%d products updated.', 'mpc-clearvibe-wp-for-woo' ), $updated ),
		);
	}

	/**
	 * Execute bulk update stock.
	 */
	public static function bulk_update_stock( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$ids   = isset( $input['product_ids'] ) && is_array( $input['product_ids'] ) ? array_map( 'intval', $input['product_ids'] ) : array();
		$qty   = isset( $input['stock_quantity'] ) ? (int) $input['stock_quantity'] : 0;
		if ( empty( $ids ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Product IDs are required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$updated = 0;
		foreach ( $ids as $pid ) {
			$product = wc_get_product( $pid );
			if ( $product instanceof WC_Product ) {
				$product->set_manage_stock( true );
				$product->set_stock_quantity( $qty );
				$product->save();
				++$updated;
			}
		}
		return array(
			'success' => true,
			'updated' => $updated,
			'message' => sprintf( /* translators: %d: count */ __( '%d products updated.', 'mpc-clearvibe-wp-for-woo' ), $updated ),
		);
	}

	/**
	 * Execute list attribute terms.
	 */
	public static function list_attribute_terms( $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$attr_id     = isset( $input['attribute_id'] ) ? (int) $input['attribute_id'] : 0;
		$attributes  = wc_get_attribute_taxonomies();
		$attr_slug   = '';
		foreach ( $attributes as $attr ) {
			if ( (int) $attr->attribute_id === $attr_id ) {
				$attr_slug = 'pa_' . $attr->attribute_name;
				break;
			}
		}
		if ( '' === $attr_slug ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Attribute not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$terms = get_terms( array( 'taxonomy' => $attr_slug, 'hide_empty' => false, 'number' => 100 ) );
		$items = array();
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$items[] = array(
					'id'   => (int) $term->term_id,
					'name' => $term->name,
					'slug' => $term->slug,
				);
			}
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute create attribute term.
	 */
	public static function create_attribute_term( $input = null ): array|\WP_Error {
		$input      = is_array( $input ) ? $input : array();
		$attr_id    = isset( $input['attribute_id'] ) ? (int) $input['attribute_id'] : 0;
		$attributes = wc_get_attribute_taxonomies();
		$attr_slug  = '';
		foreach ( $attributes as $attr ) {
			if ( (int) $attr->attribute_id === $attr_id ) {
				$attr_slug = 'pa_' . $attr->attribute_name;
				break;
			}
		}
		if ( '' === $attr_slug ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Attribute not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$name = isset( $input['name'] ) ? sanitize_text_field( (string) $input['name'] ) : '';
		if ( '' === $name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_name', __( 'Term name is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$args = array();
		if ( isset( $input['slug'] ) ) {
			$args['slug'] = sanitize_key( (string) $input['slug'] );
		}
		$result = wp_insert_term( $name, $attr_slug, $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'success' => true,
			'id'      => (int) $result['term_id'],
			'message' => __( 'Attribute term created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete attribute term.
	 */
	public static function delete_attribute_term( $input = null ): array|\WP_Error {
		$input      = is_array( $input ) ? $input : array();
		$attr_id    = isset( $input['attribute_id'] ) ? (int) $input['attribute_id'] : 0;
		$term_id    = isset( $input['term_id'] ) ? (int) $input['term_id'] : 0;
		$attributes = wc_get_attribute_taxonomies();
		$attr_slug  = '';
		foreach ( $attributes as $attr ) {
			if ( (int) $attr->attribute_id === $attr_id ) {
				$attr_slug = 'pa_' . $attr->attribute_name;
				break;
			}
		}
		if ( '' === $attr_slug ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Attribute not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$result = wp_delete_term( $term_id, $attr_slug );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Term not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success' => true,
			'id'      => $term_id,
			'message' => __( 'Attribute term deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute set gallery.
	 */
	public static function set_gallery( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$ids = isset( $input['attachment_ids'] ) && is_array( $input['attachment_ids'] ) ? array_map( 'intval', $input['attachment_ids'] ) : array();
		$product->set_gallery_image_ids( $ids );
		$product->save();
		return array(
			'success' => true,
			'id'      => (int) $product->get_id(),
			'message' => __( 'Gallery updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute set cross-sells.
	 */
	public static function set_cross_sells( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$ids = isset( $input['product_ids'] ) && is_array( $input['product_ids'] ) ? array_map( 'intval', $input['product_ids'] ) : array();
		$product->set_cross_sell_ids( $ids );
		$product->save();
		return array(
			'success' => true,
			'id'      => (int) $product->get_id(),
			'message' => __( 'Cross-sells updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute set up-sells.
	 */
	public static function set_up_sells( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$ids = isset( $input['product_ids'] ) && is_array( $input['product_ids'] ) ? array_map( 'intval', $input['product_ids'] ) : array();
		$product->set_upsell_ids( $ids );
		$product->save();
		return array(
			'success' => true,
			'id'      => (int) $product->get_id(),
			'message' => __( 'Up-sells updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute set related.
	 */
	public static function set_related( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$ids = isset( $input['product_ids'] ) && is_array( $input['product_ids'] ) ? array_map( 'intval', $input['product_ids'] ) : array();
		update_post_meta( $product->get_id(), '_related_ids', $ids );
		return array(
			'success' => true,
			'id'      => (int) $product->get_id(),
			'message' => __( 'Related products updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute get product meta.
	 */
	public static function get_product_meta( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$key   = isset( $input['key'] ) ? sanitize_key( (string) $input['key'] ) : '';
		$value = $product->get_meta( $key );
		return array(
			'success' => true,
			'key'     => $key,
			'value'   => $value,
		);
	}

	/**
	 * Execute update product meta.
	 */
	public static function update_product_meta( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$key   = isset( $input['key'] ) ? sanitize_key( (string) $input['key'] ) : '';
		$value = isset( $input['value'] ) ? sanitize_text_field( (string) $input['value'] ) : '';
		if ( '' === $key ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Meta key is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$product->update_meta_data( $key, $value );
		$product->save();
		return array(
			'success' => true,
			'key'     => $key,
			'message' => __( 'Product meta updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete product meta.
	 */
	public static function delete_product_meta( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$product = wc_get_product( isset( $input['product_id'] ) ? (int) $input['product_id'] : 0 );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$key = isset( $input['key'] ) ? sanitize_key( (string) $input['key'] ) : '';
		if ( '' === $key ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Meta key is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$product->delete_meta_data( $key );
		$product->save();
		return array(
			'success' => true,
			'key'     => $key,
			'message' => __( 'Product meta deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

}
