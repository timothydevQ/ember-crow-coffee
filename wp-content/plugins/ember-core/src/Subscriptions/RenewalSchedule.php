<?php
/**
 * Subscription date math (pure, unit tested).
 *
 * Renewals land on roast days, so a subscriber's coffee is always roasted for their order —
 * never pulled from shelf stock. Skips and pauses keep the same weekly rhythm.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

use Ember\Core\Roasting\RoastSchedule;

final class RenewalSchedule {

	/** @param list<int> $allowed_weeks */
	public function __construct(
		private RoastSchedule $roasts,
		private array $allowed_weeks = array( 1, 2, 3, 4 )
	) {}

	public function validate_interval( int $weeks ): int {
		if ( ! in_array( $weeks, $this->allowed_weeks, true ) ) {
			throw new \InvalidArgumentException( "Unsupported interval: {$weeks} weeks." ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- pure domain class; message is never rendered as HTML.
		}
		return $weeks;
	}

	/** First renewal after the initial order's roast. */
	public function first_renewal( \DateTimeImmutable $initial_roast, int $weeks ): \DateTimeImmutable {
		return $this->roasts->roast_on_or_after( $initial_roast->modify( '+' . $this->validate_interval( $weeks ) . ' weeks' ) );
	}

	/** After a renewal is processed (or skipped), the next one. */
	public function after( \DateTimeImmutable $current, int $weeks ): \DateTimeImmutable {
		return $this->first_renewal( $current, $weeks );
	}

	/** Pause for N weeks from today, but never earlier than the existing next date. */
	public function pause( \DateTimeImmutable $next, \DateTimeImmutable $today, int $pause_weeks ): \DateTimeImmutable {
		if ( $pause_weeks < 1 || $pause_weeks > 12 ) {
			throw new \InvalidArgumentException( 'Pause must be 1–12 weeks.' );
		}
		$resume = $today->modify( "+{$pause_weeks} weeks" );
		return $this->roasts->roast_on_or_after( max( $resume, $next ) );
	}

	/** Should the "your coffee roasts in N days" reminder go out today? */
	public function reminder_due( \DateTimeImmutable $next, \DateTimeImmutable $today, int $days_before ): bool {
		return $next->setTime( 0, 0 )->modify( "-{$days_before} days" )->format( 'Y-m-d' ) === $today->format( 'Y-m-d' );
	}
}
