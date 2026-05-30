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

	public function test_due_date_skips_weekend(): void {
		$this->assertSame( '2027-01-06', CreditPolicy::due_date( self::at( '2026-12-07' ), 30 )->format( 'Y-m-d' ) ); // Wed
		$this->assertSame( '2027-01-11', CreditPolicy::due_date( self::at( '2026-12-10' ), 30 )->format( 'Y-m-d' ) ); // Sat → Mon
	}

	/* ---- Delivery slots ---- */

	private function planner(): SlotPlanner {
		return new SlotPlanner( array( 2, 5 ), array( 'morning' => array( '09:00', '12:00', 2 ), 'afternoon' => array( '13:00', '17:00', 3 ) ), 18, 10 );
	}

	public function test_slots_respect_days_and_lead_time(): void {
		// Mon 4pm: Tue 9am is only 17h away (lead time 18h); horizon of 10 days ends Thu Dec 17.
		$slots = $this->planner()->available( self::at( '2026-12-07 16:00' ) );
		$this->assertSame( array( '2026-12-08|afternoon', '2026-12-11|morning', '2026-12-11|afternoon', '2026-12-15|morning', '2026-12-15|afternoon' ),
			array_map( static fn( $s ) => $s['date'] . '|' . $s['slot'], $slots ) );
	}

	public function test_full_slots_disappear(): void {
		$p      = $this->planner();
		$booked = array( '2026-12-11|morning' => 2, '2026-12-11|afternoon' => 1 );
		$slots  = $p->available( self::at( '2026-12-08 20:00' ), $booked );
		$this->assertSame( '2026-12-11', $slots[0]['date'] );
		$this->assertSame( 'afternoon', $slots[0]['slot'] );
		$this->assertSame( 2, $slots[0]['remaining'] );
		$this->assertFalse( $p->is_available( '2026-12-11', 'morning', self::at( '2026-12-08 20:00' ), $booked ) );
		$this->assertTrue( $p->is_available( '2026-12-11', 'afternoon', self::at( '2026-12-08 20:00' ), $booked ) );
	}

	/* ---- Shipping ---- */

	public function test_weight_tiers_include_packaging(): void {
		$this->assertSame( 5.95, WeightTiers::quote( 12 )['price'] );   // 15 oz
		$this->assertSame( 7.95, WeightTiers::quote( 24 )['price'] );   // 27 oz (two bags)
		$this->assertSame( 10.95, WeightTiers::quote( 32 )['price'] );  // 35 oz
		$this->assertSame( 13.95, WeightTiers::quote( 80 )['price'] );  // 83 oz (5 lb café pack)
		$this->assertSame( 20.7, WeightTiers::quote( 160 )['price'] );  // 163 oz: 67 oz over 96 → 5 lb × $1.35 + $13.95
	}

	public function test_free_shipping_rules(): void {
		$this->assertTrue( WeightTiers::is_free( 10, 45, true ) );
		$this->assertTrue( WeightTiers::is_free( 45, 45, false ) );
		$this->assertFalse( WeightTiers::is_free( 44.99, 45, false ) );
		$this->assertFalse( WeightTiers::is_free( 500, 0, false ) );
	}

	/* ---- Catalog ---- */

	public function test_coffee_profile(): void {
		$p = CoffeeProfile::from_array( array( 'origin' => 'Ethiopia', 'roast' => '2', 'altitude_m' => 2000, 'notes' => array( 'jasmine', '', 'bergamot' ) ) );
		$this->assertNotNull( $p );
		$this->assertSame( array( 'jasmine', 'bergamot' ), $p->notes );
		$this->assertSame( 'Light-medium', $p->roast_label() );
		$this->assertSame( 'pour_over', $p->suggested_methods()[0] );
		$this->assertSame( 'espresso', ( new CoffeeProfile( 'Brazil', '', '', 5, 1000, array() ) )->suggested_methods()[0] );
		$this->assertNull( CoffeeProfile::from_array( array( 'origin' => '', 'roast' => 3 ) ) );
		$this->assertNull( CoffeeProfile::from_array( array( 'origin' => 'X', 'roast' => 9 ) ) );
	}

	public function test_brew_ratios(): void {
		$this->assertSame( 352, BrewRatio::water_for( 22, 'pour_over' ) );
		$this->assertSame( 30.0, BrewRatio::coffee_for( 450, 'french_press' ) );
		$this->assertSame( 15, BrewRatio::servings_per_bag( 12, 'pour_over' ) );   // 340 g / 22 g
		$this->assertSame( 18, BrewRatio::servings_per_bag( 12, 'espresso' ) );    // 340 g / 18 g
		$this->assertArrayHasKey( 'espresso', BrewRatio::to_json_config() );
		$this->expectException( \InvalidArgumentException::class );
		BrewRatio::water_for( 20, 'cold_brew_tower' );
	}
}
