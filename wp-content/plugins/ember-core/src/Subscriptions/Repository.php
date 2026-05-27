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
		$wpdb->insert( $this->t(), $data + array( 'status' => 'active', 'created_at' => $now, 'updated_at' => $now ) );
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

