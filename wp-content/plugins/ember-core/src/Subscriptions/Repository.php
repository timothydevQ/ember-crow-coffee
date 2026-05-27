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

