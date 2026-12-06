<?php
/**
 * Typed access to the `ember_core` option + factories for the pure domain services.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Support;

use Ember\Core\Delivery\SlotPlanner;
use Ember\Core\Roasting\RoastSchedule;
use Ember\Core\Subscriptions\Dunning;
use Ember\Core\Subscriptions\Pricing;
use Ember\Core\Subscriptions\RenewalSchedule;
use Ember\Core\Wholesale\TierPricing;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION   = 'ember_core';
	private ?array $cache = null;

	/** @return array<string,mixed> */
	public static function defaults(): array {
		return array(
			'roast_days'             => array( 1, 4 ),
			'roast_cutoff_hour'      => 20,
			'closed_dates'           => array(),
			'subscription_discount'  => 10,
			'subscription_intervals' => array( 1, 2, 3, 4 ),
			'renewal_reminder_days'  => 3,
			'dunning_retry_days'     => array( 1, 3, 7 ),
			'free_shipping_subtotal' => 45,
			'wholesale_min_lb'       => 5,
			'wholesale_tiers'        => array(
				0  => 25,
				20 => 30,
				50 => 35,
			),
			'wholesale_credit_limit' => 2000,
			'delivery_zips'          => array(),
			'delivery_slots'         => array(
				'morning'   => array( '09:00', '12:00', 6 ),
				'afternoon' => array( '13:00', '17:00', 8 ),
			),
			'delivery_days'          => array( 2, 5 ),
			'delivery_lead_hours'    => 18,
		);
	}

	/** @return array<string,mixed> */
	public function all(): array {
		if ( null === $this->cache ) {
			$stored      = get_option( self::OPTION, array() );
			$this->cache = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		}
		return $this->cache;
	}

	public function get( string $key ): mixed {
		return $this->all()[ $key ] ?? null;
	}

	/** @return list<int> */
	public function ints( string $key ): array {
		return array_values( array_map( 'intval', (array) $this->get( $key ) ) );
	}

	public function now(): \DateTimeImmutable {
		return new \DateTimeImmutable( 'now', wp_timezone() );
	}

	public function roasts(): RoastSchedule {
		return new RoastSchedule( $this->ints( 'roast_days' ), (int) $this->get( 'roast_cutoff_hour' ), array_map( 'strval', (array) $this->get( 'closed_dates' ) ) );
	}

	public function renewals(): RenewalSchedule {
		return new RenewalSchedule( $this->roasts(), $this->ints( 'subscription_intervals' ) );
	}

	public function sub_pricing(): Pricing {
		return new Pricing( (float) $this->get( 'subscription_discount' ) );
	}

	public function dunning(): Dunning {
		return new Dunning( $this->ints( 'dunning_retry_days' ) );
	}

	public function wholesale(): TierPricing {
		return new TierPricing( (array) $this->get( 'wholesale_tiers' ), (float) $this->get( 'wholesale_min_lb' ) );
	}

	public function slots(): SlotPlanner {
		$slots = array();
		foreach ( (array) $this->get( 'delivery_slots' ) as $key => $def ) {
			$slots[ (string) $key ] = array( (string) $def[0], (string) $def[1], (int) $def[2] );
		}
		return new SlotPlanner( $this->ints( 'delivery_days' ), $slots, (int) $this->get( 'delivery_lead_hours' ) );
	}
}
