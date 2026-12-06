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
			'meta_query' => array(
				array(
					'key'   => '_ec_invoice_status',
					'value' => 'open',
				),
			), // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		if ( $user_id ) {
			$args['customer_id'] = $user_id;
		}
		return wc_get_orders( $args );
	}

	public static function outstanding( int $user_id ): float {
		return array_sum( array_map( static fn( \WC_Order $o ) => (float) $o->get_total(), self::open_invoices( $user_id ) ) );
	}

	public static function overdue_count( int $user_id ): int {
		$today = wp_date( 'Y-m-d' );
		return count( array_filter( self::open_invoices( $user_id ), static fn( \WC_Order $o ) => (string) $o->get_meta( '_ec_invoice_due' ) < $today ) );
	}

	/** Weekday mornings: polite reminder 3 days before due, firmer once overdue (weekly). */
	public function remind(): void {
		$today = new \DateTimeImmutable( 'today', wp_timezone() );
		foreach ( self::open_invoices() as $order ) {
			$due  = new \DateTimeImmutable( (string) $order->get_meta( '_ec_invoice_due' ), wp_timezone() );
			$days = (int) $today->diff( $due )->format( '%r%a' );
			if ( 3 === $days || ( $days < 0 && 0 === abs( $days ) % 7 ) ) {
				$m = WC()->mailer();
				/* translators: 1: order number 2: date */
				$s = $days > 0 ? sprintf( __( 'Invoice #%1$s is due %2$s', 'ember-core' ), $order->get_order_number(), wp_date( 'M j', $due->getTimestamp() ) ) : sprintf( __( 'Invoice #%1$s is past due', 'ember-core' ), $order->get_order_number() );
				$m->send( $order->get_billing_email(), $s, $m->wrap_message( $s, '<p>' . esc_html( sprintf( /* translators: %s: amount */ __( 'Amount due: %s. Reply to this email for ACH details or a copy of the invoice.', 'ember-core' ), wp_strip_all_tags( wc_price( (float) $order->get_total() ) ) ) ) . '</p>' ), array( 'Content-Type: text/html; charset=UTF-8' ) );
				$order->add_order_note( 'Invoice reminder sent.' );
			}
		}
	}

	public function action( array $actions, $order ): array {
		if ( $order instanceof \WC_Order && 'open' === $order->get_meta( '_ec_invoice_status' ) ) {
			$actions['ec_mark_invoice_paid'] = __( 'Mark invoice paid', 'ember-core' );
		}
		return $actions;
	}

	public function mark_paid( \WC_Order $order ): void {
		$order->update_meta_data( '_ec_invoice_status', 'paid' );
		$order->update_meta_data( '_ec_invoice_paid_at', wp_date( 'Y-m-d' ) );
		$order->add_order_note( sprintf( 'Invoice marked paid by %s.', wp_get_current_user()->display_name ) );
		$order->save();
	}

	public function panel( \WC_Order $order ): void {
		$status = (string) $order->get_meta( '_ec_invoice_status' );
		if ( ! $status ) {
			return;
		}
		$due     = (string) $order->get_meta( '_ec_invoice_due' );
		$overdue = 'open' === $status && $due < wp_date( 'Y-m-d' );
		printf(
			'<p><strong>%s</strong> %s · %s %s%s</p>',
			esc_html__( 'Invoice:', 'ember-core' ),
			esc_html( strtoupper( $status ) ),
			esc_html__( 'due', 'ember-core' ),
			esc_html( $due ),
			$overdue ? ' <span style="color:#b32d2e;font-weight:700">' . esc_html__( 'OVERDUE', 'ember-core' ) . '</span>' : ''
		);
		if ( $order->get_meta( '_ec_po_number' ) ) {
			echo '<p><strong>PO:</strong> ' . esc_html( (string) $order->get_meta( '_ec_po_number' ) ) . '</p>';
		}
	}

	/** @param \WC_Order $order */
	public function email( $order, bool $sent_to_admin, bool $plain ): void {
		if ( ! $order instanceof \WC_Order || 'open' !== $order->get_meta( '_ec_invoice_status' ) ) {
			return;
		}
		/* translators: %s: date */
		$t = sprintf( __( 'Payment due by %s (Net terms).', 'ember-core' ), wp_date( 'F j, Y', strtotime( (string) $order->get_meta( '_ec_invoice_due' ) ) ) );
		echo $plain ? esc_html( $t ) . "\n" : '<p><strong>' . esc_html( $t ) . '</strong></p>';
	}
}
