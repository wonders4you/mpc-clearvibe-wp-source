<?php
/**
 * WooCommerce order abilities.
 *
 * @package MPC_ClearVibe_WP_For_Woo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Orders, refunds, notes, items, meta, addresses, and order-email abilities.
 */
class MPC_ClearVibe_WP_Woo_Orders extends MPC_ClearVibe_WP_For_Woo {



	/**
	 * Ability definitions for this domain.
	 *
	 * @return array<string, array>
	 */
	public static function abilities(): array {
		return array(
			// Orders.
			'mpc-clearvibe-wp/for-woo-list-orders'          => self::list_orders_ability(),
			'mpc-clearvibe-wp/for-woo-get-order'            => self::get_order_ability(),
			'mpc-clearvibe-wp/for-woo-update-order-status'  => self::update_order_status_ability(),
			'mpc-clearvibe-wp/for-woo-list-refunds'         => self::list_refunds_ability(),
			'mpc-clearvibe-wp/for-woo-create-refund'        => self::create_refund_ability(),
			// Order notes.
			'mpc-clearvibe-wp/for-woo-list-order-notes'     => self::list_order_notes_ability(),
			'mpc-clearvibe-wp/for-woo-create-order-note'    => self::create_order_note_ability(),
			'mpc-clearvibe-wp/for-woo-delete-order-note'    => self::delete_order_note_ability(),
			// Order actions.
			'mpc-clearvibe-wp/for-woo-trash-order'        => self::trash_order_ability(),
			'mpc-clearvibe-wp/for-woo-restore-order'      => self::restore_order_ability(),
			'mpc-clearvibe-wp/for-woo-delete-order'       => self::delete_order_ability(),
			// Order items.
			'mpc-clearvibe-wp/for-woo-list-order-items'   => self::list_order_items_ability(),
			'mpc-clearvibe-wp/for-woo-add-order-item'     => self::add_order_item_ability(),
			'mpc-clearvibe-wp/for-woo-remove-order-item'  => self::remove_order_item_ability(),
			// Order meta.
			'mpc-clearvibe-wp/for-woo-get-order-meta'     => self::get_order_meta_ability(),
			'mpc-clearvibe-wp/for-woo-update-order-meta'  => self::update_order_meta_ability(),
			'mpc-clearvibe-wp/for-woo-delete-order-meta'  => self::delete_order_meta_ability(),
			// Order emails.
			'mpc-clearvibe-wp/for-woo-resend-order-email'    => self::resend_order_email_ability(),
			// Customer addresses.
			'mpc-clearvibe-wp/for-woo-update-billing-address'  => self::update_billing_address_ability(),
			'mpc-clearvibe-wp/for-woo-update-shipping-address' => self::update_shipping_address_ability(),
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
	 *
	 * Verifies the note belongs to the authorized order before deleting —
	 * without this, a user with edit_shop_order on order A could delete a
	 * note from order B by passing order_id=A, note_id=B_note.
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
		// Verify the note belongs to this order — prevents IDOR across orders.
		$note = get_comment( $note_id );
		if ( ! $note || (int) $note->comment_post_ID !== (int) $order->get_id() ) {
			return new \WP_Error( 'mpc_clearvibe_wp_woo_not_found', __( 'Note not found for this order.', 'mpc-clearvibe-wp-for-woo' ) );
		}
		wc_delete_order_note( $note_id );
		return array(
			'success' => true,
			'id'      => $note_id,
			'message' => __( 'Order note deleted.', 'mpc-clearvibe-wp-for-woo' ),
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
