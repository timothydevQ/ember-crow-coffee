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
			array( 'read' => true, 'ec_wholesale' => true )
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

