<?php
/**
 * Roast-to-order calendar (pure, unit tested).
 *
 * Coffee is roasted on fixed roast days (default Mon + Thu) and ships the same afternoon.
 * An order makes a roast if it's placed before the cutoff hour on the day *before* that roast
 * (the roaster weighs green coffee the night before). Freshness is described honestly:
 * beans need a few days to de-gas, peak for a few weeks, then fade.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Roasting;

final class RoastSchedule {

	/**
	 * @param list<int>    $roast_days  ISO weekdays (1 = Mon … 7 = Sun).
	 * @param int          $cutoff_hour Hour on the day before a roast after which orders miss it.
	 * @param list<string> $closed      Y-m-d dates the roastery is closed.
	 */
	public function __construct(
		private array $roast_days = array( 1, 4 ),
		private int $cutoff_hour = 20,
		private array $closed = array()
	) {
		if ( array() === $roast_days || array_diff( $roast_days, range( 1, 7 ) ) ) {
			throw new \InvalidArgumentException( 'Roast days must be ISO weekdays 1–7.' );
		}
	}

	public function is_roast_day( \DateTimeImmutable $d ): bool {
		return in_array( (int) $d->format( 'N' ), $this->roast_days, true ) && ! in_array( $d->format( 'Y-m-d' ), $this->closed, true );
	}

