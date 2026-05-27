<?php
/**
 * Subscribe & save pricing (pure, unit tested).
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

final class Pricing {

	public function __construct( private float $discount_pct ) {
		if ( $discount_pct < 0 || $discount_pct >= 50 ) {
			throw new \InvalidArgumentException( 'Subscription discount must be 0–49%.' );
		}
	}

	public function price( float $retail ): float {
		return round( $retail * ( 1 - $this->discount_pct / 100 ), 2 );
	}

	/** Yearly saving vs one-time purchases — the number that sells a subscription. */
	public function yearly_saving( float $retail, int $every_weeks, float $shipping_per_order = 0.0 ): float {
		$orders = (int) floor( 52 / max( 1, $every_weeks ) );
		return round( $orders * ( ( $retail - $this->price( $retail ) ) + $shipping_per_order ), 2 );
	}
}
