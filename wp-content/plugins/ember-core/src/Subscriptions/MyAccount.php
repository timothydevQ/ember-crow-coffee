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

