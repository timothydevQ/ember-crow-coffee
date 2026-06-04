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

