<?php
/**
 * Parcel pricing by weight tier (pure, unit tested). Coffee is dense and small, so carriers'
 * weight breaks matter more than dimensions: one 12 oz bag, two bags, a 5 lb café pack…
 *
 * @package Ember\Core
 */

namespace Ember\Core\Shipping;

final class WeightTiers {

	public const PACKAGING_OZ = 3.0; // mailer + valve-bag overhead per shipment

	/** max oz (inclusive, after packaging) => price */
	private const TIERS       = array(
		16 => 5.95,
		32 => 7.95,
		64 => 10.95,
		96 => 13.95,
	);
	private const PER_LB_OVER = 1.35;

	/**
	 * @return array{oz:float,price:float,tier:string}
	 */
	public static function quote( float $contents_oz ): array {
		$oz = max( 0.0, $contents_oz ) + self::PACKAGING_OZ;
		foreach ( self::TIERS as $max => $price ) {
			if ( $oz <= $max ) {
				return array(
					'oz'    => $oz,
					'price' => $price,
					'tier'  => "up to {$max} oz",
				);
			}
		}
		$max_tier = array_key_last( self::TIERS );
		$extra_lb = (int) ceil( ( $oz - $max_tier ) / 16 );
		return array(
			'oz'    => $oz,
			'price' => round( self::TIERS[ $max_tier ] + $extra_lb * self::PER_LB_OVER, 2 ),
			'tier'  => 'heavy',
		);
	}

	/** Free shipping for subscriptions, or retail orders over the threshold. */
	public static function is_free( float $subtotal, float $threshold, bool $has_subscription ): bool {
		return $has_subscription || ( $threshold > 0 && $subtotal + 1e-9 >= $threshold );
	}
}
