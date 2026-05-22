<?php
/**
 * Composition root.
 *
 * @package Ember\Core
 */

namespace Ember\Core;

use Ember\Core\Catalog\BrewCalculator;
use Ember\Core\Catalog\CoffeeAdmin;
use Ember\Core\Cli\Commands;
use Ember\Core\Delivery\LocalDeliveryMethod;
use Ember\Core\Delivery\SlotPicker;
use Ember\Core\Integrations\Analytics;
use Ember\Core\Integrations\CloudflarePurge;
use Ember\Core\Performance\Optimizer;
use Ember\Core\Roasting\RoastHooks;
use Ember\Core\Roasting\RoastPlanner;
use Ember\Core\Security\AuthLog;
use Ember\Core\Security\Hardening;
use Ember\Core\Shipping\WeightRateMethod;
use Ember\Core\Subscriptions\LinkController;
use Ember\Core\Subscriptions\MyAccount;
use Ember\Core\Subscriptions\ProductOption;
use Ember\Core\Subscriptions\Renewals;
use Ember\Core\Subscriptions\Repository;
use Ember\Core\Support\Installer;
use Ember\Core\Support\Settings;
use Ember\Core\Wholesale\Accounts;
use Ember\Core\Wholesale\Invoices;
use Ember\Core\Wholesale\NetTermsGateway;
use Ember\Core\Wholesale\PricingHooks;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public static function boot(): void {
		static $booted = false;
		if ( $booted ) {
			return;
		}
		$booted = true;

		Installer::maintain();
		$settings = new Settings();

		( new Hardening() )->register();
		( new AuthLog() )->register();
		( new Optimizer() )->register();

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', static fn() => print '<div class="notice notice-error"><p>Ember Core needs WooCommerce.</p></div>' );
			return;
		}

		$subs = new Repository();

