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

	/**
	 * @param int                $failures      Failures so far (≥ 1 when called after a failure).
	 * @param \DateTimeImmutable $first_failure When the first attempt failed.
	 * @return array{action:string,retry_at:?\DateTimeImmutable,attempts_left:int}
	 */
	public function next( int $failures, \DateTimeImmutable $first_failure ): array {
		$idx = $failures - 1;
		if ( $failures < 1 ) {
			throw new \InvalidArgumentException( 'Call only after at least one failure.' );
		}
		if ( ! isset( $this->retry_days[ $idx ] ) ) {
			return array(
				'action'        => 'cancel',
				'retry_at'      => null,
				'attempts_left' => 0,
			);
		}
		return array(
			'action'        => 'retry',
			'retry_at'      => $first_failure->modify( '+' . $this->retry_days[ $idx ] . ' days' ),
			'attempts_left' => count( $this->retry_days ) - $idx,
		);
	}
}
