<?php
/**
 * Read-only MCP tools, so ChatGPT can look up details after an event
 * ("an order arrived" -> get_order for the full picture).
 *
 * @package NextialOrderEvents
 */

defined( 'ABSPATH' ) || exit;

class Nextial_OE_Tools {

	public static function definitions() {
		$tools = array(
			array(
				'name'        => 'get_order',
				'title'       => 'Get order',
				'description' => 'Get one WooCommerce order: status, totals, line items, customer name, billing e-mail and shipping city.',
				'inputSchema' => array(
					'type'                 => 'object',
					'properties'           => array(
						'order_id' => array(
							'type'        => 'integer',
							'description' => 'The order ID (not the displayed order number if a numbering plugin is used).',
						),
					),
					'required'             => array( 'order_id' ),
					'additionalProperties' => false,
				),
				'annotations' => array( 'readOnlyHint' => true ),
			),
			array(
				'name'        => 'list_recent_orders',
				'title'       => 'List recent orders',
				'description' => 'List the most recent WooCommerce orders, newest first, optionally filtered by status. For "what is new since last time" (e.g. a scheduled task that runs every hour): pass since (orders created after it) and/or updated_since (orders changed after it, e.g. new status), then store checked_at from the result and pass it as since next time. Checkouts that were started but never placed are not listed.',
				'inputSchema' => array(
					'type'                 => 'object',
					'properties'           => array(
						'since'         => array(
							'type'        => 'string',
							'description' => 'Only orders created at or after this moment. ISO 8601 date-time (e.g. 2026-11-13T09:00:00Z) or Unix timestamp.',
						),
						'updated_since' => array(
							'type'        => 'string',
							'description' => 'Only orders changed (status, payment, edits) at or after this moment. ISO 8601 date-time or Unix timestamp.',
						),
						'status'        => array(
							'type'        => 'string',
							'description' => 'Order status without the wc- prefix, e.g. processing, completed, on-hold, failed.',
						),
						'limit'         => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 20,
						),
					),
					'additionalProperties' => false,
				),
				'annotations' => array( 'readOnlyHint' => true ),
			),
			array(
				'name'        => 'list_low_stock_products',
				'title'       => 'List low-stock products',
				'description' => 'List products and variations whose stock is at or below their low-stock threshold (their own, or the store one), including out-of-stock ones. Lowest stock first.',
				'inputSchema' => array(
					'type'                 => 'object',
					'properties'           => array(
						'limit' => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 50,
						),
					),
					'additionalProperties' => false,
				),
				'annotations' => array( 'readOnlyHint' => true ),
			),
		);
		return apply_filters( 'nextial_oe_tool_definitions', $tools );
	}

	/**
	 * Run a tool. Returns [structured data] or WP_Error for tool-level errors.
	 *
	 * @param string $name Tool name.
	 * @param array  $args Arguments.
	 * @return array|WP_Error
	 */
	public static function call( $name, array $args ) {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return new WP_Error( 'nextial_oe_no_wc', 'WooCommerce is not active on this site.' );
		}
		/**
		 * Add-ons run their own (read-only) tools here: return data or WP_Error,
		 * or null to let Nextial Order Events handle the call.
		 */
		$pre = apply_filters( 'nextial_oe_tool_call', null, $name, $args );
		if ( null !== $pre ) {
			return $pre;
		}
		switch ( $name ) {
			case 'get_order':
				$order_id = isset( $args['order_id'] ) ? (int) $args['order_id'] : 0;
				$order    = $order_id ? wc_get_order( $order_id ) : null;
				if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
					return new WP_Error( 'nextial_oe_not_found', 'Order not found.' );
				}
				$data                   = Nextial_OE_Events::order_payload( $order_id );
				$data['billing_email']  = (string) $order->get_billing_email();
				$data['shipping_city']  = (string) $order->get_shipping_city();
				$data['customer_note']  = (string) $order->get_customer_note();
				return $data;

			case 'list_recent_orders':
				$checked_at = time();
				$limit      = isset( $args['limit'] ) ? max( 1, min( 20, (int) $args['limit'] ) ) : 10;
				$query      = array(
					'limit'   => $limit + 1,
					'orderby' => 'date',
					'order'   => 'DESC',
					'return'  => 'ids',
					'type'    => 'shop_order',
				);
				if ( ! empty( $args['status'] ) ) {
					$query['status'] = array( 'wc-' . sanitize_key( preg_replace( '/^wc-/', '', $args['status'] ) ) );
				} else {
					// Block-checkout drafts are carts, not orders.
					$query['status'] = array_values( array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-checkout-draft' ) ) );
				}
				foreach ( array( 'since' => 'date_created', 'updated_since' => 'date_modified' ) as $arg => $field ) {
					if ( ! isset( $args[ $arg ] ) || '' === $args[ $arg ] ) {
						continue;
					}
					$ts = self::parse_moment( $args[ $arg ] );
					if ( null === $ts ) {
						return new WP_Error( 'nextial_oe_bad_date', $arg . ' must be an ISO 8601 date-time (e.g. 2026-11-13T09:00:00Z) or a Unix timestamp.' );
					}
					$query[ $field ] = '>=' . $ts;
				}
				if ( isset( $query['date_modified'] ) && ! isset( $query['date_created'] ) ) {
					$query['orderby'] = 'modified';
				}
				$ids = wc_get_orders( $query );
				if ( isset( $query['date_created'] ) ) {
					$ids = self::add_late_placed( $ids, $query, (int) substr( $query['date_created'], 2 ) );
				}
				$has_more = count( $ids ) > $limit;
				$orders   = array();
				foreach ( array_slice( $ids, 0, $limit ) as $id ) {
					$p = Nextial_OE_Events::order_payload( $id );
					if ( $p ) {
						unset( $p['items'] );
						$placed = (int) wc_get_order( $id )->get_meta( Nextial_OE_Events::PLACED_META );
						if ( $placed ) {
							$p['placed_at'] = gmdate( DATE_ATOM, $placed );
						}
						$orders[] = $p;
					}
				}
				return array(
					'orders'     => $orders,
					'has_more'   => $has_more,
					'checked_at' => gmdate( 'Y-m-d\\TH:i:s\\Z', $checked_at ),
				);

			case 'list_low_stock_products':
				$limit     = isset( $args['limit'] ) ? max( 1, min( 50, (int) $args['limit'] ) ) : 20;
				$threshold = (int) get_option( 'woocommerce_notify_low_stock_amount', 2 );
				$ids       = self::low_stock_ids( $threshold, $limit + 1 );
				$items     = array();
				foreach ( array_slice( $ids, 0, $limit ) as $id ) {
					$product = wc_get_product( $id );
					if ( ! $product ) {
						continue;
					}
					$item                        = Nextial_OE_Events::product_payload( $id, (float) $product->get_stock_quantity() <= 0 );
					$item['low_stock_threshold'] = (int) wc_get_low_stock_amount( $product );
					$items[]                     = $item;
				}
				return array(
					'threshold' => $threshold,
					'products'  => $items,
					'has_more'  => count( $ids ) > $limit,
				);
		}
		return new WP_Error( 'nextial_oe_unknown_tool', 'Unknown tool: ' . $name );
	}

	/**
	 * Add orders placed after $since from a checkout opened before it. Older
	 * WooCommerce versions save a draft when the checkout page opens, and the
	 * order keeps that earlier date.
	 *
	 * @param int[] $ids   Orders created since then.
	 * @param array $query wc_get_orders() arguments used for them.
	 * @param int   $since Unix timestamp.
	 * @return int[] Newest first, by the moment they were placed.
	 */
	private static function add_late_placed( array $ids, array $query, $since ) {
		$query['date_created'] = '<' . $since;
		$query['meta_key']     = Nextial_OE_Events::PLACED_META; // phpcs:ignore WordPress.DB.SlowDBQuery
		$query['meta_value']   = (string) $since; // phpcs:ignore WordPress.DB.SlowDBQuery
		$query['meta_compare'] = '>=';
		$late                  = wc_get_orders( $query );
		if ( empty( $late ) ) {
			return $ids;
		}
		$when = array();
		foreach ( array_unique( array_merge( $ids, $late ) ) as $id ) {
			$order = wc_get_order( $id );
			if ( $order ) {
				$created     = $order->get_date_created();
				$placed      = (int) $order->get_meta( Nextial_OE_Events::PLACED_META );
				$when[ $id ] = $placed ? $placed : ( $created ? $created->getTimestamp() : 0 );
			}
		}
		arsort( $when );
		return array_keys( $when );
	}

	/**
	 * Published products and variations at or below their low-stock threshold:
	 * their own, else the parent's (variations), else the store one. Same rule
	 * as wc_get_low_stock_amount(), in one query so large catalogues work too.
	 *
	 * @param int $threshold Store threshold.
	 * @param int $limit     Maximum rows.
	 * @return int[] Lowest stock first.
	 */
	private static function low_stock_ids( $threshold, $limit ) {
		global $wpdb;
		// phpcs:disable WordPress.DB
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT l.product_id, l.stock_quantity
				FROM {$wpdb->prefix}wc_product_meta_lookup l
				INNER JOIN {$wpdb->posts} p ON p.ID = l.product_id
				LEFT JOIN {$wpdb->posts} parent ON parent.ID = p.post_parent
				LEFT JOIN {$wpdb->postmeta} own ON own.post_id = p.ID AND own.meta_key = '_low_stock_amount'
				LEFT JOIN {$wpdb->postmeta} up ON up.post_id = p.post_parent AND up.meta_key = '_low_stock_amount' AND p.post_type = 'product_variation'
				WHERE l.stock_quantity IS NOT NULL
				AND p.post_status = 'publish'
				AND ( p.post_type = 'product' OR ( p.post_type = 'product_variation' AND parent.post_status = 'publish' ) )
				AND l.stock_quantity <= CAST( COALESCE( NULLIF( own.meta_value, '' ), NULLIF( up.meta_value, '' ), %d ) AS SIGNED )
				ORDER BY l.stock_quantity ASC, l.product_id DESC
				LIMIT %d",
				$threshold,
				$limit
			)
		);
		// phpcs:enable WordPress.DB
		return array_map( 'intval', $ids );
	}

	/**
	 * Parse an ISO 8601 date-time or a Unix timestamp into a Unix timestamp.
	 * A date-time without a time zone is read in UTC. Returns null if invalid.
	 *
	 * @param mixed $value Input.
	 * @return int|null
	 */
	public static function parse_moment( $value ) {
		if ( is_int( $value ) || ( is_string( $value ) && preg_match( '/^\\d{9,11}$/', $value ) ) ) {
			return (int) $value;
		}
		if ( ! is_string( $value ) || ! preg_match( '/^\\d{4}-\\d{2}-\\d{2}([T ]\\d{2}:\\d{2}(:\\d{2}(\\.\\d+)?)?)?(Z|[+-]\\d{2}:?\\d{2})?$/i', trim( $value ) ) ) {
			return null;
		}
		$ymd = array_map( 'intval', explode( '-', substr( trim( $value ), 0, 10 ) ) );
		if ( ! checkdate( $ymd[1], $ymd[2], $ymd[0] ) ) {
			return null;
		}
		try {
			$dt = new DateTimeImmutable( trim( $value ), new DateTimeZone( 'UTC' ) );
		} catch ( Exception $e ) {
			return null;
		}
		return $dt->getTimestamp();
	}
}
