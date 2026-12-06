<?php
/**
 * My Account → Coffee subscriptions: skip, pause, change grind/frequency, cancel.
 * Self-service is the #1 retention feature: people cancel when they can't easily skip.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class MyAccount {

	public const ENDPOINT = 'coffee-subscriptions';
	private const GRINDS  = array( 'Whole bean', 'Drip', 'Pour over', 'French press', 'Espresso' );

	public function __construct( private Settings $settings, private Repository $repo ) {}

	public function register(): void {
		add_action( 'init', static fn() => add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES ) );
		add_filter( 'query_vars', static fn( array $v ) => array_merge( $v, array( self::ENDPOINT ) ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'menu' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( $this, 'render' ) );
		add_action( 'template_redirect', array( $this, 'handle' ) );
	}

	public function menu( array $items ): array {
		$out = array();
		foreach ( $items as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'orders' === $k ) {
				$out[ self::ENDPOINT ] = __( 'Coffee subscriptions', 'ember-core' );
			}
		}
		return $out;
	}

	public function handle(): void {
		if ( empty( $_POST['ec_sub_action'] ) || ! is_user_logged_in() ) {
			return;
		}
		check_admin_referer( 'ec_sub_manage' );
		$id  = absint( $_POST['ec_sub_id'] ?? 0 );
		$sub = $this->repo->find( $id );
		if ( ! $sub || get_current_user_id() !== (int) $sub['customer_id'] ) {
			wc_add_notice( __( 'Subscription not found.', 'ember-core' ), 'error' );
			return;
		}
		$s     = $this->settings;
		$next  = new \DateTimeImmutable( $sub['next_renewal'], wp_timezone() );
		$weeks = (int) $sub['interval_weeks'];

		switch ( sanitize_key( wp_unslash( $_POST['ec_sub_action'] ) ) ) {
			case 'skip':
				$new = $s->renewals()->after( $next, $weeks );
				$this->repo->update( $id, array( 'next_renewal' => $new->format( 'Y-m-d' ) ), 'active' );
				$this->repo->log( $id, 'skipped', null, 'to ' . $new->format( 'Y-m-d' ), 'customer' );
				/* translators: %s: date */
				wc_add_notice( sprintf( __( 'Skipped. Your next roast is %s.', 'ember-core' ), wp_date( 'M j', $new->getTimestamp() ) ) );
				break;
			case 'pause':
				$new = $s->renewals()->pause( $next, $s->now(), 4 );
				$this->repo->update(
					$id,
					array(
						'status'       => 'paused',
						'next_renewal' => $new->format( 'Y-m-d' ),
					)
				);
				$this->repo->log( $id, 'paused', null, 'until ' . $new->format( 'Y-m-d' ), 'customer' );
				wc_add_notice( __( 'Paused for 4 weeks. Resume anytime.', 'ember-core' ) );
				break;
			case 'resume':
				$new = $s->roasts()->next_roast( $s->now() );
				$this->repo->update(
					$id,
					array(
						'status'       => 'active',
						'next_renewal' => max( $new, $next )->format( 'Y-m-d' ),
					),
					'paused'
				);
				$this->repo->log( $id, 'resumed', null, '', 'customer' );
				wc_add_notice( __( 'Welcome back! Your subscription is active again.', 'ember-core' ) );
				break;
			case 'update':
				$grind = sanitize_text_field( wp_unslash( $_POST['ec_grind'] ?? '' ) );
				$w     = absint( $_POST['ec_weeks'] ?? 0 );
				if ( in_array( $grind, self::GRINDS, true ) && in_array( $w, $s->ints( 'subscription_intervals' ), true ) ) {
					$this->repo->update(
						$id,
						array(
							'grind'          => $grind,
							'interval_weeks' => $w,
						)
					);
					$this->repo->log( $id, 'updated', null, "{$grind}, every {$w}w", 'customer' );
					wc_add_notice( __( 'Subscription updated.', 'ember-core' ) );
				}
				break;
			case 'cancel':
				// Revoke outstanding email links too.
				$this->repo->update(
					$id,
					array(
						'status'       => 'cancelled',
						'link_version' => (int) $sub['link_version'] + 1,
					)
				);
				$this->repo->log( $id, 'cancelled', null, sanitize_text_field( wp_unslash( $_POST['ec_reason'] ?? '' ) ), 'customer' );
				wc_add_notice( __( 'Cancelled. Thanks for drinking with us — come back anytime.', 'ember-core' ) );
				break;
		}
		wp_safe_redirect( wc_get_account_endpoint_url( self::ENDPOINT ) );
		exit;
	}

	public function render(): void {
		$subs = $this->repo->for_customer( get_current_user_id() );
		if ( ! $subs ) {
			echo '<p>' . esc_html__( 'No coffee subscriptions yet. Look for "Subscribe & save" on any coffee.', 'ember-core' ) . '</p>';
			return;
		}
		foreach ( $subs as $sub ) {
			$product = wc_get_product( (int) ( $sub['variation_id'] ?: $sub['product_id'] ) );
			include EMBER_DIR . 'templates/myaccount-subscription.php';
		}
	}

	/** @return list<string> */
	public static function grinds(): array {
		return self::GRINDS;
	}
}
