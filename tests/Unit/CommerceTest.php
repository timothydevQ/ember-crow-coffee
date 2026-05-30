<?php

namespace Ember\Tests\Unit;

use Ember\Core\Catalog\BrewRatio;
use Ember\Core\Catalog\CoffeeProfile;
use Ember\Core\Delivery\SlotPlanner;
use Ember\Core\Shipping\WeightTiers;
use Ember\Core\Wholesale\CreditPolicy;
use Ember\Core\Wholesale\TierPricing;
use PHPUnit\Framework\TestCase;

final class CommerceTest extends TestCase {

	private static function at( string $s ): \DateTimeImmutable {
		return new \DateTimeImmutable( $s, new \DateTimeZone( 'America/Detroit' ) );
	}

	/* ---- Wholesale ---- */

