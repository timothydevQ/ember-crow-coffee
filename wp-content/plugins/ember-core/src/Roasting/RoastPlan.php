<?php
/**
 * Production planning for a roast day (pure, unit tested).
 *
 * Turns order lines into "how much of each coffee to roast" — in roasted grams, in green
 * (raw) grams accounting for moisture loss during roasting, and in roaster batches.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Roasting;

final class RoastPlan {

	public const GRAMS_PER_OZ = 28.3495;

