<?php
/**
 * WooCommerce store abilities.
 *
 * @package MPC_ClearVibe_WP_For_Woo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coupons, shipping, payment gateways, tax, settings, reports, emails, notes, and store tools abilities.
 */
class MPC_ClearVibe_WP_Woo_Store extends MPC_ClearVibe_WP_For_Woo {



	/**
	 * Ability definitions for this domain.
	 *
	 * @return array<string, array>
	 */
	public static function abilities(): array {
		return array(
			// Coupons.
			'mpc-clearvibe-wp/for-woo-list-coupons'        => self::list_coupons_ability(),
			'mpc-clearvibe-wp/for-woo-get-coupon'          => self::get_coupon_ability(),
			'mpc-clearvibe-wp/for-woo-create-coupon'       => self::create_coupon_ability(),
			'mpc-clearvibe-wp/for-woo-delete-coupon'       => self::delete_coupon_ability(),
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
			// Shipping zones.
			'mpc-clearvibe-wp/for-woo-list-shipping-zones'  => self::list_shipping_zones_ability(),
			'mpc-clearvibe-wp/for-woo-create-shipping-zone' => self::create_shipping_zone_ability(),
			'mpc-clearvibe-wp/for-woo-update-shipping-zone' => self::update_shipping_zone_ability(),
			'mpc-clearvibe-wp/for-woo-delete-shipping-zone' => self::delete_shipping_zone_ability(),
			'mpc-clearvibe-wp/for-woo-add-shipping-zone-method' => self::add_shipping_zone_method_ability(),
			// Misc.
			'mpc-clearvibe-wp/for-woo-update-coupon'        => self::update_coupon_ability(),
			'mpc-clearvibe-wp/for-woo-list-tax-classes'     => self::list_tax_classes_ability(),
			'mpc-clearvibe-wp/for-woo-create-tax-class'     => self::create_tax_class_ability(),
			'mpc-clearvibe-wp/for-woo-delete-tax-class'     => self::delete_tax_class_ability(),
			'mpc-clearvibe-wp/for-woo-update-tax-rate'      => self::update_tax_rate_ability(),
			// Product shipping classes.
			'mpc-clearvibe-wp/for-woo-list-shipping-classes'  => self::list_shipping_classes_ability(),
			'mpc-clearvibe-wp/for-woo-create-shipping-class'  => self::create_shipping_class_ability(),
			'mpc-clearvibe-wp/for-woo-update-shipping-class'  => self::update_shipping_class_ability(),
			'mpc-clearvibe-wp/for-woo-delete-shipping-class'  => self::delete_shipping_class_ability(),
			// WC tools + system status.
			'mpc-clearvibe-wp/for-woo-clear-transients'   => self::clear_transients_ability(),
			'mpc-clearvibe-wp/for-woo-clear-sessions'     => self::clear_sessions_ability(),
			'mpc-clearvibe-wp/for-woo-system-status'      => self::system_status_ability(),
			'mpc-clearvibe-wp/for-woo-run-tool'           => self::run_tool_ability(),
			// Admin notes.
			'mpc-clearvibe-wp/for-woo-list-notes'         => self::list_notes_ability(),
			'mpc-clearvibe-wp/for-woo-create-note'        => self::create_note_ability(),
			'mpc-clearvibe-wp/for-woo-delete-note'        => self::delete_note_ability(),
			// Shipping zone locations.
			'mpc-clearvibe-wp/for-woo-add-zone-location'  => self::add_zone_location_ability(),
			'mpc-clearvibe-wp/for-woo-list-zone-locations' => self::list_zone_locations_ability(),
			// Emails.
			'mpc-clearvibe-wp/for-woo-list-emails'           => self::list_emails_ability(),
			'mpc-clearvibe-wp/for-woo-update-email-status'   => self::update_email_status_ability(),
			// Payment gateway settings.
			'mpc-clearvibe-wp/for-woo-get-gateway-settings'  => self::get_gateway_settings_ability(),
			'mpc-clearvibe-wp/for-woo-update-gateway-settings' => self::update_gateway_settings_ability(),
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
		// Block sensitive keys from being overwritten via MCP. Use the same
		// substring matching as get_settings redaction (key/secret/token/password)
		// plus the explicit sensitive_gateway_keys() list, so credentials that
		// are hidden on read cannot be written via MCP.
		$sensitive = self::sensitive_gateway_keys();
		$blocked   = array();
		foreach ( $settings as $key => $value ) {
			$lower = strtolower( (string) $key );
			$is_sensitive = in_array( $lower, $sensitive, true )
				|| false !== stripos( $lower, 'key' )
				|| false !== stripos( $lower, 'secret' )
				|| false !== stripos( $lower, 'token' )
				|| false !== stripos( $lower, 'password' );
			if ( $is_sensitive ) {
				$blocked[] = $key;
				continue;
			}
			// Sanitize values — strings via sanitize_text_field, arrays/objects passthrough.
			$current[ $key ] = is_string( $value ) ? sanitize_text_field( $value ) : $value;
		}
		update_option( $option_key, $current );
		return array(
			'success' => true,
			'group'   => $group,
			'blocked' => $blocked,
			'message' => __( 'Settings updated.', 'mpc-clearvibe-wp-for-woo' ),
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

}
