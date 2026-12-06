<?php
/**
 * Subscription persistence + event history.
 *
 * Status machine:  active ⇄ paused,  active → past_due → (active | cancelled),  * → cancelled
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

defined( 'ABSPATH' ) || exit;

final class Repository {

	public const STATUSES = array( 'active', 'paused', 'past_due', 'cancelled' );

	private function t(): string {
		global $wpdb;
		return $wpdb->prefix . 'ec_subscriptions';
	}

	/** @param array<string,mixed> $data */
	public function create( array $data ): int {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$wpdb->insert(
			$this->t(),
			$data + array(
				'status'     => 'active',
				'created_at' => $now,
				'updated_at' => $now,
			)
		);
		$id = (int) $wpdb->insert_id;
		$this->log( $id, 'created', (int) ( $data['parent_order_id'] ?? 0 ), 'Every ' . $data['interval_weeks'] . ' week(s)' );
		return $id;
	}

	/** @return array<string,mixed>|null */
	public function find( int $id ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->t()} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ?: null;
	}

	/** @return list<array<string,mixed>> */
	public function for_customer( int $customer_id ): array {
		global $wpdb;
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$this->t()} WHERE customer_id = %d AND status <> 'cancelled' ORDER BY next_renewal", $customer_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/** @return list<array<string,mixed>> Active subs due on/before $date, plus past_due ones whose retry time has come. */
	public function due( string $date, string $now_utc, int $limit = 50 ): array {
		global $wpdb;
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->t()} WHERE (status = 'active' AND next_renewal <= %s) OR (status = 'past_due' AND retry_at <= %s) ORDER BY next_renewal LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$date,
				$now_utc,
				$limit
			),
			ARRAY_A
		);
	}

	/** @return list<array<string,mixed>> */
	public function renewing_on( string $date ): array {
		global $wpdb;
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$this->t()} WHERE status = 'active' AND next_renewal = %s", $date ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Optimistic update: only applies if the row is still in $expected_status — two workers
	 * (cron + a manual `wp ember renewals run`) can't both renew the same subscription.
	 *
	 * @param array<string,mixed> $changes
	 */
	public function update( int $id, array $changes, ?string $expected_status = null ): bool {
		global $wpdb;
		$where = array( 'id' => $id );
		if ( $expected_status ) {
			$where['status'] = $expected_status;
		}
		$changes['updated_at'] = current_time( 'mysql', true );
		return 1 === (int) $wpdb->update( $this->t(), $changes, $where );
	}

	public function log( int $id, string $event, ?int $order_id = null, string $detail = '', string $actor = 'system' ): void {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'ec_sub_events',
			array(
				'subscription_id' => $id,
				'event'           => $event,
				'order_id'        => $order_id,
				'detail'          => mb_substr( $detail, 0, 255 ),
				'actor'           => $actor,
				'created_at'      => current_time( 'mysql', true ),
			)
		);
	}

	/** @return array<string,int> status => count, for the audit + dashboard. */
	public function counts(): array {
		global $wpdb;
		$out = array_fill_keys( self::STATUSES, 0 );
		foreach ( (array) $wpdb->get_results( "SELECT status, COUNT(*) n FROM {$this->t()} GROUP BY status", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$out[ $r['status'] ] = (int) $r['n'];
		}
		return $out;
	}
}
