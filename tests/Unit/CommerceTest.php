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

	public function test_wholesale_tiers_by_pounds(): void {
		$t = new TierPricing( array( '20' => 30, '0' => 25, '50' => 35 ), 5 );
		$this->assertSame( 25.0, $t->for_pounds( 5 )['pct'] );
		$this->assertSame( 30.0, $t->for_pounds( 20 )['pct'] );
		$this->assertSame( 35.0, $t->for_pounds( 80 )['pct'] );
		$r = $t->for_pounds( 12.5 );
		$this->assertSame( 7.5, $r['next_lb'] );
		$this->assertSame( 30.0, $r['next_pct'] );
		$this->assertNull( $t->for_pounds( 60 )['next_lb'] );
	}

	public function test_wholesale_minimum(): void {
		$t = new TierPricing( array( 0 => 25 ), 5 );
		$this->assertFalse( $t->for_pounds( 4.25 )['meets_minimum'] );
		$this->assertSame( 0.75, $t->for_pounds( 4.25 )['short_lb'] );
		$this->assertTrue( $t->for_pounds( TierPricing::oz_to_lb( 80 ) )['meets_minimum'] );
		$this->assertSame( 71.25, $t->unit_price( 95, 25 ) );
	}

	public function test_credit_policy(): void {
		$this->assertTrue( CreditPolicy::can_use_terms( true, 2000, 500, 900, 0 )['allowed'] );
		$this->assertSame( 'Order exceeds available credit', CreditPolicy::can_use_terms( true, 2000, 1500, 900, 0 )['reason'] );
		$this->assertSame( 'An invoice is past due', CreditPolicy::can_use_terms( true, 2000, 0, 10, 1 )['reason'] );
		$this->assertFalse( CreditPolicy::can_use_terms( false, 2000, 0, 10, 0 )['allowed'] );
		$this->assertSame( 0.0, CreditPolicy::can_use_terms( true, 100, 250, 10, 0 )['available'] );
	}

