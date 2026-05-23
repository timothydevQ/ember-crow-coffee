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

