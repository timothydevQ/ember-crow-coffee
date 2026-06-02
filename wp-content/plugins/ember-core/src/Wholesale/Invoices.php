<?php
/**
 * Net-terms invoice tracking on orders (HPOS-safe meta) + reminders + "mark paid" in wp-admin.
 *
 *   _ec_invoice_status  open | paid
 *   _ec_invoice_due     Y-m-d
 *   _ec_po_number       customer PO
 *
 * @package Ember\Core
 */

namespace Ember\Core\Wholesale;

use Ember\Core\Support\Installer;

defined( 'ABSPATH' ) || exit;

final class Invoices {

	public function register(): void {
		add_action( Installer::INVOICE_HOOK, array( $this, 'remind' ) );
		add_filter( 'woocommerce_order_actions', array( $this, 'action' ), 10, 2 );
		add_action( 'woocommerce_order_action_ec_mark_invoice_paid', array( $this, 'mark_paid' ) );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'panel' ) );
		add_action( 'woocommerce_email_after_order_table', array( $this, 'email' ), 10, 3 );
	}

	public static function open( \WC_Order $order, int $terms_days, string $po = '' ): void {
		$due = CreditPolicy::due_date( new \DateTimeImmutable( 'now', wp_timezone() ), $terms_days );
		$order->update_meta_data( '_ec_invoice_status', 'open' );
		$order->update_meta_data( '_ec_invoice_due', $due->format( 'Y-m-d' ) );
		if ( $po ) {
			$order->update_meta_data( '_ec_po_number', $po );
		}
		$order->save();
	}

	/** @return list<\WC_Order> */
	private static function open_invoices( int $user_id = 0 ): array {
		$args = array(
			'limit'      => -1,
			'status'     => array( 'processing', 'completed', 'on-hold' ),
			'meta_query' => array( array( 'key' => '_ec_invoice_status', 'value' => 'open' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		if ( $user_id ) {
			$args['customer_id'] = $user_id;
		}
		return wc_get_orders( $args );
	}

