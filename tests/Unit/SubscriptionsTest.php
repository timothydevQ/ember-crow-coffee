<?php

namespace Ember\Tests\Unit;

use Ember\Core\Roasting\RoastSchedule;
use Ember\Core\Security\SignedLink;
use Ember\Core\Subscriptions\Dunning;
use Ember\Core\Subscriptions\Pricing;
use Ember\Core\Subscriptions\RenewalSchedule;
use PHPUnit\Framework\TestCase;

final class SubscriptionsTest extends TestCase {

	private static function at( string $s ): \DateTimeImmutable {
		return new \DateTimeImmutable( $s, new \DateTimeZone( 'America/Detroit' ) );
	}

	private function schedule(): RenewalSchedule {
		return new RenewalSchedule( new RoastSchedule(), array( 1, 2, 3, 4 ) );
	}

	public function test_renewals_land_on_roast_days(): void {
		// First roast Thu Dec 10, every 2 weeks → Thu Dec 24
		$this->assertSame( '2026-12-24', $this->schedule()->first_renewal( self::at( '2026-12-10' ), 2 )->format( 'Y-m-d' ) );
		// From a Tuesday, 1 week → Tue Dec 15 isn't a roast day → Thu Dec 17
		$this->assertSame( '2026-12-17', $this->schedule()->after( self::at( '2026-12-08' ), 1 )->format( 'Y-m-d' ) );
	}

	public function test_invalid_interval(): void {
		$this->expectException( \InvalidArgumentException::class );
		$this->schedule()->first_renewal( self::at( '2026-12-10' ), 6 );
	}

	public function test_pause_never_moves_earlier(): void {
		$s = $this->schedule();
		// Next renewal already far out; a 1-week pause must not pull it in.
		$this->assertSame( '2027-01-14', $s->pause( self::at( '2027-01-14' ), self::at( '2026-12-07' ), 1 )->format( 'Y-m-d' ) );
		// Pause 4 weeks from Mon Dec 7 → Mon Jan 4 (a roast day)
		$this->assertSame( '2027-01-04', $s->pause( self::at( '2026-12-10' ), self::at( '2026-12-07' ), 4 )->format( 'Y-m-d' ) );
	}

	public function test_pause_bounds(): void {
		$this->expectException( \InvalidArgumentException::class );
		$this->schedule()->pause( self::at( '2026-12-10' ), self::at( '2026-12-07' ), 20 );
	}

