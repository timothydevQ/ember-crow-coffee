<?php
/**
 * Subscription date math (pure, unit tested).
 *
 * Renewals land on roast days, so a subscriber's coffee is always roasted for their order —
 * never pulled from shelf stock. Skips and pauses keep the same weekly rhythm.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

use Ember\Core\Roasting\RoastSchedule;

final class RenewalSchedule {

	/** @param list<int> $allowed_weeks */
	public function __construct(
		private RoastSchedule $roasts,
		private array $allowed_weeks = array( 1, 2, 3, 4 )
	) {}

	public function validate_interval( int $weeks ): int {
		if ( ! in_array( $weeks, $this->allowed_weeks, true ) ) {
			throw new \InvalidArgumentException( "Unsupported interval: {$weeks} weeks." );
		}
		return $weeks;
	}

