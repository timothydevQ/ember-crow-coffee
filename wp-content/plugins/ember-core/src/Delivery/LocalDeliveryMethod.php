<?php
/**
 * "Roastery van" local delivery — only for allow-listed ZIP codes; the customer picks a
 * time slot at checkout (SlotPicker). Free over the free-shipping threshold.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Delivery;

use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

class LocalDeliveryMethod extends \WC_Shipping_Method {

