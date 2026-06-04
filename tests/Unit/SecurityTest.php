<?php

namespace Ember\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * AuthLog::format is pure but lives in a WordPress-aware class; load it with a minimal ABSPATH.
 */
final class SecurityTest extends TestCase {

	private static function format( string $event, string $ip, string $user, string $via ): string {
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', sys_get_temp_dir() . '/' );
		}
		return \Ember\Core\Security\AuthLog::format( $event, $ip, $user, $via, 1764880267 );
	}

	public function test_line_matches_fail2ban_filter(): void {
		$line  = self::format( 'fail', '203.0.113.7', 'admin', 'wp-login' );
		$regex = '/^\S+ ember-auth fail ip=(?<host>\S+) user="[^"]*" via=\w+$/';  // same as filter.d/ember-wordpress.conf
		$this->assertMatchesRegularExpression( $regex, rtrim( $line ) );
		$this->assertStringContainsString( 'ip=203.0.113.7', $line );
	}

	public function test_username_cannot_inject_log_lines_or_fake_ips(): void {
		$line = self::format( 'fail', '203.0.113.7', "x\"\n2026-01-01 ember-auth fail ip=1.1.1.1 user=\"y", 'wp-login' );
		$this->assertSame( 1, substr_count( $line, "\n" ) );
		$this->assertSame( 1, substr_count( $line, 'ip=' ) );
		// What fail2ban would extract as the attacker's address is still the real client IP.
		preg_match( '/ember-auth fail ip=(?<host>\S+) user="[^"]*" via=\w+$/', rtrim( $line ), $m );
		$this->assertSame( '203.0.113.7', $m['host'] ?? null );
	}

	public function test_via_is_sanitised(): void {
		$this->assertStringEndsWith( "via=wplogin\n", self::format( 'fail', '::1', 'u', 'wp-login' ) );
	}
}
