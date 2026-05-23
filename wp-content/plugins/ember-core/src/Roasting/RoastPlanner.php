<?php
/**
 * WooCommerce → Roast Planner: what to roast (green grams + batches) and how to grind it, for
 * any roast day, from paid orders and the subscription renewals due that day. Printable.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Roasting;

use Ember\Core\Catalog\CoffeeAdmin;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class RoastPlanner {

	public function __construct( private Settings $settings ) {}

