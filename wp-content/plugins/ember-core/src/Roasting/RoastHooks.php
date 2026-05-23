<?php
/**
 * Puts the roast calendar in front of customers and onto orders.
 *
 *  - Product page: "Roasted to order — next roast Thursday, Dec 10" (+ bag servings)
 *  - Each order is stamped with the roast it belongs to (drives the Roast Planner)
 *  - Order emails/My Account show the roast date; it's printed on the bag label too
 *
 * @package Ember\Core
 */

namespace Ember\Core\Roasting;

use Ember\Core\Catalog\BrewRatio;
use Ember\Core\Catalog\CoffeeAdmin;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class RoastHooks {

	public const META = '_ec_roast_date';

