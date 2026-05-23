<?php
/**
 * Roast-to-order calendar (pure, unit tested).
 *
 * Coffee is roasted on fixed roast days (default Mon + Thu) and ships the same afternoon.
 * An order makes a roast if it's placed before the cutoff hour on the day *before* that roast
 * (the roaster weighs green coffee the night before). Freshness is described honestly:
 * beans need a few days to de-gas, peak for a few weeks, then fade.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Roasting;

final class RoastSchedule {

