<?php
/**
 * Structured coffee data (`_ec_coffee` product meta) — validated value object (pure, unit tested).
 *
 * @package Ember\Core
 */

namespace Ember\Core\Catalog;

final class CoffeeProfile {

	public const ROAST_LABELS = array( 1 => 'Light', 2 => 'Light-medium', 3 => 'Medium', 4 => 'Medium-dark', 5 => 'Dark' );

	/** @param list<string> $notes */
	public function __construct(
		public readonly string $origin,
		public readonly string $region,
		public readonly string $process,
		public readonly int $roast,
		public readonly int $altitude_m,
		public readonly array $notes
	) {
		if ( '' === trim( $origin ) || $roast < 1 || $roast > 5 || $altitude_m < 0 || $altitude_m > 3000 ) {
			throw new \InvalidArgumentException( 'Invalid coffee profile.' );
		}
		if ( count( $notes ) > 5 ) {
			throw new \InvalidArgumentException( 'At most 5 tasting notes.' );
		}
	}

	public static function from_array( mixed $d ): ?self {
		if ( ! is_array( $d ) ) {
			return null;
		}
		try {
			return new self(
				(string) ( $d['origin'] ?? '' ),
				(string) ( $d['region'] ?? '' ),
				(string) ( $d['process'] ?? '' ),
				(int) ( $d['roast'] ?? 0 ),
				(int) ( $d['altitude_m'] ?? 0 ),
				array_values( array_filter( array_map( 'strval', (array) ( $d['notes'] ?? array() ) ), 'strlen' ) )
			);
		} catch ( \InvalidArgumentException ) {
			return null;
		}
	}

