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

