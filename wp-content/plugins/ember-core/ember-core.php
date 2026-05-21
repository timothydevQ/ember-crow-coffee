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

