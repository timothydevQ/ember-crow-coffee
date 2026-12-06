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

	/** The roast an order placed at $now will be part of. */
	public function next_roast( \DateTimeImmutable $now ): \DateTimeImmutable {
		// Earliest roast is tomorrow if we're before tonight's cutoff, otherwise the day after.
		$day = $now->setTime( 0, 0 )->modify( (int) $now->format( 'G' ) < $this->cutoff_hour ? '+1 day' : '+2 days' );
		for ( $i = 0; $i < 30; $i++ ) {
			if ( $this->is_roast_day( $day ) ) {
				return $day;
			}
			$day = $day->modify( '+1 day' );
		}
		throw new \RuntimeException( 'No roast day in the next 30 days — check roast_days / closed dates.' );
	}

	/** Absolute deadline to make the next roast (for a countdown). */
	public function cutoff_for( \DateTimeImmutable $roast_day ): \DateTimeImmutable {
		return $roast_day->modify( '-1 day' )->setTime( $this->cutoff_hour, 0 );
	}

	/** First roast on or after a given date (used to align subscription renewals). */
	public function roast_on_or_after( \DateTimeImmutable $date ): \DateTimeImmutable {
		$day = $date->setTime( 0, 0 );
		for ( $i = 0; $i < 30; $i++ ) {
			if ( $this->is_roast_day( $day ) ) {
				return $day;
			}
			$day = $day->modify( '+1 day' );
		}
		throw new \RuntimeException( 'No roast day in the next 30 days.' );
	}

	/**
	 * @return array{days:int,stage:string,label:string}
	 */
	public static function freshness( \DateTimeImmutable $roasted_on, \DateTimeImmutable $today ): array {
		$days = (int) $roasted_on->setTime( 0, 0 )->diff( $today->setTime( 0, 0 ) )->format( '%r%a' );
		return match ( true ) {
			$days < 0   => array(
				'days'  => $days,
				'stage' => 'scheduled',
				'label' => 'Roasting soon',
			),
			$days <= 3  => array(
				'days'  => $days,
				'stage' => 'resting',
				'label' => 'Resting — great for filter now, best for espresso after day 5',
			),
			$days <= 21 => array(
				'days'  => $days,
				'stage' => 'peak',
				'label' => 'At its peak',
			),
			$days <= 35 => array(
				'days'  => $days,
				'stage' => 'good',
				'label' => 'Still lovely — brew it up',
			),
			default     => array(
				'days'  => $days,
				'stage' => 'past',
				'label' => 'Past peak',
			),
		};
	}
}
