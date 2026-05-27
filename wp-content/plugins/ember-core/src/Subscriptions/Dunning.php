<?php
/**
 * Failed-renewal retry policy (pure, unit tested).
 *
 * Default: retry 1, 3 and 7 days after the first failure, then cancel. Each failure triggers a
 * friendly "update your card" email; most involuntary churn is just expired cards.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

final class Dunning {

	/** @param list<int> $retry_days Days after the FIRST failure. Ascending. */
	public function __construct( private array $retry_days = array( 1, 3, 7 ) ) {
		sort( $this->retry_days );
	}

