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

