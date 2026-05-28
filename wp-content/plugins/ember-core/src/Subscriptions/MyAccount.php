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
		if ( ! $sub || (int) $sub['customer_id'] !== get_current_user_id() ) {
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
				$this->repo->update( $id, array( 'status' => 'paused', 'next_renewal' => $new->format( 'Y-m-d' ) ) );
				$this->repo->log( $id, 'paused', null, 'until ' . $new->format( 'Y-m-d' ), 'customer' );
