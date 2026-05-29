<?php
/**
 * Parcel pricing by weight tier (pure, unit tested). Coffee is dense and small, so carriers'
 * weight breaks matter more than dimensions: one 12 oz bag, two bags, a 5 lb café pack…
 *
 * @package Ember\Core
 */

namespace Ember\Core\Shipping;

final class WeightTiers {

	public const PACKAGING_OZ = 3.0; // mailer + valve-bag overhead per shipment

	/** max oz (inclusive, after packaging) => price */
	private const TIERS = array( 16 => 5.95, 32 => 7.95, 64 => 10.95, 96 => 13.95 );
	private const PER_LB_OVER = 1.35;

