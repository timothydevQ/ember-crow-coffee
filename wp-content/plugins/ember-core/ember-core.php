<?php
/**
 * Plugin Name:       Ember Core
 * Description:       Roast-to-order scheduling and roast planner, Subscribe & Save subscriptions (renewals, dunning, self-service, signed email links), wholesale tiers + Net-30 invoicing, local delivery time slots, weight-tier shipping, brew calculator, security and performance for Ember & Crow Coffee Roasters.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Timothy J. Cote II
 * Text Domain:       ember-core
 *
 * @package Ember\Core
 */

defined( 'ABSPATH' ) || exit;

define( 'EMBER_VERSION', '1.0.0' );
define( 'EMBER_DB_VERSION', '2' );
define( 'EMBER_FILE', __FILE__ );
define( 'EMBER_DIR', plugin_dir_path( __FILE__ ) );
define( 'EMBER_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( string $class_name ): void {
		if ( str_starts_with( $class_name, 'Ember\\Core\\' ) ) {
			$file = EMBER_DIR . 'src/' . str_replace( '\\', '/', substr( $class_name, 11 ) ) . '.php';
			if ( is_readable( $file ) ) {
				require $file;
			}
		}
	}
);

add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, false );
		}
	}
);

register_activation_hook( __FILE__, array( \Ember\Core\Support\Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \Ember\Core\Support\Installer::class, 'deactivate' ) );
add_action( 'plugins_loaded', array( \Ember\Core\Plugin::class, 'boot' ), 20 );
