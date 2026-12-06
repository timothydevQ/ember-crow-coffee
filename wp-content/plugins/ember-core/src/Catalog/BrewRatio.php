<?php
/**
 * Brew ratios (pure, unit tested). Shared by the brew-calculator widget (via JSON) and the
 * "how many cups is this bag?" line on product pages.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Catalog;

final class BrewRatio {

	/** method => [label, water:coffee ratio, grams per typical serving] */
	public const METHODS = array(
		'pour_over'    => array( 'Pour over', 16.0, 22 ),
		'drip'         => array( 'Drip machine', 16.5, 20 ),
		'french_press' => array( 'French press', 15.0, 30 ),
		'aeropress'    => array( 'AeroPress', 14.0, 16 ),
		'moka'         => array( 'Moka pot', 10.0, 18 ),
		'espresso'     => array( 'Espresso', 2.0, 18 ),
	);

	private static function method( string $m ): array {
		if ( ! isset( self::METHODS[ $m ] ) ) {
			throw new \InvalidArgumentException( "Unknown method {$m}" ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- pure domain class (no WordPress in unit tests); message is never rendered as HTML.
		}
		return self::METHODS[ $m ];
	}

	public static function water_for( float $coffee_g, string $method ): int {
		return (int) round( $coffee_g * self::method( $method )[1] );
	}

	public static function coffee_for( float $water_g, string $method ): float {
		return round( $water_g / self::method( $method )[1], 1 );
	}

	/** Servings from a bag, rounded down — never over-promise. */
	public static function servings_per_bag( float $bag_oz, string $method ): int {
		return (int) floor( $bag_oz * 28.3495 / self::method( $method )[2] );
	}

	/** @return array<string,array{label:string,ratio:float,dose:int}> For the JS calculator. */
	public static function to_json_config(): array {
		$out = array();
		foreach ( self::METHODS as $k => [ $label, $ratio, $dose ] ) {
			$out[ $k ] = array(
				'label' => $label,
				'ratio' => $ratio,
				'dose'  => $dose,
			);
		}
		return $out;
	}
}
