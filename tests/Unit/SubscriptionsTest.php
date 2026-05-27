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

