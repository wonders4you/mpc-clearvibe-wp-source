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
class MPC_ClearVibe_WP_For_Woo {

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
		return array_merge(
			MPC_ClearVibe_WP_Woo_Products::abilities(),
			MPC_ClearVibe_WP_Woo_Orders::abilities(),
			MPC_ClearVibe_WP_Woo_Customers::abilities(),
			MPC_ClearVibe_WP_Woo_Store::abilities()
		);
	}

	/**
	 * Common meta.
	 *
	 * @param bool $readonly    Read-only flag.
	 * @param bool $destructive Destructive flag.
	 * @return array
	 */
	protected static function meta( bool $readonly = false, bool $destructive = false, bool $idempotent = false ): array {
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
	 * Apply create/update fields on a product.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $input   Input data.
	 * @return void
	 */
	protected static function apply_product_fields( WC_Product $product, array $input ): void {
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
	protected static function format_product( WC_Product $product, bool $full = false ): array {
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
	protected static function format_order( WC_Order $order, bool $full = false ): array {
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

	/**
	 * Format a customer for MCP output.
	 *
	 * @param WC_Customer $customer Customer.
	 * @param bool        $full     Include billing details.
	 * @return array<string, mixed>
	 */
	protected static function format_customer( WC_Customer $customer, bool $full = false ): array {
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

	/**
	 * Format a variation for MCP output.
	 *
	 * @param WC_Product_Variation $variation Variation.
	 * @param bool                 $full      Include attributes.
	 * @return array<string, mixed>
	 */
	protected static function format_variation( WC_Product_Variation $variation, bool $full = false ): array {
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

	// ─── Execute methods: batch 4 ─────────────────────────

	/**
	 * Sensitive gateway setting keys that must never be exposed or written via MCP.
	 *
	 * @return string[]
	 */
	protected static function sensitive_gateway_keys(): array {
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

}
