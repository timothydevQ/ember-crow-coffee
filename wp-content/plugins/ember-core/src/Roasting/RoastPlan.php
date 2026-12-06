<?php
/**
 * Production planning for a roast day (pure, unit tested).
 *
 * Turns order lines into "how much of each coffee to roast" — in roasted grams, in green
 * (raw) grams accounting for moisture loss during roasting, and in roaster batches.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Roasting;

final class RoastPlan {

	public const GRAMS_PER_OZ = 28.3495;

	/**
	 * @param float $roast_loss  Fraction of green weight lost in roasting (~15% for medium).
	 * @param int   $batch_grams Green capacity of one roaster batch.
	 * @param float $buffer      Extra roasted for café use / cupping / spillage.
	 */
	public function __construct(
		private float $roast_loss = 0.15,
		private int $batch_grams = 5000,
		private float $buffer = 0.03
	) {
		if ( $roast_loss <= 0 || $roast_loss >= 0.5 || $batch_grams <= 0 ) {
			throw new \InvalidArgumentException( 'Unrealistic roast parameters.' );
		}
	}

	/**
	 * @param list<array{coffee:string,bag_oz:float,qty:int,grind:string}> $lines
	 * @return array<string,array{bags:int,roasted_g:int,green_g:int,batches:int,grinds:array<string,int>}>
	 */
	public function aggregate( array $lines ): array {
		$plan = array();
		foreach ( $lines as $l ) {
			$c                          = $l['coffee'];
			$plan[ $c ]               ??= array(
				'bags'      => 0,
				'roasted_g' => 0.0,
				'grinds'    => array(),
			);
			$plan[ $c ]['bags']        += $l['qty'];
			$plan[ $c ]['roasted_g']   += $l['qty'] * $l['bag_oz'] * self::GRAMS_PER_OZ;
			$g                          = $l['grind'] ?: 'Whole bean';
			$plan[ $c ]['grinds'][ $g ] = ( $plan[ $c ]['grinds'][ $g ] ?? 0 ) + $l['qty'];
		}
		foreach ( $plan as $c => $p ) {
			$roasted    = $p['roasted_g'] * ( 1 + $this->buffer );
			$green      = $roasted / ( 1 - $this->roast_loss );
			$plan[ $c ] = array(
				'bags'      => $p['bags'],
				'roasted_g' => (int) ceil( $roasted ),
				'green_g'   => (int) ceil( $green ),
				'batches'   => (int) ceil( $green / $this->batch_grams ),
				'grinds'    => $p['grinds'],
			);
		}
		ksort( $plan );
		return $plan;
	}
}
