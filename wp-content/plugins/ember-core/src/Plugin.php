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

		add_action(
			'wp_enqueue_scripts',
			static function (): void {
				if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
					wp_enqueue_style( 'ember', EMBER_URL . 'assets/css/ember.css', array(), EMBER_VERSION );
				}
			}
		);

		// Catalog + roasting.
		( new CoffeeAdmin() )->register();
		( new BrewCalculator() )->register();
		( new RoastHooks( $settings ) )->register();
		( new RoastPlanner( $settings ) )->register();

		// Subscriptions.
		( new ProductOption( $settings ) )->register();
		( new Renewals( $settings, $subs ) )->register();
		( new MyAccount( $settings, $subs ) )->register();
		( new LinkController( $settings, $subs ) )->register();

		// Wholesale.
		( new Accounts() )->register();
		( new PricingHooks( $settings ) )->register();
		( new Invoices() )->register();
		add_filter( 'woocommerce_payment_gateways', static fn( array $g ) => array_merge( $g, array( NetTermsGateway::class ) ) );

		// Shipping + delivery.
		add_filter(
			'woocommerce_shipping_methods',
			static function ( array $m ): array {
				$m['ember_weight_rate']    = WeightRateMethod::class;
				$m['ember_local_delivery'] = LocalDeliveryMethod::class;
				return $m;
			}
		);
		( new SlotPicker( $settings ) )->register();

		// Ops.
		( new CloudflarePurge() )->register();
		( new Analytics() )->register();
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'ember', new Commands( $settings, $subs ) );
		}
	}
}
