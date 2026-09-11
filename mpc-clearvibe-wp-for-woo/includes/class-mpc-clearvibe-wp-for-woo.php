<?php
/**
 * WooCommerce ability provider.
 *
 * @package MPC_ClearVibe_WP_For_Woo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Basic product and order abilities.
 */
class MPC_ClearVibe_WP_For_Woo implements MPC_ClearVibe_WP_Provider {

	/**
	 * Category slug.
	 *
	 * @var string
	 */
	const CATEGORY = 'for-woo';

	/**
	 * Category slug for customer personal data.
	 *
	 * @var string
	 */
	const CATEGORY_CUSTOMERS = 'for-woo-customers';

	/**
	 * Add this class to the ClearVibe loader.
	 *
	 * @param array<int, class-string> $groups Provider classes.
	 * @return array<int, class-string>
	 */
	public static function register_provider( array $groups ): array {
		$groups[] = __CLASS__;
		return $groups;
	}

	/**
	 * Register the WooCommerce ability category.
	 *
	 * @param array<string, array{label: string, description: string}> $categories Categories.
	 * @return array<string, array{label: string, description: string}>
	 */
	public static function register_category( array $categories ): array {
		$categories[ self::CATEGORY ] = array(
			'label'       => 'WooCommerce',
			'description' => 'WooCommerce products, orders, coupons, and store tools.',
		);
		$categories[ self::CATEGORY_CUSTOMERS ] = array(
			'label'       => 'WooCommerce customers',
			'description' => 'Customer names, emails, and addresses. Personal data.',
		);
		return $categories;
	}

	/**
	 * Allow the woocommerce category in application-password scopes.
	 *
	 * @param array<int, string> $categories Category slugs.
	 * @return array<int, string>
	 */
	public static function register_ability_category( array $categories ): array {
		$categories[] = self::CATEGORY;
		$categories[] = self::CATEGORY_CUSTOMERS;
		return $categories;
	}

	/**
	 * Keep WooCommerce tools off until an administrator enables them.
	 *
	 * @param array<int, string> $categories Disabled category slugs.
	 * @return array<int, string>
	 */
	public static function disable_by_default( array $categories ): array {
		$categories[] = self::CATEGORY;
		$categories[] = self::CATEGORY_CUSTOMERS;
		return $categories;
	}

	/**
	 * Warn that the customers category exposes personal data.
	 *
	 * @param array<string, string> $warnings Category warnings.
	 * @return array<string, string>
	 */
	public static function register_category_warnings( array $warnings ): array {
		$warnings[ self::CATEGORY_CUSTOMERS ] = __( 'Personal data: names, emails, and addresses. Enable only if you accept the privacy risk (GDPR). An MCP client will be able to read and edit this data.', 'mpc-clearvibe-wp-for-woo' );
		$warnings[ self::CATEGORY ]           = __( 'Orders can include a customer ID. Customer names and emails are in the separate WooCommerce customers category, which stays off until you enable it.', 'mpc-clearvibe-wp-for-woo' );
		return $warnings;
	}

	/**
	 * Keep the customers category disabled even if store tools were already configured.
	 *
	 * @return void
	 */
	public static function seed_customers_disabled(): void {
		if ( get_option( 'mpc_clearvibe_wp_woo_customers_seeded' ) ) {
			return;
		}

		$disabled = get_option( 'simple_press_mpc_disabled_categories', false );
		if ( is_array( $disabled ) && ! in_array( self::CATEGORY_CUSTOMERS, $disabled, true ) ) {
			$disabled[] = self::CATEGORY_CUSTOMERS;
			update_option( 'simple_press_mpc_disabled_categories', $disabled );
		}

		add_option( 'mpc_clearvibe_wp_woo_customers_seeded', 1, '', false );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_abilities(): array {
		return array(
			// Products.
			'mpc-clearvibe-wp/for-woo-list-products'        => self::list_products_ability(),
			'mpc-clearvibe-wp/for-woo-get-product'          => self::get_product_ability(),
			'mpc-clearvibe-wp/for-woo-create-product'       => self::create_product_ability(),
			'mpc-clearvibe-wp/for-woo-update-product'       => self::update_product_ability(),
			'mpc-clearvibe-wp/for-woo-delete-product'       => self::delete_product_ability(),
			// Orders.
			'mpc-clearvibe-wp/for-woo-list-orders'          => self::list_orders_ability(),
			'mpc-clearvibe-wp/for-woo-get-order'            => self::get_order_ability(),
			'mpc-clearvibe-wp/for-woo-update-order-status'  => self::update_order_status_ability(),
			'mpc-clearvibe-wp/for-woo-list-refunds'         => self::list_refunds_ability(),
			'mpc-clearvibe-wp/for-woo-create-refund'        => self::create_refund_ability(),
			// Customers.
			'mpc-clearvibe-wp/for-woo-list-customers'       => self::list_customers_ability(),
			'mpc-clearvibe-wp/for-woo-get-customer'        => self::get_customer_ability(),
			'mpc-clearvibe-wp/for-woo-create-customer'     => self::create_customer_ability(),
			'mpc-clearvibe-wp/for-woo-update-customer'     => self::update_customer_ability(),
			'mpc-clearvibe-wp/for-woo-delete-customer'      => self::delete_customer_ability(),
			// Coupons.
			'mpc-clearvibe-wp/for-woo-list-coupons'        => self::list_coupons_ability(),
			'mpc-clearvibe-wp/for-woo-get-coupon'          => self::get_coupon_ability(),
			'mpc-clearvibe-wp/for-woo-create-coupon'       => self::create_coupon_ability(),
			'mpc-clearvibe-wp/for-woo-delete-coupon'       => self::delete_coupon_ability(),
			// Product categories & tags.
			'mpc-clearvibe-wp/for-woo-list-product-categories' => self::list_product_categories_ability(),
			'mpc-clearvibe-wp/for-woo-create-product-category' => self::create_product_category_ability(),
			'mpc-clearvibe-wp/for-woo-delete-product-category' => self::delete_product_category_ability(),
			'mpc-clearvibe-wp/for-woo-list-product-tags'    => self::list_product_tags_ability(),
			// Reports.
			'mpc-clearvibe-wp/for-woo-sales-report'        => self::sales_report_ability(),
			'mpc-clearvibe-wp/for-woo-orders-report'       => self::orders_report_ability(),
			'mpc-clearvibe-wp/for-woo-products-report'     => self::products_report_ability(),
			'mpc-clearvibe-wp/for-woo-customers-report'    => self::customers_report_ability(),
			// Shipping & Payment.
			'mpc-clearvibe-wp/for-woo-list-shipping-methods' => self::list_shipping_methods_ability(),
			'mpc-clearvibe-wp/for-woo-list-payment-gateways' => self::list_payment_gateways_ability(),
			'mpc-clearvibe-wp/for-woo-update-payment-gateway' => self::update_payment_gateway_ability(),
			// Tax.
			'mpc-clearvibe-wp/for-woo-list-tax-rates'      => self::list_tax_rates_ability(),
			'mpc-clearvibe-wp/for-woo-create-tax-rate'      => self::create_tax_rate_ability(),
			'mpc-clearvibe-wp/for-woo-delete-tax-rate'      => self::delete_tax_rate_ability(),
			// Settings.
			'mpc-clearvibe-wp/for-woo-get-settings'        => self::get_settings_ability(),
			'mpc-clearvibe-wp/for-woo-update-settings'      => self::update_settings_ability(),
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
			// Order notes.
			'mpc-clearvibe-wp/for-woo-list-order-notes'     => self::list_order_notes_ability(),
			'mpc-clearvibe-wp/for-woo-create-order-note'    => self::create_order_note_ability(),
			'mpc-clearvibe-wp/for-woo-delete-order-note'    => self::delete_order_note_ability(),
			// Downloads.
			'mpc-clearvibe-wp/for-woo-list-downloads'       => self::list_downloads_ability(),
			'mpc-clearvibe-wp/for-woo-create-download'      => self::create_download_ability(),
			'mpc-clearvibe-wp/for-woo-update-download'      => self::update_download_ability(),
			'mpc-clearvibe-wp/for-woo-delete-download'      => self::delete_download_ability(),
			// Shipping zones.
			'mpc-clearvibe-wp/for-woo-list-shipping-zones'  => self::list_shipping_zones_ability(),
			'mpc-clearvibe-wp/for-woo-create-shipping-zone' => self::create_shipping_zone_ability(),
			'mpc-clearvibe-wp/for-woo-update-shipping-zone' => self::update_shipping_zone_ability(),
			'mpc-clearvibe-wp/for-woo-delete-shipping-zone' => self::delete_shipping_zone_ability(),
			'mpc-clearvibe-wp/for-woo-add-shipping-zone-method' => self::add_shipping_zone_method_ability(),
			// Misc.
			'mpc-clearvibe-wp/for-woo-update-coupon'        => self::update_coupon_ability(),
			'mpc-clearvibe-wp/for-woo-customer-orders'      => self::customer_orders_ability(),
			'mpc-clearvibe-wp/for-woo-update-stock'         => self::update_stock_ability(),
			'mpc-clearvibe-wp/for-woo-list-tax-classes'     => self::list_tax_classes_ability(),
			'mpc-clearvibe-wp/for-woo-create-tax-class'     => self::create_tax_class_ability(),
			'mpc-clearvibe-wp/for-woo-delete-tax-class'     => self::delete_tax_class_ability(),
			'mpc-clearvibe-wp/for-woo-update-tax-rate'      => self::update_tax_rate_ability(),
			// Product shipping classes.
			'mpc-clearvibe-wp/for-woo-list-shipping-classes'  => self::list_shipping_classes_ability(),
			'mpc-clearvibe-wp/for-woo-create-shipping-class'  => self::create_shipping_class_ability(),
			'mpc-clearvibe-wp/for-woo-update-shipping-class'  => self::update_shipping_class_ability(),
			'mpc-clearvibe-wp/for-woo-delete-shipping-class'  => self::delete_shipping_class_ability(),
			'mpc-clearvibe-wp/for-woo-assign-shipping-class'  => self::assign_shipping_class_ability(),
			// Product tags CRUD.
			'mpc-clearvibe-wp/for-woo-create-product-tag' => self::create_product_tag_ability(),
			'mpc-clearvibe-wp/for-woo-update-product-tag' => self::update_product_tag_ability(),
			'mpc-clearvibe-wp/for-woo-delete-product-tag' => self::delete_product_tag_ability(),
			// Order actions.
			'mpc-clearvibe-wp/for-woo-trash-order'        => self::trash_order_ability(),
			'mpc-clearvibe-wp/for-woo-restore-order'      => self::restore_order_ability(),
			'mpc-clearvibe-wp/for-woo-delete-order'       => self::delete_order_ability(),
			// Order items.
			'mpc-clearvibe-wp/for-woo-list-order-items'   => self::list_order_items_ability(),
			'mpc-clearvibe-wp/for-woo-add-order-item'     => self::add_order_item_ability(),
			'mpc-clearvibe-wp/for-woo-remove-order-item'  => self::remove_order_item_ability(),
			// Product bulk actions.
			'mpc-clearvibe-wp/for-woo-bulk-update-price'  => self::bulk_update_price_ability(),
			'mpc-clearvibe-wp/for-woo-bulk-update-status' => self::bulk_update_status_ability(),
			'mpc-clearvibe-wp/for-woo-bulk-update-stock'  => self::bulk_update_stock_ability(),
			// Product attribute terms.
			'mpc-clearvibe-wp/for-woo-list-attribute-terms' => self::list_attribute_terms_ability(),
			'mpc-clearvibe-wp/for-woo-create-attribute-term' => self::create_attribute_term_ability(),
			'mpc-clearvibe-wp/for-woo-delete-attribute-term' => self::delete_attribute_term_ability(),
			// WC tools + system status.
			'mpc-clearvibe-wp/for-woo-clear-transients'   => self::clear_transients_ability(),
			'mpc-clearvibe-wp/for-woo-clear-sessions'     => self::clear_sessions_ability(),
			'mpc-clearvibe-wp/for-woo-system-status'      => self::system_status_ability(),
			'mpc-clearvibe-wp/for-woo-run-tool'           => self::run_tool_ability(),
			// Product gallery + cross-sells/up-sells.
			'mpc-clearvibe-wp/for-woo-set-gallery'        => self::set_gallery_ability(),
			'mpc-clearvibe-wp/for-woo-set-cross-sells'    => self::set_cross_sells_ability(),
			'mpc-clearvibe-wp/for-woo-set-up-sells'       => self::set_up_sells_ability(),
			'mpc-clearvibe-wp/for-woo-set-related'        => self::set_related_ability(),
			// Order meta.
			'mpc-clearvibe-wp/for-woo-get-order-meta'     => self::get_order_meta_ability(),
			'mpc-clearvibe-wp/for-woo-update-order-meta'  => self::update_order_meta_ability(),
			'mpc-clearvibe-wp/for-woo-delete-order-meta'  => self::delete_order_meta_ability(),
			// Product meta.
			'mpc-clearvibe-wp/for-woo-get-product-meta'   => self::get_product_meta_ability(),
			'mpc-clearvibe-wp/for-woo-update-product-meta' => self::update_product_meta_ability(),
			'mpc-clearvibe-wp/for-woo-delete-product-meta' => self::delete_product_meta_ability(),
			// Admin notes.
			'mpc-clearvibe-wp/for-woo-list-notes'         => self::list_notes_ability(),
			'mpc-clearvibe-wp/for-woo-create-note'        => self::create_note_ability(),
			'mpc-clearvibe-wp/for-woo-delete-note'        => self::delete_note_ability(),
			// Shipping zone locations.
			'mpc-clearvibe-wp/for-woo-add-zone-location'  => self::add_zone_location_ability(),
			'mpc-clearvibe-wp/for-woo-list-zone-locations' => self::list_zone_locations_ability(),
			// Customer downloads.
			'mpc-clearvibe-wp/for-woo-list-customer-downloads' => self::list_customer_downloads_ability(),
			// Emails.
			'mpc-clearvibe-wp/for-woo-list-emails'           => self::list_emails_ability(),
			'mpc-clearvibe-wp/for-woo-update-email-status'   => self::update_email_status_ability(),
			// Payment gateway settings.
			'mpc-clearvibe-wp/for-woo-get-gateway-settings'  => self::get_gateway_settings_ability(),
			'mpc-clearvibe-wp/for-woo-update-gateway-settings' => self::update_gateway_settings_ability(),
			// Order emails.
			'mpc-clearvibe-wp/for-woo-resend-order-email'    => self::resend_order_email_ability(),
			// Customer addresses.
			'mpc-clearvibe-wp/for-woo-update-billing-address'  => self::update_billing_address_ability(),
			'mpc-clearvibe-wp/for-woo-update-shipping-address' => self::update_shipping_address_ability(),
		);
	}

	/**
	 * Common meta.
	 *
	 * @param bool $readonly    Read-only flag.
	 * @param bool $destructive Destructive flag.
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
					'idempotent'  => $idempotent || $readonly,
				),
			),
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
	 * List orders.
	 *
	 * @return array
	 */
	private static function list_orders_ability(): array {
		return array(
			'label'               => __( 'List Orders', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists WooCommerce orders.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'per_page' => array(
						'type'        => 'integer',
						'description' => __( 'Orders per page.', 'mpc-clearvibe-wp-for-woo' ),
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
						'description' => __( 'Order status, without the wc- prefix.', 'mpc-clearvibe-wp-for-woo' ),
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
			'execute_callback'    => array( __CLASS__, 'list_orders' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_shop_orders' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get order.
	 *
	 * @return array
	 */
	private static function get_order_ability(): array {
		return array(
			'label'               => __( 'Get Order', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Gets a WooCommerce order by ID.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => __( 'Order ID.', 'mpc-clearvibe-wp-for-woo' ),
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
			'execute_callback'    => array( __CLASS__, 'get_order' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update order status.
	 *
	 * @return array
	 */
	private static function update_order_status_ability(): array {
		return array(
			'label'               => __( 'Update Order Status', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates the status of a WooCommerce order.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'     => array(
						'type'        => 'integer',
						'description' => __( 'Order ID.', 'mpc-clearvibe-wp-for-woo' ),
						'minimum'     => 1,
					),
					'status' => array(
						'type'        => 'string',
						'description' => __( 'New status, without the wc- prefix (processing, completed, cancelled).', 'mpc-clearvibe-wp-for-woo' ),
						'minLength'   => 1,
					),
				),
				'required'             => array( 'id', 'status' ),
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
			'execute_callback'    => array( __CLASS__, 'update_order_status' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'id' ),
			'meta'                => self::meta( false, true ),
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

	/**
	 * Execute list orders.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function list_orders( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 20;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;
		$status   = isset( $input['status'] ) ? sanitize_key( (string) $input['status'] ) : '';

		$args = array(
			'limit'   => $per_page,
			'page'    => $page,
			'paginate' => true,
			'return'  => 'objects',
		);
		if ( '' !== $status ) {
			$args['status'] = $status;
		}

		$result = wc_get_orders( $args );
		$orders = is_object( $result ) && isset( $result->orders ) ? $result->orders : (array) $result;
		$total  = is_object( $result ) && isset( $result->total ) ? (int) $result->total : count( $orders );

		$items = array();
		foreach ( $orders as $order ) {
			if ( $order instanceof WC_Order ) {
				$items[] = self::format_order( $order, false );
			}
		}

		return array(
			'success' => true,
			'total'   => $total,
			'items'   => $items,
		);
	}

	/**
	 * Execute get order.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function get_order( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$order = wc_get_order( isset( $input['id'] ) ? (int) $input['id'] : 0 );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}

		return array_merge(
			array( 'success' => true ),
			self::format_order( $order, true )
		);
	}

	/**
	 * Execute update order status.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function update_order_status( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$order  = wc_get_order( isset( $input['id'] ) ? (int) $input['id'] : 0 );
		$status = isset( $input['status'] ) ? sanitize_key( (string) $input['status'] ) : '';
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		if ( '' === $status ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_status', __( 'Order status is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}

		$order->update_status( $status );

		return array(
			'success' => true,
			'id'      => (int) $order->get_id(),
			'status'  => $order->get_status(),
			'message' => __( 'Order status updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Apply create/update fields on a product.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $input   Input data.
	 * @return void
	 */
	private static function apply_product_fields( WC_Product $product, array $input ): void {
		if ( isset( $input['name'] ) ) {
			$product->set_name( sanitize_text_field( (string) $input['name'] ) );
		}
		if ( isset( $input['regular_price'] ) ) {
			$product->set_regular_price( wc_clean( (string) $input['regular_price'] ) );
		}
		if ( isset( $input['sku'] ) ) {
			$product->set_sku( wc_clean( (string) $input['sku'] ) );
		}
		if ( isset( $input['status'] ) ) {
			$product->set_status( sanitize_key( (string) $input['status'] ) );
		}
		if ( isset( $input['description'] ) ) {
			$product->set_description( wp_kses_post( (string) $input['description'] ) );
		}
	}

	/**
	 * Format a product for MCP output.
	 *
	 * @param WC_Product $product Product.
	 * @param bool       $full    Include description.
	 * @return array<string, mixed>
	 */
	private static function format_product( WC_Product $product, bool $full = false ): array {
		$data = array(
			'id'            => (int) $product->get_id(),
			'name'          => $product->get_name(),
			'sku'           => $product->get_sku(),
			'type'          => $product->get_type(),
			'status'        => $product->get_status(),
			'regular_price' => $product->get_regular_price(),
			'price'         => $product->get_price(),
			'stock_status'  => $product->get_stock_status(),
			'stock_quantity' => $product->get_stock_quantity(),
		);
		if ( $full ) {
			$data['description'] = $product->get_description();
			$data['permalink']   = $product->get_permalink();
		}
		return $data;
	}

	/**
	 * Format an order for MCP output. Omits payment tokens and raw meta.
	 *
	 * @param WC_Order $order Order.
	 * @param bool     $full  Include line items.
	 * @return array<string, mixed>
	 */
	private static function format_order( WC_Order $order, bool $full = false ): array {
		$data = array(
			'id'           => (int) $order->get_id(),
			'number'       => $order->get_order_number(),
			'status'       => $order->get_status(),
			'currency'     => $order->get_currency(),
			'total'        => $order->get_total(),
			'customer_id'  => (int) $order->get_customer_id(),
			'date_created' => $order->get_date_created() ? $order->get_date_created()->date( 'c' ) : '',
		);
		if ( $full ) {
			$items = array();
			foreach ( $order->get_items() as $item ) {
				$items[] = array(
					'name'     => $item->get_name(),
					'quantity' => (int) $item->get_quantity(),
					'total'    => $item->get_total(),
				);
			}
			$data['items'] = $items;
		}
		return $data;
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
	 * List refunds ability.
	 */
	private static function list_refunds_ability(): array {
		return array(
			'label'               => __( 'List Refunds', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists refunds for an order.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'order_id' => array( 'type' => 'integer', 'minimum' => 1, 'description' => __( 'Order ID.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'order_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_refunds' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'order_id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create refund ability.
	 */
	private static function create_refund_ability(): array {
		return array(
			'label'               => __( 'Create Refund', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a refund for an order.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'order_id' => array( 'type' => 'integer', 'minimum' => 1, 'description' => __( 'Order ID.', 'mpc-clearvibe-wp-for-woo' ) ),
					'amount'   => array( 'type' => 'string', 'description' => __( 'Refund amount.', 'mpc-clearvibe-wp-for-woo' ) ),
					'reason'   => array( 'type' => 'string', 'description' => __( 'Refund reason.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'order_id', 'amount' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_refund' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'order_id' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List customers ability.
	 */
	private static function list_customers_ability(): array {
		return array(
			'label'               => __( 'List Customers', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists WooCommerce customers.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY_CUSTOMERS,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'per_page' => array( 'type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100 ),
					'page'     => array( 'type' => 'integer', 'default' => 1, 'minimum' => 1 ),
					'search'   => array( 'type' => 'string', 'description' => __( 'Search by name or email.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'total' => array( 'type' => 'integer' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_customers' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'list_users' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get customer ability.
	 */
	private static function get_customer_ability(): array {
		return array(
			'label'               => __( 'Get Customer', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Gets a WooCommerce customer by ID.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY_CUSTOMERS,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ) ) ),
			'execute_callback'    => array( __CLASS__, 'get_customer' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_user', 'id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create customer ability.
	 */
	private static function create_customer_ability(): array {
		return array(
			'label'               => __( 'Create Customer', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a new WooCommerce customer.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY_CUSTOMERS,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'email'      => array( 'type' => 'string', 'format' => 'email', 'description' => __( 'Customer email.', 'mpc-clearvibe-wp-for-woo' ) ),
					'first_name' => array( 'type' => 'string' ),
					'last_name'  => array( 'type' => 'string' ),
					'username'   => array( 'type' => 'string', 'description' => __( 'Username (auto-generated if omitted).', 'mpc-clearvibe-wp-for-woo' ) ),
					'password'   => array( 'type' => 'string', 'description' => __( 'Password (auto-generated if omitted).', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'email' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_customer' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'create_users' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update customer ability.
	 */
	private static function update_customer_ability(): array {
		return array(
			'label'               => __( 'Update Customer', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates a WooCommerce customer.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY_CUSTOMERS,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'         => array( 'type' => 'integer', 'minimum' => 1 ),
					'email'      => array( 'type' => 'string', 'format' => 'email' ),
					'first_name' => array( 'type' => 'string' ),
					'last_name'  => array( 'type' => 'string' ),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_customer' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_user', 'id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete customer ability.
	 */
	private static function delete_customer_ability(): array {
		return array(
			'label'               => __( 'Delete Customer', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a WooCommerce customer.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY_CUSTOMERS,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'         => array( 'type' => 'integer', 'minimum' => 1 ),
					'reassign'   => array( 'type' => 'integer', 'description' => __( 'Reassign orders to this user ID.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_customer' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'delete_user', 'id' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List coupons ability.
	 */
	private static function list_coupons_ability(): array {
		return array(
			'label'               => __( 'List Coupons', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists WooCommerce coupons.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'per_page' => array( 'type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100 ),
					'page'     => array( 'type' => 'integer', 'default' => 1, 'minimum' => 1 ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'total' => array( 'type' => 'integer' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_coupons' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_shop_coupons' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Get coupon ability.
	 */
	private static function get_coupon_ability(): array {
		return array(
			'label'               => __( 'Get Coupon', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Gets a coupon by ID.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ) ) ),
			'execute_callback'    => array( __CLASS__, 'get_coupon' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_coupon', 'id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create coupon ability.
	 */
	private static function create_coupon_ability(): array {
		return array(
			'label'               => __( 'Create Coupon', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a WooCommerce coupon.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'code'          => array( 'type' => 'string', 'description' => __( 'Coupon code.', 'mpc-clearvibe-wp-for-woo' ) ),
					'type'          => array( 'type' => 'string', 'enum' => array( 'percent', 'fixed_cart', 'fixed_product' ), 'default' => 'percent' ),
					'amount'        => array( 'type' => 'string', 'description' => __( 'Discount amount.', 'mpc-clearvibe-wp-for-woo' ) ),
					'description'   => array( 'type' => 'string' ),
					'usage_limit'   => array( 'type' => 'integer', 'description' => __( 'Usage limit per coupon.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'code', 'amount' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_coupon' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_shop_coupons' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete coupon ability.
	 */
	private static function delete_coupon_ability(): array {
		return array(
			'label'               => __( 'Delete Coupon', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a coupon.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_coupon' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'delete_shop_coupon', 'id' ),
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

	/**
	 * Sales report ability.
	 */
	private static function sales_report_ability(): array {
		return array(
			'label'               => __( 'Sales Report', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Returns sales report for a date range.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'start_date' => array( 'type' => 'string', 'description' => __( 'YYYY-MM-DD.', 'mpc-clearvibe-wp-for-woo' ) ),
					'end_date'   => array( 'type' => 'string', 'description' => __( 'YYYY-MM-DD.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ) ) ),
			'execute_callback'    => array( __CLASS__, 'sales_report' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'view_woocommerce_reports' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Orders report ability.
	 */
	private static function orders_report_ability(): array {
		return array(
			'label'               => __( 'Orders Report', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Returns orders report for a date range.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'start_date' => array( 'type' => 'string' ),
					'end_date'   => array( 'type' => 'string' ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ) ) ),
			'execute_callback'    => array( __CLASS__, 'orders_report' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'view_woocommerce_reports' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Products report ability.
	 */
	private static function products_report_ability(): array {
		return array(
			'label'               => __( 'Products Report', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Returns top-selling products report.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'per_page' => array( 'type' => 'integer', 'default' => 10, 'minimum' => 1, 'maximum' => 50 ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'products_report' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'view_woocommerce_reports' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Customers report ability.
	 */
	private static function customers_report_ability(): array {
		return array(
			'label'               => __( 'Customers Report', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Returns customer report (new vs returning).', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY_CUSTOMERS,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ) ) ),
			'execute_callback'    => array( __CLASS__, 'customers_report' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'view_woocommerce_reports' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * List shipping methods ability.
	 */
	private static function list_shipping_methods_ability(): array {
		return array(
			'label'               => __( 'List Shipping Methods', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists available shipping methods.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_shipping_methods' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * List payment gateways ability.
	 */
	private static function list_payment_gateways_ability(): array {
		return array(
			'label'               => __( 'List Payment Gateways', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists available payment gateways.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_payment_gateways' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update payment gateway ability.
	 */
	private static function update_payment_gateway_ability(): array {
		return array(
			'label'               => __( 'Update Payment Gateway', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Enables or disables a payment gateway.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'      => array( 'type' => 'string', 'description' => __( 'Gateway ID (e.g. bacs, cheques, paypal).', 'mpc-clearvibe-wp-for-woo' ) ),
					'enabled' => array( 'type' => 'boolean', 'description' => __( 'Enable or disable.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'id', 'enabled' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_payment_gateway' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * List tax rates ability.
	 */
	private static function list_tax_rates_ability(): array {
		return array(
			'label'               => __( 'List Tax Rates', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists WooCommerce tax rates.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_tax_rates' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create tax rate ability.
	 */
	private static function create_tax_rate_ability(): array {
		return array(
			'label'               => __( 'Create Tax Rate', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a WooCommerce tax rate.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'country'  => array( 'type' => 'string', 'description' => __( 'Country code (e.g. US, PL).', 'mpc-clearvibe-wp-for-woo' ) ),
					'rate'     => array( 'type' => 'string', 'description' => __( 'Tax rate percentage.', 'mpc-clearvibe-wp-for-woo' ) ),
					'name'     => array( 'type' => 'string', 'description' => __( 'Tax rate name.', 'mpc-clearvibe-wp-for-woo' ) ),
					'priority' => array( 'type' => 'integer', 'default' => 1 ),
					'compound' => array( 'type' => 'boolean', 'default' => false ),
					'shipping' => array( 'type' => 'boolean', 'default' => true ),
				),
				'required'             => array( 'country', 'rate' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_tax_rate' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete tax rate ability.
	 */
	private static function delete_tax_rate_ability(): array {
		return array(
			'label'               => __( 'Delete Tax Rate', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a WooCommerce tax rate.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_tax_rate' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Get settings ability.
	 */
	private static function get_settings_ability(): array {
		return array(
			'label'               => __( 'Get WooCommerce Settings', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Returns WooCommerce settings for a group.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'group' => array( 'type' => 'string', 'description' => __( 'Settings group (general, products, tax, shipping).', 'mpc-clearvibe-wp-for-woo' ), 'default' => 'general' ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'get_settings' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update settings ability.
	 */
	private static function update_settings_ability(): array {
		return array(
			'label'               => __( 'Update WooCommerce Settings', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates WooCommerce settings for a group.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'group'   => array( 'type' => 'string', 'default' => 'general' ),
					'settings' => array( 'type' => 'object', 'description' => __( 'Settings key-value pairs.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'settings' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_settings' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( false, false, true ),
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
	 * Execute list refunds.
	 */
	public static function list_refunds( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$order = wc_get_order( isset( $input['order_id'] ) ? (int) $input['order_id'] : 0 );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$refunds = $order->get_refunds();
		$items   = array();
		foreach ( $refunds as $refund ) {
			$items[] = array(
				'id'     => (int) $refund->get_id(),
				'amount' => $refund->get_amount(),
				'reason' => $refund->get_reason(),
				'date'   => $refund->get_date_created() ? $refund->get_date_created()->date( 'c' ) : '',
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute create refund.
	 */
	public static function create_refund( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$order_id = isset( $input['order_id'] ) ? (int) $input['order_id'] : 0;
		$amount   = isset( $input['amount'] ) ? wc_clean( (string) $input['amount'] ) : '';
		$reason   = isset( $input['reason'] ) ? sanitize_text_field( (string) $input['reason'] ) : '';
		$order    = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		if ( '' === $amount ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_amount', __( 'Refund amount is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$refund = wc_create_refund(
			array(
				'order_id' => $order_id,
				'amount'   => $amount,
				'reason'   => $reason,
			)
		);
		if ( is_wp_error( $refund ) ) {
			return $refund;
		}
		return array(
			'success' => true,
			'id'      => (int) $refund->get_id(),
			'message' => __( 'Refund created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute list customers.
	 */
	public static function list_customers( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 20;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;
		$search   = isset( $input['search'] ) ? sanitize_text_field( (string) $input['search'] ) : '';
		$args     = array(
			'number'  => $per_page,
			'offset'  => ( $page - 1 ) * $per_page,
		);
		if ( '' !== $search ) {
			$args['search'] = $search;
		}
		$customers = wc_get_orders( array_merge( $args, array( 'type' => 'shop_order' ) ) );
		// Use WC_Customer_Query for customer listing.
		$query = new \WC_Customer_Query( $args );
		$raw   = $query->get_customers();
		$items = array();
		foreach ( $raw as $customer ) {
			if ( $customer instanceof WC_Customer ) {
				$items[] = self::format_customer( $customer );
			}
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute get customer.
	 */
	public static function get_customer( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$customer = new WC_Customer( isset( $input['id'] ) ? (int) $input['id'] : 0 );
		if ( ! $customer->get_id() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Customer not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array_merge( array( 'success' => true ), self::format_customer( $customer, true ) );
	}

	/**
	 * Execute create customer.
	 */
	public static function create_customer( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$email = isset( $input['email'] ) ? sanitize_email( (string) $input['email'] ) : '';
		if ( ! $email ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_email', __( 'Customer email is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$username = isset( $input['username'] ) ? sanitize_text_field( (string) $input['username'] ) : '';
		$password = isset( $input['password'] ) ? (string) $input['password'] : '';
		$customer = wc_create_new_customer( $email, $username, $password );
		if ( is_wp_error( $customer ) ) {
			return $customer;
		}
		$wc_customer = new WC_Customer( $customer );
		if ( isset( $input['first_name'] ) ) {
			$wc_customer->set_first_name( sanitize_text_field( (string) $input['first_name'] ) );
		}
		if ( isset( $input['last_name'] ) ) {
			$wc_customer->set_last_name( sanitize_text_field( (string) $input['last_name'] ) );
		}
		$wc_customer->save();
		return array(
			'success' => true,
			'id'      => (int) $customer,
			'message' => __( 'Customer created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute update customer.
	 */
	public static function update_customer( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$customer = new WC_Customer( isset( $input['id'] ) ? (int) $input['id'] : 0 );
		if ( ! $customer->get_id() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Customer not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		if ( isset( $input['email'] ) ) {
			$customer->set_email( sanitize_email( (string) $input['email'] ) );
		}
		if ( isset( $input['first_name'] ) ) {
			$customer->set_first_name( sanitize_text_field( (string) $input['first_name'] ) );
		}
		if ( isset( $input['last_name'] ) ) {
			$customer->set_last_name( sanitize_text_field( (string) $input['last_name'] ) );
		}
		$customer->save();
		return array(
			'success' => true,
			'id'      => (int) $customer->get_id(),
			'message' => __( 'Customer updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete customer.
	 */
	public static function delete_customer( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$id       = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$reassign = isset( $input['reassign'] ) ? (int) $input['reassign'] : null;
		$customer = new WC_Customer( $id );
		if ( ! $customer->get_id() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Customer not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		if ( (int) get_current_user_id() === $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_cannot_delete_self', __( 'You cannot delete your own account.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$user = get_userdata( $id );
		if ( $user && user_can( $user, 'manage_options' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_protected_user', __( 'This user cannot be deleted through WooCommerce customer tools.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $id, $reassign );
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Customer deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute list coupons.
	 */
	public static function list_coupons( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 20;
		$page     = isset( $input['page'] ) ? (int) $input['page'] : 1;
		$args     = array(
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'post_type'      => 'shop_coupon',
			'post_status'    => 'publish',
		);
		$posts = get_posts( $args );
		$items = array();
		foreach ( $posts as $post ) {
			$coupon = new WC_Coupon( $post->ID );
			$items[] = array(
				'id'     => (int) $coupon->get_id(),
				'code'   => $coupon->get_code(),
				'type'   => $coupon->get_discount_type(),
				'amount' => $coupon->get_amount(),
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute get coupon.
	 */
	public static function get_coupon( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$coupon = new WC_Coupon( isset( $input['id'] ) ? (int) $input['id'] : 0 );
		if ( ! $coupon->get_id() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Coupon not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success'      => true,
			'id'           => (int) $coupon->get_id(),
			'code'         => $coupon->get_code(),
			'type'         => $coupon->get_discount_type(),
			'amount'       => $coupon->get_amount(),
			'description'  => $coupon->get_description(),
			'usage_limit'  => $coupon->get_usage_limit(),
			'usage_count'  => $coupon->get_usage_count(),
			'date_expires' => $coupon->get_date_expires() ? $coupon->get_date_expires()->date( 'c' ) : '',
		);
	}

	/**
	 * Execute create coupon.
	 */
	public static function create_coupon( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$code  = isset( $input['code'] ) ? wc_clean( (string) $input['code'] ) : '';
		if ( '' === $code ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_code', __( 'Coupon code is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$coupon = new WC_Coupon();
		$coupon->set_code( $code );
		if ( isset( $input['type'] ) ) {
			$coupon->set_discount_type( sanitize_key( (string) $input['type'] ) );
		}
		if ( isset( $input['amount'] ) ) {
			$coupon->set_amount( wc_clean( (string) $input['amount'] ) );
		}
		if ( isset( $input['description'] ) ) {
			$coupon->set_description( sanitize_text_field( (string) $input['description'] ) );
		}
		if ( isset( $input['usage_limit'] ) ) {
			$coupon->set_usage_limit( (int) $input['usage_limit'] );
		}
		$id = $coupon->save();
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_create_failed', __( 'Failed to create coupon.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success' => true,
			'id'      => (int) $id,
			'message' => __( 'Coupon created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete coupon.
	 */
	public static function delete_coupon( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$coupon = new WC_Coupon( $id );
		if ( ! $coupon->get_id() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Coupon not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$coupon->delete( true );
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Coupon deleted.', 'mpc-clearvibe-wp-for-woo' ),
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

	/**
	 * Execute sales report.
	 */
	public static function sales_report( $input = null ): array {
		$input      = is_array( $input ) ? $input : array();
		$start_date = isset( $input['start_date'] ) ? sanitize_text_field( (string) $input['start_date'] ) : gmdate( 'Y-m-01' );
		$end_date   = isset( $input['end_date'] ) ? sanitize_text_field( (string) $input['end_date'] ) : gmdate( 'Y-m-d' );
		$orders     = wc_get_orders(
			array(
				'date_created' => $start_date . '...' . $end_date,
				'status'       => array( 'completed', 'processing' ),
				'limit'        => -1,
			)
		);
		$total_sales    = 0;
		$total_orders   = 0;
		$total_products  = 0;
		foreach ( $orders as $order ) {
			$total_sales  += (float) $order->get_total();
			++$total_orders;
			$total_products += $order->get_item_count();
		}
		return array(
			'success'       => true,
			'start_date'    => $start_date,
			'end_date'      => $end_date,
			'total_sales'   => wc_format_decimal( $total_sales ),
			'total_orders'  => $total_orders,
			'total_products' => $total_products,
			'avg_order'     => $total_orders > 0 ? wc_format_decimal( $total_sales / $total_orders ) : '0',
		);
	}

	/**
	 * Execute orders report.
	 */
	public static function orders_report( $input = null ): array {
		$input      = is_array( $input ) ? $input : array();
		$start_date = isset( $input['start_date'] ) ? sanitize_text_field( (string) $input['start_date'] ) : gmdate( 'Y-m-01' );
		$end_date   = isset( $input['end_date'] ) ? sanitize_text_field( (string) $input['end_date'] ) : gmdate( 'Y-m-d' );
		$orders     = wc_get_orders(
			array(
				'date_created' => $start_date . '...' . $end_date,
				'limit'        => -1,
			)
		);
		$by_status = array();
		foreach ( $orders as $order ) {
			$status = $order->get_status();
			if ( ! isset( $by_status[ $status ] ) ) {
				$by_status[ $status ] = 0;
			}
			++$by_status[ $status ];
		}
		return array(
			'success'    => true,
			'start_date' => $start_date,
			'end_date'   => $end_date,
			'total'      => count( $orders ),
			'by_status'  => $by_status,
		);
	}

	/**
	 * Execute products report.
	 */
	public static function products_report( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 10;
		$orders   = wc_get_orders(
			array(
				'status' => array( 'completed', 'processing' ),
				'limit'  => -1,
			)
		);
		$product_sales = array();
		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				$product_id = $item->get_product_id();
				if ( ! isset( $product_sales[ $product_id ] ) ) {
					$product_sales[ $product_id ] = array(
						'product_id' => $product_id,
						'name'       => $item->get_name(),
						'quantity'   => 0,
						'revenue'    => 0.0,
					);
				}
				$product_sales[ $product_id ]['quantity'] += (int) $item->get_quantity();
				$product_sales[ $product_id ]['revenue']  += (float) $item->get_total();
			}
		}
		usort( $product_sales, static function ( $a, $b ) {
			return $b['revenue'] <=> $a['revenue'];
		} );
		$items = array_slice( $product_sales, 0, $per_page );
		return array(
			'success' => true,
			'total'   => count( $product_sales ),
			'items'   => $items,
		);
	}

	/**
	 * Execute customers report.
	 */
	public static function customers_report( $input = null ): array {
		$orders = wc_get_orders(
			array(
				'status' => array( 'completed', 'processing' ),
				'limit'  => -1,
			)
		);
		$customers     = array();
		$returning     = 0;
		$new_customers = 0;
		foreach ( $orders as $order ) {
			$customer_id = (int) $order->get_customer_id();
			if ( ! $customer_id ) {
				continue;
			}
			if ( ! isset( $customers[ $customer_id ] ) ) {
				$customers[ $customer_id ] = 0;
			}
			++$customers[ $customer_id ];
		}
		foreach ( $customers as $count ) {
			if ( $count > 1 ) {
				++$returning;
			} else {
				++$new_customers;
			}
		}
		return array(
			'success'       => true,
			'total_customers' => count( $customers ),
			'new_customers'   => $new_customers,
			'returning'       => $returning,
		);
	}

	/**
	 * Execute list shipping methods.
	 */
	public static function list_shipping_methods(): array {
		$methods = WC()->shipping()->get_shipping_methods();
		$items   = array();
		foreach ( $methods as $id => $method ) {
			$items[] = array(
				'id'          => $id,
				'title'       => $method->get_method_title(),
				'description' => $method->get_method_description(),
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute list payment gateways.
	 */
	public static function list_payment_gateways(): array {
		$gateways = WC()->payment_gateways()->payment_gateways;
		$items    = array();
		foreach ( $gateways as $gateway ) {
			$items[] = array(
				'id'      => $gateway->id,
				'title'   => $gateway->get_title(),
				'enabled' => 'yes' === $gateway->enabled,
				'method'  => $gateway->get_method_title(),
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute update payment gateway.
	 */
	public static function update_payment_gateway( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$id      = isset( $input['id'] ) ? sanitize_key( (string) $input['id'] ) : '';
		$enabled = ! empty( $input['enabled'] );
		if ( '' === $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_id', __( 'Gateway ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$gateways = WC()->payment_gateways()->payment_gateways;
		if ( ! isset( $gateways[ $id ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Payment gateway not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$gateways[ $id ]->enabled = $enabled ? 'yes' : 'no';
		$gateways[ $id ]->update_option( 'enabled', $enabled ? 'yes' : 'no' );
		return array(
			'success' => true,
			'id'      => $id,
			'enabled' => $enabled,
			'message' => __( 'Payment gateway updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute list tax rates.
	 */
	public static function list_tax_rates(): array {
		global $wpdb;
		$rates = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}woocommerce_tax_rates ORDER BY tax_rate_id ASC LIMIT 100" );
		$items = array();
		foreach ( $rates as $rate ) {
			$items[] = array(
				'id'       => (int) $rate->tax_rate_id,
				'country'  => $rate->tax_rate_country,
				'rate'     => $rate->tax_rate,
				'name'     => $rate->tax_rate_name,
				'priority' => (int) $rate->tax_rate_priority,
				'compound' => '1' === $rate->tax_rate_compound,
				'shipping' => '1' === $rate->tax_rate_shipping,
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute create tax rate.
	 */
	public static function create_tax_rate( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$country = isset( $input['country'] ) ? sanitize_text_field( (string) $input['country'] ) : '';
		$rate    = isset( $input['rate'] ) ? wc_clean( (string) $input['rate'] ) : '';
		$name    = isset( $input['name'] ) ? sanitize_text_field( (string) $input['name'] ) : '';
		if ( '' === $country || '' === $rate ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Country and rate are required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$tax_rate = array(
			'tax_rate_country'  => $country,
			'tax_rate'          => $rate,
			'tax_rate_name'     => $name,
			'tax_rate_priority' => isset( $input['priority'] ) ? (int) $input['priority'] : 1,
			'tax_rate_compound' => ! empty( $input['compound'] ) ? 1 : 0,
			'tax_rate_shipping' => isset( $input['shipping'] ) ? ( empty( $input['shipping'] ) ? 0 : 1 ) : 1,
		);
		$id = WC_Tax::_insert_tax_rate( $tax_rate );
		return array(
			'success' => true,
			'id'      => (int) $id,
			'message' => __( 'Tax rate created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete tax rate.
	 */
	public static function delete_tax_rate( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Tax rate ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		WC_Tax::_delete_tax_rate( $id );
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Tax rate deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute get settings.
	 */
	public static function get_settings( $input = null ): array {
		$input = is_array( $input ) ? $input : array();
		$group = isset( $input['group'] ) ? sanitize_key( (string) $input['group'] ) : 'general';
		$settings = get_option( 'woocommerce_' . $group . '_settings', array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		// Redact potentially sensitive keys.
		foreach ( $settings as $key => $value ) {
			if ( false !== stripos( $key, 'key' ) || false !== stripos( $key, 'secret' ) || false !== stripos( $key, 'token' ) || false !== stripos( $key, 'password' ) ) {
				$settings[ $key ] = '';
			}
		}
		return array(
			'success' => true,
			'group'   => $group,
			'items'   => $settings,
		);
	}

	/**
	 * Execute update settings.
	 */
	public static function update_settings( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$group    = isset( $input['group'] ) ? sanitize_key( (string) $input['group'] ) : 'general';
		$settings = isset( $input['settings'] ) && is_array( $input['settings'] ) ? $input['settings'] : array();
		if ( empty( $settings ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Settings object is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$option_key = 'woocommerce_' . $group . '_settings';
		$current   = get_option( $option_key, array() );
		if ( ! is_array( $current ) ) {
			$current = array();
		}
		// Block sensitive keys from being overwritten via MCP.
		$blocked_keys = array( 'api_key', 'secret_key', 'client_secret', 'access_token' );
		foreach ( $settings as $key => $value ) {
			if ( in_array( $key, $blocked_keys, true ) ) {
				continue;
			}
			$current[ $key ] = $value;
		}
		update_option( $option_key, $current );
		return array(
			'success' => true,
			'group'   => $group,
			'message' => __( 'Settings updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Format a customer for MCP output.
	 *
	 * @param WC_Customer $customer Customer.
	 * @param bool        $full     Include billing details.
	 * @return array<string, mixed>
	 */
	private static function format_customer( WC_Customer $customer, bool $full = false ): array {
		$data = array(
			'id'         => (int) $customer->get_id(),
			'email'      => $customer->get_email(),
			'first_name' => $customer->get_first_name(),
			'last_name'  => $customer->get_last_name(),
			'username'   => $customer->get_username(),
			'orders'     => (int) $customer->get_order_count(),
			'spent'      => $customer->get_total_spent(),
		);
		if ( $full ) {
			$data['billing_address']  = $customer->get_billing_address_1();
			$data['billing_city']     = $customer->get_billing_city();
			$data['billing_country']  = $customer->get_billing_country();
			$data['billing_phone']    = $customer->get_billing_phone();
			$data['shipping_address'] = $customer->get_shipping_address_1();
			$data['shipping_city']    = $customer->get_shipping_city();
		}
		return $data;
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
	 * List order notes ability.
	 */
	private static function list_order_notes_ability(): array {
		return array(
			'label'               => __( 'List Order Notes', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists notes for an order.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'order_id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'order_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_order_notes' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'order_id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create order note ability.
	 */
	private static function create_order_note_ability(): array {
		return array(
			'label'               => __( 'Create Order Note', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Adds a note to an order.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'order_id'  => array( 'type' => 'integer', 'minimum' => 1 ),
					'note'      => array( 'type' => 'string', 'format' => 'html', 'description' => __( 'Note content.', 'mpc-clearvibe-wp-for-woo' ) ),
					'is_customer_note' => array( 'type' => 'boolean', 'default' => false, 'description' => __( 'Visible to customer.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'order_id', 'note' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_order_note' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'order_id' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete order note ability.
	 */
	private static function delete_order_note_ability(): array {
		return array(
			'label'               => __( 'Delete Order Note', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes an order note.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'order_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'note_id'  => array( 'type' => 'integer', 'minimum' => 1 ),
				),
				'required'             => array( 'order_id', 'note_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_order_note' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'order_id' ),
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
	 * List shipping zones ability.
	 */
	private static function list_shipping_zones_ability(): array {
		return array(
			'label'               => __( 'List Shipping Zones', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists shipping zones.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_shipping_zones' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create shipping zone ability.
	 */
	private static function create_shipping_zone_ability(): array {
		return array(
			'label'               => __( 'Create Shipping Zone', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a shipping zone.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'zone_name'  => array( 'type' => 'string', 'description' => __( 'Zone name.', 'mpc-clearvibe-wp-for-woo' ) ),
					'zone_order' => array( 'type' => 'integer', 'default' => 0 ),
				),
				'required'             => array( 'zone_name' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_shipping_zone' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update shipping zone ability.
	 */
	private static function update_shipping_zone_ability(): array {
		return array(
			'label'               => __( 'Update Shipping Zone', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates a shipping zone.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'         => array( 'type' => 'integer', 'minimum' => 1 ),
					'zone_name'  => array( 'type' => 'string' ),
					'zone_order' => array( 'type' => 'integer' ),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_shipping_zone' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete shipping zone ability.
	 */
	private static function delete_shipping_zone_ability(): array {
		return array(
			'label'               => __( 'Delete Shipping Zone', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a shipping zone.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_shipping_zone' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Add shipping zone method ability.
	 */
	private static function add_shipping_zone_method_ability(): array {
		return array(
			'label'               => __( 'Add Shipping Zone Method', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Adds a shipping method to a zone.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'zone_id'     => array( 'type' => 'integer', 'minimum' => 1 ),
					'method_id'   => array( 'type' => 'string', 'description' => __( 'Method ID (flat_rate, free_shipping, local_pickup).', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'zone_id', 'method_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'instance_id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'add_shipping_zone_method' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update coupon ability.
	 */
	private static function update_coupon_ability(): array {
		return array(
			'label'               => __( 'Update Coupon', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates a coupon.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'          => array( 'type' => 'integer', 'minimum' => 1 ),
					'code'        => array( 'type' => 'string' ),
					'type'        => array( 'type' => 'string', 'enum' => array( 'percent', 'fixed_cart', 'fixed_product' ) ),
					'amount'      => array( 'type' => 'string' ),
					'description' => array( 'type' => 'string', 'format' => 'html' ),
					'usage_limit' => array( 'type' => 'integer' ),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_coupon' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_coupon', 'id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Customer orders ability.
	 */
	private static function customer_orders_ability(): array {
		return array(
			'label'               => __( 'Customer Orders', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists orders for a customer.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY_CUSTOMERS,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'customer_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'per_page'    => array( 'type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100 ),
				),
				'required'             => array( 'customer_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'total' => array( 'type' => 'integer' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'customer_orders' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_user', 'customer_id' ),
			'meta'                => self::meta( true ),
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

	/**
	 * List tax classes ability.
	 */
	private static function list_tax_classes_ability(): array {
		return array(
			'label'               => __( 'List Tax Classes', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists WooCommerce tax classes.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_tax_classes' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create tax class ability.
	 */
	private static function create_tax_class_ability(): array {
		return array(
			'label'               => __( 'Create Tax Class', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a WooCommerce tax class.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name'  => array( 'type' => 'string', 'description' => __( 'Tax class name.', 'mpc-clearvibe-wp-for-woo' ) ),
					'slug'  => array( 'type' => 'string', 'description' => __( 'Tax class slug (auto-generated if omitted).', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'name' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'slug' => array( 'type' => 'string' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_tax_class' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete tax class ability.
	 */
	private static function delete_tax_class_ability(): array {
		return array(
			'label'               => __( 'Delete Tax Class', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a WooCommerce tax class.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'slug' => array( 'type' => 'string', 'description' => __( 'Tax class slug.', 'mpc-clearvibe-wp-for-woo' ) ) ),
				'required'             => array( 'slug' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_tax_class' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( false, true ),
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
	 * Execute list order notes.
	 */
	public static function list_order_notes( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$order = wc_get_order( isset( $input['order_id'] ) ? (int) $input['order_id'] : 0 );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$notes = wc_get_order_notes( array( 'order_id' => $order->get_id() ) );
		$items = array();
		foreach ( $notes as $note ) {
			$items[] = array(
				'id'               => (int) $note->id,
				'content'          => $note->content,
				'is_customer_note' => (bool) $note->customer_note,
				'date'             => $note->date_created ?? $note->date_added ?? '',
				'added_by'         => $note->added_by,
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute create order note.
	 */
	public static function create_order_note( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$order = wc_get_order( isset( $input['order_id'] ) ? (int) $input['order_id'] : 0 );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$note = isset( $input['note'] ) ? sanitize_textarea_field( (string) $input['note'] ) : '';
		if ( '' === $note ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Note content is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$is_customer = ! empty( $input['is_customer_note'] );
		$note_id     = $order->add_order_note( $note, $is_customer );
		if ( ! $note_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_create_failed', __( 'Failed to create order note.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success' => true,
			'id'      => (int) $note_id,
			'message' => __( 'Order note created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete order note.
	 */
	public static function delete_order_note( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$order   = wc_get_order( isset( $input['order_id'] ) ? (int) $input['order_id'] : 0 );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$note_id = isset( $input['note_id'] ) ? (int) $input['note_id'] : 0;
		if ( ! $note_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Note ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		wc_delete_order_note( $note_id );
		return array(
			'success' => true,
			'id'      => $note_id,
			'message' => __( 'Order note deleted.', 'mpc-clearvibe-wp-for-woo' ),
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
	 * Execute list shipping zones.
	 */
	public static function list_shipping_zones(): array {
		$zones  = WC_Shipping_Zones::get_zones();
		$items  = array();
		foreach ( $zones as $zone ) {
			$items[] = array(
				'id'     => (int) $zone['zone_id'],
				'name'   => $zone['zone_name'],
				'order'  => (int) $zone['zone_order'],
				'regions' => $zone['shipping_methods'],
			);
		}
		// Add zone 0 (Rest of World).
		$items[] = array(
			'id'    => 0,
			'name'  => __( 'Rest of the World', 'mpc-clearvibe-wp-for-woo' ),
			'order' => 0,
		);
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute create shipping zone.
	 */
	public static function create_shipping_zone( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$name  = isset( $input['zone_name'] ) ? sanitize_text_field( (string) $input['zone_name'] ) : '';
		if ( '' === $name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Zone name is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( $name );
		if ( isset( $input['zone_order'] ) ) {
			$zone->set_zone_order( (int) $input['zone_order'] );
		}
		$id = $zone->save();
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_create_failed', __( 'Failed to create shipping zone.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success' => true,
			'id'      => (int) $id,
			'message' => __( 'Shipping zone created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute update shipping zone.
	 */
	public static function update_shipping_zone( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$zone  = WC_Shipping_Zones::get_zone( $id );
		if ( ! $zone instanceof WC_Shipping_Zone ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Shipping zone not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		if ( isset( $input['zone_name'] ) ) {
			$zone->set_zone_name( sanitize_text_field( (string) $input['zone_name'] ) );
		}
		if ( isset( $input['zone_order'] ) ) {
			$zone->set_zone_order( (int) $input['zone_order'] );
		}
		$zone->save();
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Shipping zone updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete shipping zone.
	 */
	public static function delete_shipping_zone( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$zone  = WC_Shipping_Zones::get_zone( $id );
		if ( ! $zone instanceof WC_Shipping_Zone ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Shipping zone not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$zone->delete();
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Shipping zone deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute add shipping zone method.
	 */
	public static function add_shipping_zone_method( $input = null ): array|\WP_Error {
		$input      = is_array( $input ) ? $input : array();
		$zone_id    = isset( $input['zone_id'] ) ? (int) $input['zone_id'] : 0;
		$method_id  = isset( $input['method_id'] ) ? sanitize_key( (string) $input['method_id'] ) : '';
		if ( ! $zone_id || '' === $method_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Zone ID and method ID are required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$zone = WC_Shipping_Zones::get_zone( $zone_id );
		if ( ! $zone instanceof WC_Shipping_Zone ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Shipping zone not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$instance_id = $zone->add_shipping_method( $method_id );
		if ( ! $instance_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_create_failed', __( 'Failed to add shipping method.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success'     => true,
			'zone_id'     => $zone_id,
			'instance_id' => (int) $instance_id,
			'message'     => __( 'Shipping method added to zone.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute update coupon.
	 */
	public static function update_coupon( $input = null ): array|\WP_Error {
		$input  = is_array( $input ) ? $input : array();
		$coupon = new WC_Coupon( isset( $input['id'] ) ? (int) $input['id'] : 0 );
		if ( ! $coupon->get_id() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Coupon not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		if ( isset( $input['code'] ) ) {
			$coupon->set_code( wc_clean( (string) $input['code'] ) );
		}
		if ( isset( $input['type'] ) ) {
			$coupon->set_discount_type( sanitize_key( (string) $input['type'] ) );
		}
		if ( isset( $input['amount'] ) ) {
			$coupon->set_amount( wc_clean( (string) $input['amount'] ) );
		}
		if ( isset( $input['description'] ) ) {
			$coupon->set_description( sanitize_text_field( (string) $input['description'] ) );
		}
		if ( isset( $input['usage_limit'] ) ) {
			$coupon->set_usage_limit( (int) $input['usage_limit'] );
		}
		$coupon->save();
		return array(
			'success' => true,
			'id'      => (int) $coupon->get_id(),
			'message' => __( 'Coupon updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute customer orders.
	 */
	public static function customer_orders( $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$customer_id = isset( $input['customer_id'] ) ? (int) $input['customer_id'] : 0;
		$per_page    = isset( $input['per_page'] ) ? (int) $input['per_page'] : 20;
		if ( ! $customer_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Customer ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$orders = wc_get_orders(
			array(
				'customer_id' => $customer_id,
				'limit'       => $per_page,
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);
		$items  = array();
		foreach ( $orders as $order ) {
			if ( $order instanceof WC_Order ) {
				$items[] = self::format_order( $order, false );
			}
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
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
	 * Execute list tax classes.
	 */
	public static function list_tax_classes(): array {
		$classes = WC_Tax::get_tax_classes();
		$items   = array();
		foreach ( $classes as $slug => $name ) {
			$items[] = array(
				'slug' => $slug,
				'name' => $name,
			);
		}
		// Always include the standard rate class.
		array_unshift( $items, array( 'slug' => '', 'name' => __( 'Standard rate', 'mpc-clearvibe-wp-for-woo' ) ) );
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute create tax class.
	 */
	public static function create_tax_class( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$name  = isset( $input['name'] ) ? sanitize_text_field( (string) $input['name'] ) : '';
		if ( '' === $name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Tax class name is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$slug = isset( $input['slug'] ) ? sanitize_key( (string) $input['slug'] ) : '';
		$tax_classes = WC_Tax::get_tax_classes();
		$tax_classes[ $slug ] = $name;
		update_option( 'woocommerce_tax_classes', $tax_classes );
		return array(
			'success' => true,
			'slug'    => $slug,
			'name'    => $name,
			'message' => __( 'Tax class created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete tax class.
	 */
	public static function delete_tax_class( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$slug  = isset( $input['slug'] ) ? sanitize_key( (string) $input['slug'] ) : '';
		if ( '' === $slug ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Tax class slug is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$tax_classes = WC_Tax::get_tax_classes();
		if ( ! isset( $tax_classes[ $slug ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Tax class not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		unset( $tax_classes[ $slug ] );
		update_option( 'woocommerce_tax_classes', $tax_classes );
		return array(
			'success' => true,
			'slug'    => $slug,
			'message' => __( 'Tax class deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Format a variation for MCP output.
	 *
	 * @param WC_Product_Variation $variation Variation.
	 * @param bool                 $full      Include attributes.
	 * @return array<string, mixed>
	 */
	private static function format_variation( WC_Product_Variation $variation, bool $full = false ): array {
		$data = array(
			'id'            => (int) $variation->get_id(),
			'parent_id'     => (int) $variation->get_parent_id(),
			'sku'           => $variation->get_sku(),
			'regular_price' => $variation->get_regular_price(),
			'price'         => $variation->get_price(),
			'stock_status'  => $variation->get_stock_status(),
			'stock_quantity' => $variation->get_stock_quantity(),
		);
		if ( $full ) {
			$data['attributes']  = $variation->get_attributes();
			$data['weight']      = $variation->get_weight();
			$data['dimensions']  = $variation->get_dimensions();
		}
		return $data;
	}

	// ─── Ability definitions: batch 3 ─────────────────────

	/**
	 * Update tax rate ability.
	 */
	private static function update_tax_rate_ability(): array {
		return array(
			'label'               => __( 'Update Tax Rate', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates a WooCommerce tax rate.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'      => array( 'type' => 'integer', 'minimum' => 1 ),
					'country' => array( 'type' => 'string' ),
					'rate'    => array( 'type' => 'string' ),
					'name'    => array( 'type' => 'string' ),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_tax_rate' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * List shipping classes ability.
	 */
	private static function list_shipping_classes_ability(): array {
		return array(
			'label'               => __( 'List Shipping Classes', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists product shipping classes.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_shipping_classes' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create shipping class ability.
	 */
	private static function create_shipping_class_ability(): array {
		return array(
			'label'               => __( 'Create Shipping Class', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a product shipping class.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'name'        => array( 'type' => 'string' ),
					'slug'        => array( 'type' => 'string' ),
					'description' => array( 'type' => 'string', 'format' => 'html' ),
				),
				'required'             => array( 'name' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_shipping_class' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update shipping class ability.
	 */
	private static function update_shipping_class_ability(): array {
		return array(
			'label'               => __( 'Update Shipping Class', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates a product shipping class.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'          => array( 'type' => 'integer', 'minimum' => 1 ),
					'name'        => array( 'type' => 'string' ),
					'slug'        => array( 'type' => 'string' ),
					'description' => array( 'type' => 'string', 'format' => 'html' ),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_shipping_class' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete shipping class ability.
	 */
	private static function delete_shipping_class_ability(): array {
		return array(
			'label'               => __( 'Delete Shipping Class', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a product shipping class.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_shipping_class' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_product_terms' ),
			'meta'                => self::meta( false, true ),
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
	 * Trash order ability.
	 */
	private static function trash_order_ability(): array {
		return array(
			'label'               => __( 'Trash Order', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Moves an order to trash.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'trash_order' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Restore order ability.
	 */
	private static function restore_order_ability(): array {
		return array(
			'label'               => __( 'Restore Order', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Restores an order from trash.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'restore_order' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Delete order ability.
	 */
	private static function delete_order_ability(): array {
		return array(
			'label'               => __( 'Delete Order', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Permanently deletes an order.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_order' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'delete_shop_order', 'id' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * List order items ability.
	 */
	private static function list_order_items_ability(): array {
		return array(
			'label'               => __( 'List Order Items', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists line items in an order.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'order_id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'order_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_order_items' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'order_id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Add order item ability.
	 */
	private static function add_order_item_ability(): array {
		return array(
			'label'               => __( 'Add Order Item', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Adds a product to an order.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'order_id'   => array( 'type' => 'integer', 'minimum' => 1 ),
					'product_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'quantity'   => array( 'type' => 'integer', 'default' => 1, 'minimum' => 1 ),
				),
				'required'             => array( 'order_id', 'product_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'item_id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'add_order_item' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'order_id' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Remove order item ability.
	 */
	private static function remove_order_item_ability(): array {
		return array(
			'label'               => __( 'Remove Order Item', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Removes a line item from an order.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'order_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'item_id'  => array( 'type' => 'integer', 'minimum' => 1 ),
				),
				'required'             => array( 'order_id', 'item_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'remove_order_item' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'order_id' ),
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
	 * Clear transients ability.
	 */
	private static function clear_transients_ability(): array {
		return array(
			'label'               => __( 'Clear WC Transients', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Clears WooCommerce transients.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'clear_transients' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( false, true, true ),
		);
	}

	/**
	 * Clear sessions ability.
	 */
	private static function clear_sessions_ability(): array {
		return array(
			'label'               => __( 'Clear WC Sessions', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Clears all WooCommerce sessions.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'clear_sessions' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( false, true, true ),
		);
	}

	/**
	 * System status ability.
	 */
	private static function system_status_ability(): array {
		return array(
			'label'               => __( 'WC System Status', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Returns WooCommerce system status report.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ) ) ),
			'execute_callback'    => array( __CLASS__, 'system_status' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Run tool ability.
	 */
	private static function run_tool_ability(): array {
		return array(
			'label'               => __( 'Run WC Tool', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Runs a WooCommerce maintenance tool.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'tool' => array( 'type' => 'string', 'description' => __( 'Tool ID (clear_transients, clear_sessions, clear_logs, clear_api_transients).', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'tool' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'run_tool' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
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
	 * Get order meta ability.
	 */
	private static function get_order_meta_ability(): array {
		return array(
			'label'               => __( 'Get Order Meta', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Gets order meta by key.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'order_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'key'      => array( 'type' => 'string' ),
				),
				'required'             => array( 'order_id', 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ) ) ),
			'execute_callback'    => array( __CLASS__, 'get_order_meta' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'order_id' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update order meta ability.
	 */
	private static function update_order_meta_ability(): array {
		return array(
			'label'               => __( 'Update Order Meta', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Adds or updates order meta.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'order_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'key'      => array( 'type' => 'string' ),
					'value'    => array( 'type' => 'string' ),
				),
				'required'             => array( 'order_id', 'key', 'value' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_order_meta' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'order_id' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete order meta ability.
	 */
	private static function delete_order_meta_ability(): array {
		return array(
			'label'               => __( 'Delete Order Meta', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes order meta by key.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'order_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'key'      => array( 'type' => 'string' ),
				),
				'required'             => array( 'order_id', 'key' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_order_meta' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'order_id' ),
			'meta'                => self::meta( false, true ),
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
	 * List notes ability.
	 */
	private static function list_notes_ability(): array {
		return array(
			'label'               => __( 'List Admin Notes', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists WooCommerce admin notes.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'per_page' => array( 'type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100 ),
					'type'     => array( 'type' => 'string', 'description' => __( 'Filter by note type.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_notes' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Create note ability.
	 */
	private static function create_note_ability(): array {
		return array(
			'label'               => __( 'Create Admin Note', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Creates a WooCommerce admin note.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'title'   => array( 'type' => 'string' ),
					'content' => array( 'type' => 'string', 'format' => 'html' ),
					'type'    => array( 'type' => 'string', 'default' => 'info' ),
				),
				'required'             => array( 'title', 'content' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'id' => array( 'type' => 'integer' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'create_note' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Delete note ability.
	 */
	private static function delete_note_ability(): array {
		return array(
			'label'               => __( 'Delete Admin Note', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Deletes a WooCommerce admin note.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'delete_note' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( false, true ),
		);
	}

	/**
	 * Add zone location ability.
	 */
	private static function add_zone_location_ability(): array {
		return array(
			'label'               => __( 'Add Zone Location', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Adds a location (country/state/postcode) to a shipping zone.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'zone_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'code'    => array( 'type' => 'string', 'description' => __( 'Country code or state code.', 'mpc-clearvibe-wp-for-woo' ) ),
					'type'    => array( 'type' => 'string', 'enum' => array( 'country', 'state', 'continent', 'postcode' ), 'default' => 'country' ),
				),
				'required'             => array( 'zone_id', 'code', 'type' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'add_zone_location' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * List zone locations ability.
	 */
	private static function list_zone_locations_ability(): array {
		return array(
			'label'               => __( 'List Zone Locations', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists locations for a shipping zone.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'zone_id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'zone_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_zone_locations' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * List customer downloads ability.
	 */
	private static function list_customer_downloads_ability(): array {
		return array(
			'label'               => __( 'List Customer Downloads', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists download permissions for a customer.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY_CUSTOMERS,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'customer_id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
				'required'             => array( 'customer_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_customer_downloads' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_user', 'customer_id' ),
			'meta'                => self::meta( true ),
		);
	}

	// ─── Execute methods: batch 3 ─────────────────────────

	/**
	 * Execute update tax rate.
	 */
	public static function update_tax_rate( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Tax rate ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$args = array();
		if ( isset( $input['country'] ) ) {
			$args['tax_rate_country'] = sanitize_text_field( (string) $input['country'] );
		}
		if ( isset( $input['rate'] ) ) {
			$args['tax_rate'] = wc_clean( (string) $input['rate'] );
		}
		if ( isset( $input['name'] ) ) {
			$args['tax_rate_name'] = sanitize_text_field( (string) $input['name'] );
		}
		WC_Tax::_update_tax_rate( $id, $args );
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Tax rate updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute list shipping classes.
	 */
	public static function list_shipping_classes(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_shipping_class',
				'hide_empty' => false,
				'number'     => 100,
			)
		);
		$items = array();
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$items[] = array(
					'id'          => (int) $term->term_id,
					'name'        => $term->name,
					'slug'        => $term->slug,
					'description' => $term->description,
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
	 * Execute create shipping class.
	 */
	public static function create_shipping_class( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$name  = isset( $input['name'] ) ? sanitize_text_field( (string) $input['name'] ) : '';
		if ( '' === $name ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_name', __( 'Shipping class name is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$args = array();
		if ( isset( $input['slug'] ) ) {
			$args['slug'] = sanitize_key( (string) $input['slug'] );
		}
		if ( isset( $input['description'] ) ) {
			$args['description'] = sanitize_text_field( (string) $input['description'] );
		}
		$result = wp_insert_term( $name, 'product_shipping_class', $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'success' => true,
			'id'      => (int) $result['term_id'],
			'message' => __( 'Shipping class created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute update shipping class.
	 */
	public static function update_shipping_class( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Shipping class ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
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
		$result = wp_update_term( $id, 'product_shipping_class', $args );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Shipping class updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete shipping class.
	 */
	public static function delete_shipping_class( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Shipping class ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$result = wp_delete_term( $id, 'product_shipping_class' );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( false === $result ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Shipping class not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Shipping class deleted.', 'mpc-clearvibe-wp-for-woo' ),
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
	 * Execute trash order.
	 */
	public static function trash_order( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$order = wc_get_order( $id );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$order->delete( false ); // false = move to trash.
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Order moved to trash.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute restore order.
	 */
	public static function restore_order( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$order = wc_get_order( $id );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found (or not in trash).', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$order->set_status( 'pending' );
		$order->save();
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Order restored from trash.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete order.
	 */
	public static function delete_order( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		$order = wc_get_order( $id );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$order->delete( true ); // true = permanent delete.
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Order permanently deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute list order items.
	 */
	public static function list_order_items( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$order = wc_get_order( isset( $input['order_id'] ) ? (int) $input['order_id'] : 0 );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$items = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			$items[] = array(
				'item_id'   => (int) $item_id,
				'name'      => $item->get_name(),
				'quantity'  => (int) $item->get_quantity(),
				'subtotal'  => $item->get_subtotal(),
				'total'     => $item->get_total(),
				'product_id' => (int) $item->get_product_id(),
				'variation_id' => (int) $item->get_variation_id(),
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute add order item.
	 */
	public static function add_order_item( $input = null ): array|\WP_Error {
		$input      = is_array( $input ) ? $input : array();
		$order      = wc_get_order( isset( $input['order_id'] ) ? (int) $input['order_id'] : 0 );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$product_id = isset( $input['product_id'] ) ? (int) $input['product_id'] : 0;
		$quantity   = isset( $input['quantity'] ) ? (int) $input['quantity'] : 1;
		$product    = wc_get_product( $product_id );
		if ( ! $product instanceof WC_Product ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Product not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$item_id = $order->add_product( $product, $quantity );
		$order->calculate_totals();
		$order->save();
		return array(
			'success' => true,
			'item_id' => (int) $item_id,
			'message' => __( 'Product added to order.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute remove order item.
	 */
	public static function remove_order_item( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$order = wc_get_order( isset( $input['order_id'] ) ? (int) $input['order_id'] : 0 );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$item_id = isset( $input['item_id'] ) ? (int) $input['item_id'] : 0;
		if ( ! $item_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Item ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$order->remove_item( $item_id );
		$order->calculate_totals();
		$order->save();
		return array(
			'success' => true,
			'item_id' => $item_id,
			'message' => __( 'Item removed from order.', 'mpc-clearvibe-wp-for-woo' ),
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
	 * Execute clear transients.
	 */
	public static function clear_transients(): array {
		wc_delete_product_transients();
		wc_delete_shop_order_transients();
		return array(
			'success' => true,
			'message' => __( 'WooCommerce transients cleared.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute clear sessions.
	 */
	public static function clear_sessions(): array {
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->prefix}woocommerce_sessions" );
		return array(
			'success' => true,
			'message' => __( 'WooCommerce sessions cleared.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute system status.
	 */
	public static function system_status(): array {
		$status = array(
			'wc_version'   => WC()->version,
			'wp_version'   => get_bloginfo( 'version' ),
			'php_version'  => PHP_VERSION,
			'currency'     => get_woocommerce_currency(),
			'countries'    => WC()->countries->get_countries(),
			'geolocation'  => WC_Geolocation::get_current_locale_ip(),
			'memory_limit' => WP_MEMORY_LIMIT,
			'timezone'     => wc_timezone_string(),
		);
		return array(
			'success' => true,
			'status'  => $status,
		);
	}

	/**
	 * Execute run tool.
	 */
	public static function run_tool( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$tool  = isset( $input['tool'] ) ? sanitize_key( (string) $input['tool'] ) : '';
		$allowed = array( 'clear_transients', 'clear_sessions', 'clear_logs', 'clear_api_transients' );
		if ( '' === $tool ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Tool name is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		if ( ! in_array( $tool, $allowed, true ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_invalid_input', __( 'Unknown tool.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		switch ( $tool ) {
			case 'clear_transients':
				self::clear_transients();
				break;
			case 'clear_sessions':
				self::clear_sessions();
				break;
			case 'clear_logs':
				if ( class_exists( 'WC_Logger' ) ) {
					$logger = wc_get_logger();
					if ( $logger instanceof WC_Logger ) {
						foreach ( $logger->get_log_files() as $file ) {
							@unlink( WC_LOG_DIR . $file );
						}
					}
				}
				break;
			case 'clear_api_transients':
				global $wpdb;
				$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_wc_api_%' OR option_name LIKE '_transient_timeout_wc_api_%'" );
				break;
		}
		return array(
			'success' => true,
			'tool'    => $tool,
			'message' => sprintf( /* translators: %s: tool name */ __( 'Tool %s executed.', 'mpc-clearvibe-wp-for-woo' ), $tool ),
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
	 * Execute get order meta.
	 */
	public static function get_order_meta( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$order = wc_get_order( isset( $input['order_id'] ) ? (int) $input['order_id'] : 0 );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$key   = isset( $input['key'] ) ? sanitize_key( (string) $input['key'] ) : '';
		$value = $order->get_meta( $key );
		return array(
			'success' => true,
			'key'     => $key,
			'value'   => $value,
		);
	}

	/**
	 * Execute update order meta.
	 */
	public static function update_order_meta( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$order = wc_get_order( isset( $input['order_id'] ) ? (int) $input['order_id'] : 0 );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$key   = isset( $input['key'] ) ? sanitize_key( (string) $input['key'] ) : '';
		$value = isset( $input['value'] ) ? sanitize_text_field( (string) $input['value'] ) : '';
		if ( '' === $key ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Meta key is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$order->update_meta_data( $key, $value );
		$order->save();
		return array(
			'success' => true,
			'key'     => $key,
			'message' => __( 'Order meta updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete order meta.
	 */
	public static function delete_order_meta( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$order = wc_get_order( isset( $input['order_id'] ) ? (int) $input['order_id'] : 0 );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$key = isset( $input['key'] ) ? sanitize_key( (string) $input['key'] ) : '';
		if ( '' === $key ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Meta key is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$order->delete_meta_data( $key );
		$order->save();
		return array(
			'success' => true,
			'key'     => $key,
			'message' => __( 'Order meta deleted.', 'mpc-clearvibe-wp-for-woo' ),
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

	/**
	 * Execute list notes.
	 */
	public static function list_notes( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$per_page = isset( $input['per_page'] ) ? (int) $input['per_page'] : 20;
		$type     = isset( $input['type'] ) ? sanitize_key( (string) $input['type'] ) : '';
		if ( ! class_exists( 'WC_Admin_Notes' ) && ! class_exists( 'Automattic\WooCommerce\Admin\Notes\Notes' ) ) {
			return array(
				'success' => true,
				'total'   => 0,
				'items'   => array(),
				'message' => __( 'Admin notes not available in this WooCommerce version.', 'mpc-clearvibe-wp-for-woo' ),
			);
		}
		$data_store = WC_Data_Store::load( 'admin-note' );
		$note_ids   = $data_store->get_notes(
			array(
				'limit' => $per_page,
				'order' => 'DESC',
				'orderby' => 'date_created',
			)
		);
		$items = array();
		foreach ( $note_ids as $note_id ) {
			$note = new WC_Admin_Note( $note_id );
			if ( $type && $note->get_type() !== $type ) {
				continue;
			}
			$items[] = array(
				'id'      => (int) $note->get_id(),
				'title'   => $note->get_title(),
				'content' => $note->get_content(),
				'type'    => $note->get_type(),
				'status'  => $note->get_status(),
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute create note.
	 */
	public static function create_note( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$title   = isset( $input['title'] ) ? sanitize_text_field( (string) $input['title'] ) : '';
		$content = isset( $input['content'] ) ? sanitize_textarea_field( (string) $input['content'] ) : '';
		$type    = isset( $input['type'] ) ? sanitize_key( (string) $input['type'] ) : 'info';
		if ( '' === $title || '' === $content ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Title and content are required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		if ( ! class_exists( 'WC_Admin_Note' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_unavailable', __( 'Admin notes not available in this WooCommerce version.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$note = new WC_Admin_Note();
		$note->set_title( $title );
		$note->set_content( $content );
		$note->set_type( $type );
		$note->save();
		return array(
			'success' => true,
			'id'      => (int) $note->get_id(),
			'message' => __( 'Admin note created.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute delete note.
	 */
	public static function delete_note( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['id'] ) ? (int) $input['id'] : 0;
		if ( ! $id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Note ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		if ( ! class_exists( 'WC_Admin_Note' ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_unavailable', __( 'Admin notes not available in this WooCommerce version.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$note = new WC_Admin_Note( $id );
		if ( ! $note->get_id() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Note not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$note->delete( true );
		return array(
			'success' => true,
			'id'      => $id,
			'message' => __( 'Admin note deleted.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute add zone location.
	 */
	public static function add_zone_location( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['zone_id'] ) ? (int) $input['zone_id'] : 0;
		$zone  = WC_Shipping_Zones::get_zone( $id );
		if ( ! $zone instanceof WC_Shipping_Zone ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Shipping zone not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$code = isset( $input['code'] ) ? sanitize_text_field( (string) $input['code'] ) : '';
		$type = isset( $input['type'] ) ? sanitize_key( (string) $input['type'] ) : 'country';
		if ( '' === $code ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Location code is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$zone->add_location( $code, $type );
		$zone->save();
		return array(
			'success' => true,
			'zone_id' => $id,
			'code'    => $code,
			'type'    => $type,
			'message' => __( 'Zone location added.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute list zone locations.
	 */
	public static function list_zone_locations( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$id    = isset( $input['zone_id'] ) ? (int) $input['zone_id'] : 0;
		$zone  = WC_Shipping_Zones::get_zone( $id );
		if ( ! $zone instanceof WC_Shipping_Zone ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Shipping zone not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$locations = $zone->get_zone_locations();
		$items     = array();
		foreach ( $locations as $loc ) {
			$items[] = array(
				'code' => $loc->code,
				'type' => $loc->type,
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute list customer downloads.
	 */
	public static function list_customer_downloads( $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$customer_id = isset( $input['customer_id'] ) ? (int) $input['customer_id'] : 0;
		if ( ! $customer_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Customer ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$downloads = wc_get_customer_available_downloads( $customer_id );
		$items     = array();
		foreach ( $downloads as $dl ) {
			$items[] = array(
				'product_id'    => (int) $dl['product_id'],
				'product_name'  => $dl['product_name'],
				'download_id'   => $dl['download_id'],
				'download_name' => $dl['download_name'],
				'file_url'      => $dl['file_url'],
				'downloads_remaining' => $dl['downloads_remaining'],
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	// ─── Ability definitions: batch 4 (emails, gateway settings, resend, addresses) ──

	/**
	 * List emails ability.
	 */
	private static function list_emails_ability(): array {
		return array(
			'label'               => __( 'List WC Emails', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Lists WooCommerce transactional email classes and their enabled state.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false ),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'items' => array( 'type' => 'array' ) ) ),
			'execute_callback'    => array( __CLASS__, 'list_emails' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update email status ability.
	 */
	private static function update_email_status_ability(): array {
		return array(
			'label'               => __( 'Update Email Status', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Enables or disables a WooCommerce transactional email.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'      => array( 'type' => 'string', 'description' => __( 'Email ID (e.g. new_order, customer_processing_order).', 'mpc-clearvibe-wp-for-woo' ) ),
					'enabled' => array( 'type' => 'boolean' ),
				),
				'required'             => array( 'id', 'enabled' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_email_status' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Get gateway settings ability.
	 */
	private static function get_gateway_settings_ability(): array {
		return array(
			'label'               => __( 'Get Gateway Settings', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Gets settings for a payment gateway (sensitive keys redacted).', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'id' => array( 'type' => 'string', 'description' => __( 'Gateway ID (e.g. bacs, checque, paypal).', 'mpc-clearvibe-wp-for-woo' ) ) ),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ) ) ),
			'execute_callback'    => array( __CLASS__, 'get_gateway_settings' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( true ),
		);
	}

	/**
	 * Update gateway settings ability.
	 */
	private static function update_gateway_settings_ability(): array {
		return array(
			'label'               => __( 'Update Gateway Settings', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates non-sensitive settings for a payment gateway.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id'       => array( 'type' => 'string' ),
					'settings' => array( 'type' => 'object', 'description' => __( 'Key-value map of settings to update.', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'id', 'settings' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_gateway_settings' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'manage_woocommerce' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Resend order email ability.
	 */
	private static function resend_order_email_ability(): array {
		return array(
			'label'               => __( 'Resend Order Email', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Triggers a transactional email for an order.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'order_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'email_id' => array( 'type' => 'string', 'description' => __( 'Email ID (e.g. new_order, customer_processing_order, customer_completed_order).', 'mpc-clearvibe-wp-for-woo' ) ),
				),
				'required'             => array( 'order_id', 'email_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'resend_order_email' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_shop_order', 'order_id' ),
			'meta'                => self::meta(),
		);
	}

	/**
	 * Update billing address ability.
	 */
	private static function update_billing_address_ability(): array {
		return array(
			'label'               => __( 'Update Billing Address', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates the billing address for a customer.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY_CUSTOMERS,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'customer_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'address_1'   => array( 'type' => 'string' ),
					'address_2'   => array( 'type' => 'string' ),
					'city'        => array( 'type' => 'string' ),
					'state'       => array( 'type' => 'string' ),
					'postcode'    => array( 'type' => 'string' ),
					'country'     => array( 'type' => 'string' ),
					'phone'       => array( 'type' => 'string' ),
					'email'       => array( 'type' => 'string' ),
				),
				'required'             => array( 'customer_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_billing_address' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_user', 'customer_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	/**
	 * Update shipping address ability.
	 */
	private static function update_shipping_address_ability(): array {
		return array(
			'label'               => __( 'Update Shipping Address', 'mpc-clearvibe-wp-for-woo' ),
			'description'         => __( 'Updates the shipping address for a customer.', 'mpc-clearvibe-wp-for-woo' ),
			'category'            => self::CATEGORY_CUSTOMERS,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'customer_id' => array( 'type' => 'integer', 'minimum' => 1 ),
					'address_1'   => array( 'type' => 'string' ),
					'address_2'   => array( 'type' => 'string' ),
					'city'        => array( 'type' => 'string' ),
					'state'       => array( 'type' => 'string' ),
					'postcode'    => array( 'type' => 'string' ),
					'country'     => array( 'type' => 'string' ),
				),
				'required'             => array( 'customer_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object', 'properties' => array( 'success' => array( 'type' => 'boolean' ), 'message' => array( 'type' => 'string' ) ) ),
			'execute_callback'    => array( __CLASS__, 'update_shipping_address' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_object_cap( 'edit_user', 'customer_id' ),
			'meta'                => self::meta( false, false, true ),
		);
	}

	// ─── Execute methods: batch 4 ─────────────────────────

	/**
	 * Sensitive gateway setting keys that must never be exposed or written via MCP.
	 *
	 * @return string[]
	 */
	private static function sensitive_gateway_keys(): array {
		return array(
			'api_key',
			'api_secret',
			'secret_key',
			'private_key',
			'public_key',
			'client_secret',
			'client_id',
			'password',
			'token',
			'signature',
			'encryption_key',
			'passphrase',
			'merchant_key',
			'secret',
		);
	}

	/**
	 * Execute list emails.
	 */
	public static function list_emails(): array {
		$mailer = WC()->mailer();
		$emails = $mailer->get_emails();
		$items  = array();
		foreach ( $emails as $email ) {
			$items[] = array(
				'id'          => $email->id,
				'title'       => $email->title,
				'description' => $email->description,
				'enabled'     => 'yes' === $email->enabled,
				'recipient'   => $email->recipient,
			);
		}
		return array(
			'success' => true,
			'total'   => count( $items ),
			'items'   => $items,
		);
	}

	/**
	 * Execute update email status.
	 */
	public static function update_email_status( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$email_id = isset( $input['id'] ) ? sanitize_key( (string) $input['id'] ) : '';
		$enabled  = ! empty( $input['enabled'] );
		if ( '' === $email_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Email ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$mailer = WC()->mailer();
		$emails = $mailer->get_emails();
		$found  = false;
		foreach ( $emails as $email ) {
			if ( $email->id === $email_id ) {
				$found = $email;
				break;
			}
		}
		if ( ! $found ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Email class not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$value = $enabled ? 'yes' : 'no';
		update_option( 'woocommerce_' . $email_id . '_settings', array( 'enabled' => $value ) );
		// Refresh the email object.
		$found->init_settings();
		return array(
			'success' => true,
			'id'      => $email_id,
			'enabled' => $enabled,
			'message' => sprintf(
				/* translators: 1: email ID, 2: enabled or disabled. */
				__( 'Email %1$s %2$s.', 'mpc-clearvibe-wp-for-woo' ),
				$email_id,
				$enabled ? __( 'enabled', 'mpc-clearvibe-wp-for-woo' ) : __( 'disabled', 'mpc-clearvibe-wp-for-woo' )
			),
		);
	}

	/**
	 * Execute get gateway settings.
	 */
	public static function get_gateway_settings( $input = null ): array|\WP_Error {
		$input      = is_array( $input ) ? $input : array();
		$gateway_id = isset( $input['id'] ) ? sanitize_key( (string) $input['id'] ) : '';
		if ( '' === $gateway_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Gateway ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$gateways = WC()->payment_gateways()->payment_gateways();
		if ( ! isset( $gateways[ $gateway_id ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Payment gateway not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$gateway  = $gateways[ $gateway_id ];
		$settings = $gateway->settings;
		$sensitive = self::sensitive_gateway_keys();
		$redacted  = array();
		foreach ( $settings as $key => $value ) {
			if ( in_array( strtolower( (string) $key ), $sensitive, true ) ) {
				$redacted[ $key ] = '**redacted**';
			} else {
				$redacted[ $key ] = $value;
			}
		}
		return array(
			'success'  => true,
			'id'       => $gateway_id,
			'title'    => $gateway->title,
			'enabled'  => $gateway->enabled,
			'settings' => $redacted,
		);
	}

	/**
	 * Execute update gateway settings.
	 */
	public static function update_gateway_settings( $input = null ): array|\WP_Error {
		$input      = is_array( $input ) ? $input : array();
		$gateway_id = isset( $input['id'] ) ? sanitize_key( (string) $input['id'] ) : '';
		if ( '' === $gateway_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Gateway ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$settings = isset( $input['settings'] ) && is_array( $input['settings'] ) ? $input['settings'] : array();
		if ( empty( $settings ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Settings are required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$gateways = WC()->payment_gateways()->payment_gateways();
		if ( ! isset( $gateways[ $gateway_id ] ) ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Payment gateway not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$gateway   = $gateways[ $gateway_id ];
		$sensitive = self::sensitive_gateway_keys();
		$existing  = get_option( 'woocommerce_' . $gateway_id . '_settings', array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}
		$blocked = array();
		foreach ( $settings as $key => $value ) {
			$clean_key = strtolower( sanitize_key( (string) $key ) );
			if ( in_array( $clean_key, $sensitive, true ) ) {
				$blocked[] = $key;
				continue;
			}
			$existing[ $key ] = is_string( $value ) ? sanitize_text_field( $value ) : $value;
		}
		update_option( 'woocommerce_' . $gateway_id . '_settings', $existing );
		$gateway->init_settings();
		return array(
			'success' => true,
			'id'      => $gateway_id,
			'blocked' => $blocked,
			'message' => empty( $blocked )
				? __( 'Gateway settings updated.', 'mpc-clearvibe-wp-for-woo' )
				: sprintf( /* translators: %s: blocked keys */ __( 'Gateway settings updated. Blocked sensitive keys: %s', 'mpc-clearvibe-wp-for-woo' ), implode( ', ', $blocked ) ),
		);
	}

	/**
	 * Execute resend order email.
	 */
	public static function resend_order_email( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$order    = wc_get_order( isset( $input['order_id'] ) ? (int) $input['order_id'] : 0 );
		if ( ! $order instanceof WC_Order ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Order not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$email_id = isset( $input['email_id'] ) ? sanitize_key( (string) $input['email_id'] ) : '';
		if ( '' === $email_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Email ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$mailer  = WC()->mailer();
		$emails  = $mailer->get_emails();
		$target  = null;
		foreach ( $emails as $email ) {
			if ( $email->id === $email_id ) {
				$target = $email;
				break;
			}
		}
		if ( ! $target ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Email class not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		if ( 'yes' !== $target->enabled ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_disabled', __( 'That email is disabled. Enable it first.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$target->trigger( $order->get_id(), $order );
		return array(
			'success'  => true,
			'order_id' => (int) $order->get_id(),
			'email_id' => $email_id,
			'message'  => sprintf( /* translators: %s: email id */ __( 'Email %s triggered for order.', 'mpc-clearvibe-wp-for-woo' ), $email_id ),
		);
	}

	/**
	 * Execute update billing address.
	 */
	public static function update_billing_address( $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$customer_id = isset( $input['customer_id'] ) ? (int) $input['customer_id'] : 0;
		if ( ! $customer_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Customer ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$customer = new WC_Customer( $customer_id );
		if ( ! $customer->get_id() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Customer not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$fields = array(
			'address_1' => 'set_billing_address_1',
			'address_2' => 'set_billing_address_2',
			'city'      => 'set_billing_city',
			'state'     => 'set_billing_state',
			'postcode'  => 'set_billing_postcode',
			'country'   => 'set_billing_country',
			'phone'     => 'set_billing_phone',
			'email'     => 'set_billing_email',
		);
		$updated = array();
		foreach ( $fields as $key => $setter ) {
			if ( array_key_exists( $key, $input ) ) {
				$value = sanitize_text_field( (string) $input[ $key ] );
				$customer->$setter( $value );
				$updated[ $key ] = $value;
			}
		}
		$customer->save();
		return array(
			'success' => true,
			'id'      => $customer_id,
			'updated' => $updated,
			'message' => __( 'Billing address updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}

	/**
	 * Execute update shipping address.
	 */
	public static function update_shipping_address( $input = null ): array|\WP_Error {
		$input       = is_array( $input ) ? $input : array();
		$customer_id = isset( $input['customer_id'] ) ? (int) $input['customer_id'] : 0;
		if ( ! $customer_id ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_missing_input', __( 'Customer ID is required.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$customer = new WC_Customer( $customer_id );
		if ( ! $customer->get_id() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Customer not found.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		$fields = array(
			'address_1' => 'set_shipping_address_1',
			'address_2' => 'set_shipping_address_2',
			'city'      => 'set_shipping_city',
			'state'     => 'set_shipping_state',
			'postcode'  => 'set_shipping_postcode',
			'country'   => 'set_shipping_country',
		);
		$updated = array();
		foreach ( $fields as $key => $setter ) {
			if ( array_key_exists( $key, $input ) ) {
				$value = sanitize_text_field( (string) $input[ $key ] );
				$customer->$setter( $value );
				$updated[ $key ] = $value;
			}
		}
		$customer->save();
		return array(
			'success' => true,
			'id'      => $customer_id,
			'updated' => $updated,
			'message' => __( 'Shipping address updated.', 'mpc-clearvibe-wp-for-woo' ),
		);
	}
}
