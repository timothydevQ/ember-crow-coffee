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

