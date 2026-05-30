<?php
/**
 * "Roastery shipping" — weight-tier parcel rates; free for subscription orders and retail
 * orders over the threshold. Label states when the coffee is roasted and shipped.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Shipping;

use Ember\Core\Subscriptions\ProductOption;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

class WeightRateMethod extends \WC_Shipping_Method {

