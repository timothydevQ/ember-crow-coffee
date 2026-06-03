<?php
/**
 * Delivery time-slot picker at checkout, capacity enforcement, and the driver's run sheet.
 *
 * Capacity race: two shoppers could pick the last slot at the same moment. The booking is
 * re-checked inside a MySQL named lock (GET_LOCK) per date+slot when the order is created,
 * so only one of them gets it; the other sees a clear error and picks again.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Delivery;

use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class SlotPicker {

	public function __construct( private Settings $settings ) {}

