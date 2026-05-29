<?php
/**
 * Wholesale volume pricing (pure, unit tested).
 *
 * Discount off retail depends on the total pounds of coffee in the order (all coffees combined,
 * so a café can mix espresso and decaf). Orders below the minimum can't check out as wholesale.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Wholesale;

final class TierPricing {

	/** @var array<int,float> min_lb => percent off, ascending */
	private array $tiers;

	/** @param array<int|string,int|float> $tiers */
	public function __construct( array $tiers, private float $min_lb = 5.0 ) {
		$clean = array();
		foreach ( $tiers as $lb => $pct ) {
			if ( (float) $pct > 0 && (float) $pct < 90 && (int) $lb >= 0 ) {
				$clean[ (int) $lb ] = (float) $pct;
			}
		}
		ksort( $clean );
		$this->tiers = $clean;
	}

	public static function oz_to_lb( float $oz ): float {
		return $oz / 16;
	}

