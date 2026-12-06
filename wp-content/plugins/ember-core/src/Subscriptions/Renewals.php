<?php
/**
 * Renewal engine (Action Scheduler, hourly) + reminders (daily).
 *
 * For each due subscription: create a renewal order at the subscriber price → try to collect
 * payment → on success, advance next_renewal to the following roast day; on failure, enter
 * dunning (retry 1/3/7 days, email a pay link each time, cancel after the last retry).
 *
 * Payment collection is pluggable through the `ember_collect_renewal_payment` filter:
 *  - Net-30 wholesale accounts are invoiced (always succeeds if credit allows).
 *  - A gateway integration that can charge a saved token returns true/false.
 *  - Default (no integration): the order is left pending and the customer gets a one-click
 *    "pay for your coffee" link — honest, PCI-safe, and works with every gateway.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

use Ember\Core\Roasting\RoastHooks;
use Ember\Core\Security\SignedLink;
use Ember\Core\Support\Installer;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class Renewals {

	public function __construct( private Settings $settings, private Repository $repo ) {}

	public function register(): void {
		add_action( Installer::RENEWAL_HOOK, array( $this, 'run' ) );
		add_action( Installer::REMINDER_HOOK, array( $this, 'send_reminders' ) );
		add_action( 'woocommerce_order_status_processing', array( $this, 'on_paid' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'on_paid' ) );
	}

	/** @return array{renewed:int,pending:int,failed:int} */
	public function run(): array {
		$now   = $this->settings->now();
		$stats = array(
			'renewed' => 0,
			'pending' => 0,
			'failed'  => 0,
		);
		// Gateways load lazily; in a cron/CLI context make sure their renewal hooks are registered.
		WC()->payment_gateways();
		foreach ( $this->repo->due( $now->format( 'Y-m-d' ), gmdate( 'Y-m-d H:i:s' ) ) as $sub ) {
			$result = $this->renew( $sub, $now );
			++$stats[ $result ];
		}
		return $stats;
	}

	/** @param array<string,mixed> $sub */
	private function renew( array $sub, \DateTimeImmutable $now ): string {
		$id      = (int) $sub['id'];
		$product = wc_get_product( (int) ( $sub['variation_id'] ?: $sub['product_id'] ) );
		$parent  = wc_get_order( (int) $sub['parent_order_id'] );
		if ( ! $product || ! $parent || ! $product->is_purchasable() ) {
			$this->repo->update( $id, array( 'status' => 'paused' ) );
			$this->repo->log( $id, 'paused', null, 'Product no longer available' );
			return 'failed';
		}

		// Claim the row first (optimistic lock) so concurrent runners never double-renew.
		$roast = $this->settings->roasts()->next_roast( $now );
		$next  = $this->settings->renewals()->after( $roast, (int) $sub['interval_weeks'] );
		if ( ! $this->repo->update( $id, array( 'next_renewal' => $next->format( 'Y-m-d' ) ), (string) $sub['status'] ) ) {
			return 'pending';
		}

		$order = wc_create_order(
			array(
				'customer_id' => (int) $sub['customer_id'],
				'created_via' => 'ember_renewal',
			)
		);
		$order->add_product(
			$product,
			(int) $sub['qty'],
			array(
				'subtotal' => $this->settings->sub_pricing()->price( (float) $product->get_price() ) * (int) $sub['qty'],
				'total'    => $this->settings->sub_pricing()->price( (float) $product->get_price() ) * (int) $sub['qty'],
			)
		);
		foreach ( $order->get_items() as $item ) {
			$item->add_meta_data( 'grind', (string) $sub['grind'], true );
			$item->add_meta_data( '_ec_sub_id', $id, true );
			$item->save();
		}
		$order->set_address( $parent->get_address( 'billing' ), 'billing' );
		$order->set_address( $parent->get_address( 'shipping' ), 'shipping' );
		$ship = new \WC_Order_Item_Shipping();
		$ship->set_method_title( __( 'Subscriber shipping (free)', 'ember-core' ) );
		$ship->set_total( 0 );
		$order->add_item( $ship );
		$order->set_payment_method( (string) $sub['payment_method'] );
		$order->update_meta_data( RoastHooks::META, $roast->format( 'Y-m-d' ) );
		$order->update_meta_data( '_ec_renewal_of', $id );
		$order->calculate_totals();
		$order->add_order_note( sprintf( 'Renewal for subscription #%d (roast %s).', $id, $roast->format( 'Y-m-d' ) ) );
		$order->save();
		$this->repo->log( $id, 'renewal_created', $order->get_id() );

		$paid = (bool) apply_filters( 'ember_collect_renewal_payment', false, $order, $sub );
		if ( $paid ) {
			$this->repo->update(
				$id,
				array(
					'status'           => 'active',
					'failures'         => 0,
					'first_failure_at' => null,
					'retry_at'         => null,
				)
			);
			$this->repo->log( $id, 'renewed', $order->get_id() );
			return 'renewed';
		}
		return $this->awaiting_payment( $sub, $order, $now );
	}

	/** @param array<string,mixed> $sub */
	private function awaiting_payment( array $sub, \WC_Order $order, \DateTimeImmutable $now ): string {
		$id       = (int) $sub['id'];
		$failures = (int) $sub['failures'] + 1;
		$first    = $sub['first_failure_at'] ? new \DateTimeImmutable( $sub['first_failure_at'] . ' UTC' ) : $now;
		$step     = $this->settings->dunning()->next( $failures, $first );

		if ( 'cancel' === $step['action'] ) {
			$order->update_status( 'cancelled', 'Subscription cancelled after unpaid renewal retries.' );
			$this->repo->update( $id, array( 'status' => 'cancelled' ) );
			$this->repo->log( $id, 'cancelled', $order->get_id(), 'Dunning exhausted' );
			$this->mail( (int) $sub['customer_id'], __( 'Your coffee subscription has been cancelled', 'ember-core' ), '<p>' . esc_html__( 'We couldn\'t collect payment for your last few deliveries, so we\'ve cancelled the subscription. You can restart it anytime from your account — we\'d love to roast for you again.', 'ember-core' ) . '</p>' );
			return 'failed';
		}

		$order->update_status( 'pending', 'Awaiting renewal payment.' );
		$this->repo->update(
			$id,
			array(
				'status'           => 'past_due',
				'failures'         => $failures,
				'first_failure_at' => $first->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
				'retry_at'         => $step['retry_at']->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
			)
		);
		$this->repo->log( $id, 'payment_pending', $order->get_id(), "Attempt {$failures}" );
		$this->mail(
			(int) $sub['customer_id'],
			__( 'Your next bag is ready to roast — confirm payment', 'ember-core' ),
			'<p>' . esc_html__( 'Your subscription coffee is scheduled to roast. Tap below to pay and we\'ll roast and ship it right away.', 'ember-core' ) . '</p><p><a style="font-weight:bold" href="' . esc_url( $order->get_checkout_payment_url() ) . '">' . esc_html__( 'Pay for this delivery →', 'ember-core' ) . '</a></p>'
		);
		return 'pending';
	}

	/** A renewal order got paid (pay link, retry, or gateway) → subscription back to active. */
	public function on_paid( int $order_id ): void {
		$order = wc_get_order( $order_id );
		$id    = $order ? (int) $order->get_meta( '_ec_renewal_of' ) : 0;
		if ( ! $id ) {
			return;
		}
		$sub = $this->repo->find( $id );
		if ( $sub && 'past_due' === $sub['status'] ) {
			$this->repo->update(
				$id,
				array(
					'status'           => 'active',
					'failures'         => 0,
					'first_failure_at' => null,
					'retry_at'         => null,
				),
				'past_due'
			);
			$this->repo->log( $id, 'renewed', $order_id, 'Paid after reminder' );
		}
	}

	/** "Roasting in 3 days" emails with one-click, signed skip/pause links. */
	public function send_reminders(): int {
		$days  = (int) $this->settings->get( 'renewal_reminder_days' );
		$date  = $this->settings->now()->modify( "+{$days} days" )->format( 'Y-m-d' );
		$links = new SignedLink( defined( 'EMBER_LINK_SECRET' ) ? (string) EMBER_LINK_SECRET : wp_salt( 'ember_links' ) );
		$sent  = 0;
		foreach ( $this->repo->renewing_on( $date ) as $sub ) {
			$exp     = strtotime( $date . ' 00:00:00' ) ?: time() + DAY_IN_SECONDS;
			$version = (int) $sub['link_version'];
			$skip    = add_query_arg( 'ec_link', $links->make( (int) $sub['id'], 'skip', $exp, $version ), home_url( '/' ) );
			$pause   = add_query_arg( 'ec_link', $links->make( (int) $sub['id'], 'pause4', $exp, $version ), home_url( '/' ) );
			$product = wc_get_product( (int) $sub['product_id'] );
			$body    = '<p>' . esc_html( sprintf( /* translators: 1: coffee 2: date */ __( 'We\'re roasting your %1$s on %2$s.', 'ember-core' ), $product ? $product->get_name() : 'coffee', wp_date( 'l, M j', strtotime( $date ) ) ) ) . '</p>'
				. '<p>' . esc_html__( 'Still have plenty? No problem:', 'ember-core' ) . '</p>'
				. '<p><a href="' . esc_url( $skip ) . '">' . esc_html__( 'Skip this delivery', 'ember-core' ) . '</a> · <a href="' . esc_url( $pause ) . '">' . esc_html__( 'Pause 4 weeks', 'ember-core' ) . '</a> · <a href="' . esc_url( wc_get_account_endpoint_url( 'coffee-subscriptions' ) ) . '">' . esc_html__( 'Change grind or frequency', 'ember-core' ) . '</a></p>';
			$this->mail( (int) $sub['customer_id'], __( 'Your coffee roasts soon ☕', 'ember-core' ), $body );
			$this->repo->log( (int) $sub['id'], 'reminder_sent' );
			++$sent;
		}
		return $sent;
	}

	private function mail( int $customer_id, string $subject, string $html ): void {
		$user = get_userdata( $customer_id );
		if ( $user ) {
			$m = WC()->mailer();
			$m->send( $user->user_email, $subject, $m->wrap_message( $subject, $html ), array( 'Content-Type: text/html; charset=UTF-8' ) );
		}
	}
}
