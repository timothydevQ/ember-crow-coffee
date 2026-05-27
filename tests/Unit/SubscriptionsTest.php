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

	public function test_reminder_due_exactly_n_days_before(): void {
		$s = $this->schedule();
		$this->assertTrue( $s->reminder_due( self::at( '2026-12-10' ), self::at( '2026-12-07 15:00' ), 3 ) );
		$this->assertFalse( $s->reminder_due( self::at( '2026-12-10' ), self::at( '2026-12-08' ), 3 ) );
	}

	public function test_dunning_retries_then_cancels(): void {
		$d     = new Dunning( array( 7, 1, 3 ) ); // unsorted input
		$first = self::at( '2026-12-10 06:00' );
		$r1    = $d->next( 1, $first );
		$this->assertSame( 'retry', $r1['action'] );
		$this->assertSame( '2026-12-11', $r1['retry_at']->format( 'Y-m-d' ) );
		$this->assertSame( 3, $r1['attempts_left'] );
		$this->assertSame( '2026-12-17', $d->next( 3, $first )['retry_at']->format( 'Y-m-d' ) );
		$this->assertSame( 'cancel', $d->next( 4, $first )['action'] );
	}

	public function test_dunning_requires_a_failure(): void {
		$this->expectException( \InvalidArgumentException::class );
		( new Dunning() )->next( 0, self::at( 'now' ) );
	}

	public function test_pricing(): void {
		$p = new Pricing( 10 );
		$this->assertSame( 17.1, $p->price( 19.0 ) );
		// every 2 weeks: 26 orders × ($1.90 saved + $5.95 shipping)
		$this->assertEqualsWithDelta( 204.1, $p->yearly_saving( 19.0, 2, 5.95 ), 0.001 );
	}

	public function test_pricing_bounds(): void {
		$this->expectException( \InvalidArgumentException::class );
		new Pricing( 75 );
	}

	/* ---- Signed links ---- */

	public function test_signed_link_round_trip(): void {
		$l     = new SignedLink( str_repeat( 'k', 32 ) );
		$token = $l->make( 42, 'skip', 2000 );
		$this->assertSame( array( 's' => 42, 'a' => 'skip', 'e' => 2000, 'v' => 1 ), $l->verify( $token, 1000 ) );
	}

	public function test_signed_link_rejects_tampering_expiry_wrong_key_and_revocation(): void {
		$l     = new SignedLink( str_repeat( 'k', 32 ) );
		$token = $l->make( 42, 'skip', 2000 );
		[ $payload, $sig ] = explode( '.', $token );
		$forged = rtrim( strtr( base64_encode( json_encode( array( 's' => 43, 'a' => 'skip', 'e' => 2000, 'v' => 1 ) ) ), '+/', '-_' ), '=' );
		$this->assertNull( $l->verify( $forged . '.' . $sig, 1000 ) );                     // other subscription
		$this->assertNull( $l->verify( $token, 2001 ) );                                     // expired
		$this->assertNull( ( new SignedLink( str_repeat( 'x', 32 ) ) )->verify( $token, 1000 ) ); // other key
		$this->assertNull( $l->verify( $token, 1000, 2 ) );                                  // revoked by version bump
		$this->assertNull( $l->verify( 'garbage', 1000 ) );
		$this->assertNull( $l->verify( $payload, 1000 ) );
	}

	public function test_peek_reads_id_but_is_not_trusted(): void {
		$l     = new SignedLink( str_repeat( 'k', 32 ) );
		$token = $l->make( 42, 'pause4', 2000, 3 );
		$this->assertSame( 42, SignedLink::peek_subscription( $token ) );
		$this->assertNull( SignedLink::peek_subscription( 'not-a-token' ) );
		$this->assertNull( $l->verify( $token, 1000, 1 ) ); // peeked id alone is useless without the right version
		$this->assertNotNull( $l->verify( $token, 1000, 3 ) );
	}

	public function test_signed_link_rejects_unknown_actions_and_short_secrets(): void {
		$this->expectException( \InvalidArgumentException::class );
		( new SignedLink( str_repeat( 'k', 32 ) ) )->make( 1, 'cancel', 2000 ); // cancel needs a login, never a link
	}

	public function test_short_secret_rejected(): void {
		$this->expectException( \InvalidArgumentException::class );
		new SignedLink( 'short' );
	}
}
