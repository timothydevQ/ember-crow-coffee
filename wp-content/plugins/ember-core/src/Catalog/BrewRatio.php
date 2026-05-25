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
			throw new \InvalidArgumentException( "Unknown method {$m}" );
		}
		return self::METHODS[ $m ];
	}

