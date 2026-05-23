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

