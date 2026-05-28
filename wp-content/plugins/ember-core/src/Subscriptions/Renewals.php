<?php
/**
 * Renewal engine (Action Scheduler, hourly) + reminders (daily).
 *
 * For each due subscription: create a renewal order at the subscriber price → try to collect
 * payment → on success, advance next_renewal to the following roast day; on failure, enter
 * dunning (retry 1/3/7 days, email a pay link each time, cancel after the last retry).
 *
 * Payment collection is pluggable through the `ember_collect_renewal_payment` filter:
 *  - Net-30 wholesale accounts are invoiced (always succeeds if credit allows).
 *  - A gateway integration that can charge a saved token returns true/false.
 *  - Default (no integration): the order is left pending and the customer gets a one-click
 *    "pay for your coffee" link — honest, PCI-safe, and works with every gateway.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

use Ember\Core\Roasting\RoastHooks;
use Ember\Core\Security\SignedLink;
use Ember\Core\Support\Installer;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class Renewals {

	public function __construct( private Settings $settings, private Repository $repo ) {}

	public function register(): void {
		add_action( Installer::RENEWAL_HOOK, array( $this, 'run' ) );
		add_action( Installer::REMINDER_HOOK, array( $this, 'send_reminders' ) );
		add_action( 'woocommerce_order_status_processing', array( $this, 'on_paid' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'on_paid' ) );
	}

	/** @return array{renewed:int,pending:int,failed:int} */
	public function run(): array {
		$now   = $this->settings->now();
		$stats = array( 'renewed' => 0, 'pending' => 0, 'failed' => 0 );
		// Gateways load lazily; in a cron/CLI context make sure their renewal hooks are registered.
		WC()->payment_gateways();
		foreach ( $this->repo->due( $now->format( 'Y-m-d' ), gmdate( 'Y-m-d H:i:s' ) ) as $sub ) {
			$result = $this->renew( $sub, $now );
			++$stats[ $result ];
		}
		return $stats;
	}

