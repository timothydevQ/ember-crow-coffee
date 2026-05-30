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

	/**
	 * @return array{pct:float,meets_minimum:bool,short_lb:float,next_lb:?float,next_pct:?float}
	 */
	public function for_pounds( float $lb ): array {
		$pct  = 0.0;
		$next = null;
		foreach ( $this->tiers as $min => $tier_pct ) {
			if ( $lb >= $min ) {
				$pct = $tier_pct;
			} elseif ( null === $next ) {
				$next = array( (float) $min, $tier_pct );
			}
		}
		return array(
			'pct'           => $pct,
			'meets_minimum' => $lb + 1e-9 >= $this->min_lb,
			'short_lb'      => max( 0.0, round( $this->min_lb - $lb, 2 ) ),
			'next_lb'       => $next ? round( $next[0] - $lb, 2 ) : null,
			'next_pct'      => $next[1] ?? null,
		);
	}

	public function unit_price( float $retail, float $pct ): float {
		return round( $retail * ( 1 - $pct / 100 ), 2 );
	}
}
