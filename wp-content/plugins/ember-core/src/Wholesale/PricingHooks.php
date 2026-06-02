<?php
/**
 * Applies wholesale tier pricing in the cart, enforces the minimum, and shows wholesale
 * customers their price (and the next tier) everywhere they shop.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Wholesale;

use Ember\Core\Catalog\CoffeeAdmin;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class PricingHooks {

	public function __construct( private Settings $settings ) {}

