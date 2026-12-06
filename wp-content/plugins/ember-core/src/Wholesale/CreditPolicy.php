<?php
/**
 * Net-terms eligibility and due dates (pure, unit tested).
 *
 * @package Ember\Core
 */

namespace Ember\Core\Wholesale;

final class CreditPolicy {

	/**
	 * @return array{allowed:bool,reason:string,available:float}
	 */
	public static function can_use_terms( bool $approved, float $credit_limit, float $outstanding, float $order_total, int $overdue_invoices ): array {
		$available = round( max( 0.0, $credit_limit - $outstanding ), 2 );
		return match ( true ) {
			! $approved              => array(
				'allowed'   => false,
				'reason'    => 'Account not approved for terms',
				'available' => 0.0,
			),
			$overdue_invoices > 0    => array(
				'allowed'   => false,
				'reason'    => 'An invoice is past due',
				'available' => $available,
			),
			$order_total > $available => array(
				'allowed'   => false,
				'reason'    => 'Order exceeds available credit',
				'available' => $available,
			),
			default                  => array(
				'allowed'   => true,
				'reason'    => '',
				'available' => $available,
			),
		};
	}

	/** Due date = invoice date + N calendar days, moved to Monday if it lands on a weekend. */
	public static function due_date( \DateTimeImmutable $invoiced, int $terms_days ): \DateTimeImmutable {
		$due = $invoiced->setTime( 0, 0 )->modify( "+{$terms_days} days" );
		$dow = (int) $due->format( 'N' );
		return $dow >= 6 ? $due->modify( '+' . ( 8 - $dow ) . ' days' ) : $due;
	}
}
