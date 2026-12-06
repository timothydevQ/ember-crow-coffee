<?php
/**
 * Schema, roles and recurring jobs.
 *
 *   {prefix}ec_subscriptions   one row per subscription (status machine + renewal date)
 *   {prefix}ec_sub_events      append-only history (created, renewed, skipped, paused, failed…)
 *   {prefix}ec_delivery_slots  local-delivery bookings; capacity is enforced per date+slot
 *
 * @package Ember\Core
 */

namespace Ember\Core\Support;

defined( 'ABSPATH' ) || exit;

final class Installer {

	public const RENEWAL_HOOK  = 'ember_run_renewals';
	public const REMINDER_HOOK = 'ember_send_reminders';
	public const INVOICE_HOOK  = 'ember_invoice_reminders';

	public static function activate(): void {
		self::schema();
		add_role(
			'ec_wholesale',
			__( 'Wholesale customer', 'ember-core' ),
			array(
				'read'         => true,
				'ec_wholesale' => true,
			)
		);
		add_option( Settings::OPTION, Settings::defaults() );
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			foreach ( array( self::RENEWAL_HOOK, self::REMINDER_HOOK, self::INVOICE_HOOK ) as $hook ) {
				as_unschedule_all_actions( $hook );
			}
		}
	}

	public static function schema(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}ec_subscriptions (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				customer_id BIGINT UNSIGNED NOT NULL,
				product_id BIGINT UNSIGNED NOT NULL,
				variation_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				qty SMALLINT UNSIGNED NOT NULL DEFAULT 1,
				grind VARCHAR(40) NOT NULL DEFAULT 'Whole bean',
				interval_weeks TINYINT UNSIGNED NOT NULL,
				status VARCHAR(20) NOT NULL DEFAULT 'active',
				next_renewal DATE NOT NULL,
				parent_order_id BIGINT UNSIGNED NOT NULL,
				payment_method VARCHAR(60) NOT NULL DEFAULT '',
				failures TINYINT UNSIGNED NOT NULL DEFAULT 0,
				first_failure_at DATETIME NULL,
				retry_at DATETIME NULL,
				link_version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
				created_at DATETIME NOT NULL,
				updated_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				KEY due (status, next_renewal),
				KEY customer (customer_id)
			) $c;
			CREATE TABLE {$wpdb->prefix}ec_sub_events (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				subscription_id BIGINT UNSIGNED NOT NULL,
				event VARCHAR(30) NOT NULL,
				order_id BIGINT UNSIGNED NULL,
				detail VARCHAR(255) NULL,
				actor VARCHAR(30) NOT NULL DEFAULT 'system',
				created_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				KEY sub (subscription_id)
			) $c;
			CREATE TABLE {$wpdb->prefix}ec_delivery_slots (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				order_id BIGINT UNSIGNED NOT NULL,
				delivery_date DATE NOT NULL,
				slot VARCHAR(30) NOT NULL,
				created_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY order_id (order_id),
				KEY date_slot (delivery_date, slot)
			) $c;"
		);
		update_option( 'ember_db_version', EMBER_DB_VERSION );
	}

	/** Called on every boot: upgrades schema and (re)schedules recurring jobs if missing. */
	public static function maintain(): void {
		if ( get_option( 'ember_db_version' ) !== EMBER_DB_VERSION ) {
			self::schema();
		}
		if ( ! function_exists( 'as_has_scheduled_action' ) ) {
			return;
		}
		add_action(
			'init',
			static function (): void {
				if ( ! as_has_scheduled_action( self::RENEWAL_HOOK ) ) {
					as_schedule_recurring_action( time() + 60, HOUR_IN_SECONDS, self::RENEWAL_HOOK, array(), 'ember' );
				}
				if ( ! as_has_scheduled_action( self::REMINDER_HOOK ) ) {
					as_schedule_cron_action( time(), '15 9 * * *', self::REMINDER_HOOK, array(), 'ember' ); // 09:15 daily
				}
				if ( ! as_has_scheduled_action( self::INVOICE_HOOK ) ) {
					as_schedule_cron_action( time(), '30 8 * * 1-5', self::INVOICE_HOOK, array(), 'ember' );
				}
			}
		);
	}
}
