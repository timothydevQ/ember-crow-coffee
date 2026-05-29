<?php
/**
 * Wholesale volume pricing (pure, unit tested).
 *
 * Discount off retail depends on the total pounds of coffee in the order (all coffees combined,
 * so a café can mix espresso and decaf). Orders below the minimum can't check out as wholesale.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Wholesale;

final class TierPricing {

	/** @var array<int,float> min_lb => percent off, ascending */
	private array $tiers;

