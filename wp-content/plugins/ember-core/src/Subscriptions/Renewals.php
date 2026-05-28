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

