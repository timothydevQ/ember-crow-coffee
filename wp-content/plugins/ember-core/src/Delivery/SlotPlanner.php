<?php
/**
 * Local delivery time slots with capacity (pure, unit tested).
 *
 * The roastery van runs on delivery days (default Tue + Fri — the day after each roast) in a
 * few windows, each with a maximum number of stops. A slot is offered only if it starts at least
 * `lead_hours` from now and still has capacity.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Delivery;

final class SlotPlanner {

	/**
	 * @param list<int>                                  $days       ISO weekdays with deliveries.
	 * @param array<string,array{0:string,1:string,2:int}> $slots    key => [start HH:MM, end HH:MM, capacity]
	 */
	public function __construct(
		private array $days,
		private array $slots,
		private int $lead_hours = 18,
		private int $horizon_days = 10
	) {}

	/**
	 * @param array<string,int> $booked "Y-m-d|slot" => count
	 * @return list<array{date:string,slot:string,start:string,end:string,remaining:int}>
	 */
	public function available( \DateTimeImmutable $now, array $booked = array() ): array {
		$out      = array();
		$earliest = $now->modify( "+{$this->lead_hours} hours" );
		for ( $i = 0; $i <= $this->horizon_days; $i++ ) {
			$day = $now->setTime( 0, 0 )->modify( "+{$i} days" );
			if ( ! in_array( (int) $day->format( 'N' ), $this->days, true ) ) {
				continue;
			}
			foreach ( $this->slots as $key => [ $start, $end, $cap ] ) {
				[ $h, $m ] = array_map( 'intval', explode( ':', $start ) );
				if ( $day->setTime( $h, $m ) < $earliest ) {
					continue;
				}
				$left = (int) $cap - (int) ( $booked[ $day->format( 'Y-m-d' ) . '|' . $key ] ?? 0 );
				if ( $left > 0 ) {
					$out[] = array(
						'date'      => $day->format( 'Y-m-d' ),
						'slot'      => (string) $key,
						'start'     => $start,
						'end'       => $end,
						'remaining' => $left,
					);
				}
			}
		}
		return $out;
	}

	/** @param array<string,int> $booked */
	public function is_available( string $date, string $slot, \DateTimeImmutable $now, array $booked = array() ): bool {
		foreach ( $this->available( $now, $booked ) as $s ) {
			if ( $s['date'] === $date && $s['slot'] === $slot ) {
				return true;
			}
		}
		return false;
	}
}
