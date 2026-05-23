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

	public const OPTION = 'ember_core';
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
			'wholesale_tiers'        => array( 0 => 25, 20 => 30, 50 => 35 ),
			'wholesale_credit_limit' => 2000,
			'delivery_zips'          => array(),
			'delivery_slots'         => array( 'morning' => array( '09:00', '12:00', 6 ), 'afternoon' => array( '13:00', '17:00', 8 ) ),
			'delivery_days'          => array( 2, 5 ),
			'delivery_lead_hours'    => 18,
		);
	}

