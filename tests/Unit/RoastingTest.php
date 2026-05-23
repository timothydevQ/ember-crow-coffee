<?php

namespace Ember\Tests\Unit;

use Ember\Core\Roasting\RoastPlan;
use Ember\Core\Roasting\RoastSchedule;
use PHPUnit\Framework\TestCase;

final class RoastingTest extends TestCase {

	private static function at( string $s ): \DateTimeImmutable {
		return new \DateTimeImmutable( $s, new \DateTimeZone( 'America/Detroit' ) );
	}

	public function test_sunday_evening_before_cutoff_makes_monday_roast(): void {
		$r = new RoastSchedule(); // Mon + Thu, cutoff 20:00 the night before
		$this->assertSame( '2026-12-07', $r->next_roast( self::at( '2026-12-06 19:59' ) )->format( 'Y-m-d' ) );
	}

	public function test_after_cutoff_misses_tomorrows_roast(): void {
		$r = new RoastSchedule();
		$this->assertSame( '2026-12-10', $r->next_roast( self::at( '2026-12-06 20:00' ) )->format( 'Y-m-d' ) );
	}

	public function test_order_on_roast_day_goes_to_next_roast(): void {
		$r = new RoastSchedule();
		$this->assertSame( '2026-12-10', $r->next_roast( self::at( '2026-12-07 08:00' ) )->format( 'Y-m-d' ) );
	}

	public function test_closed_day_is_skipped(): void {
		$r = new RoastSchedule( array( 1, 4 ), 20, array( '2026-12-24' ) ); // Thu Dec 24 closed
		$this->assertSame( '2026-12-28', $r->next_roast( self::at( '2026-12-22 10:00' ) )->format( 'Y-m-d' ) );
	}

	public function test_cutoff_for_roast(): void {
		$r = new RoastSchedule();
		$this->assertSame( '2026-12-09 20:00', $r->cutoff_for( self::at( '2026-12-10' ) )->format( 'Y-m-d H:i' ) );
	}

	public function test_roast_on_or_after(): void {
		$r = new RoastSchedule();
		$this->assertSame( '2026-12-07', $r->roast_on_or_after( self::at( '2026-12-07 15:00' ) )->format( 'Y-m-d' ) );
		$this->assertSame( '2026-12-10', $r->roast_on_or_after( self::at( '2026-12-08' ) )->format( 'Y-m-d' ) );
	}

	public function test_invalid_days_rejected(): void {
		$this->expectException( \InvalidArgumentException::class );
		new RoastSchedule( array( 0, 8 ) );
	}

	public function test_freshness_stages(): void {
		$roast = self::at( '2026-12-07' );
		$this->assertSame( 'scheduled', RoastSchedule::freshness( $roast, self::at( '2026-12-06' ) )['stage'] );
		$this->assertSame( 'resting', RoastSchedule::freshness( $roast, self::at( '2026-12-09' ) )['stage'] );
		$this->assertSame( 'peak', RoastSchedule::freshness( $roast, self::at( '2026-12-20' ) )['stage'] );
		$this->assertSame( 'good', RoastSchedule::freshness( $roast, self::at( '2027-01-05' ) )['stage'] );
		$this->assertSame( 'past', RoastSchedule::freshness( $roast, self::at( '2027-02-01' ) )['stage'] );
		$this->assertSame( 13, RoastSchedule::freshness( $roast, self::at( '2026-12-20' ) )['days'] );
	}

	public function test_roast_plan_aggregates_grams_green_and_batches(): void {
		$plan = ( new RoastPlan( 0.15, 5000, 0.0 ) )->aggregate(
			array(
				array( 'coffee' => 'Colombia Huila', 'bag_oz' => 12, 'qty' => 10, 'grind' => 'Whole bean' ),
				array( 'coffee' => 'Colombia Huila', 'bag_oz' => 32, 'qty' => 2, 'grind' => 'Drip' ),
				array( 'coffee' => 'Crow\'s Nest Espresso', 'bag_oz' => 80, 'qty' => 4, 'grind' => '' ),
			)
		);
		$col = $plan['Colombia Huila'];
		$this->assertSame( 12, $col['bags'] );
		// (10×12 + 2×32) oz = 184 oz = 5216.3 g roasted → /0.85 = 6136.8 g green → 2 batches
		$this->assertSame( 5217, $col['roasted_g'] );
		$this->assertSame( 6137, $col['green_g'] );
		$this->assertSame( 2, $col['batches'] );
		$this->assertSame( array( 'Whole bean' => 10, 'Drip' => 2 ), $col['grinds'] );
		$this->assertSame( array( 'Whole bean' => 4 ), $plan['Crow\'s Nest Espresso']['grinds'] );
		$this->assertSame( array( 'Colombia Huila', 'Crow\'s Nest Espresso' ), array_keys( $plan ) );
	}

	public function test_roast_plan_buffer(): void {
		$plan = ( new RoastPlan( 0.15, 5000, 0.10 ) )->aggregate( array( array( 'coffee' => 'X', 'bag_oz' => 16, 'qty' => 1, 'grind' => '' ) ) );
		$this->assertSame( (int) ceil( 16 * RoastPlan::GRAMS_PER_OZ * 1.10 ), $plan['X']['roasted_g'] );
	}

	public function test_roast_plan_rejects_nonsense(): void {
		$this->expectException( \InvalidArgumentException::class );
		new RoastPlan( 0.9 );
	}
}
