<?php
/**
 * WooCommerce customer abilities.
 *
 * @package MPC_ClearVibe_WP_For_Woo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Customer abilities (personal data category).
 */
class MPC_ClearVibe_WP_Woo_Customers extends MPC_ClearVibe_WP_For_Woo {



	/**
	 * Ability definitions for this domain.
	 *
	 * @return array<string, array>
	 */
	public static function abilities(): array {
		return array(
			// Customers.
			'mpc-clearvibe-wp/for-woo-list-customers'       => self::list_customers_ability(),
			'mpc-clearvibe-wp/for-woo-get-customer'        => self::get_customer_ability(),
			'mpc-clearvibe-wp/for-woo-create-customer'     => self::create_customer_ability(),
			'mpc-clearvibe-wp/for-woo-update-customer'     => self::update_customer_ability(),
			'mpc-clearvibe-wp/for-woo-delete-customer'      => self::delete_customer_ability(),
			'mpc-clearvibe-wp/for-woo-customer-orders'      => self::customer_orders_ability(),
			// Customer downloads.
			'mpc-clearvibe-wp/for-woo-list-customer-downloads' => self::list_customer_downloads_ability(),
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

}
