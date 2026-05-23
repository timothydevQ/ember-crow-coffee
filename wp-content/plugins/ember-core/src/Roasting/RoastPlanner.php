<?php
/**
 * WooCommerce → Roast Planner: what to roast (green grams + batches) and how to grind it, for
 * any roast day, from paid orders and the subscription renewals due that day. Printable.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Roasting;

use Ember\Core\Catalog\CoffeeAdmin;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class RoastPlanner {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 70 );
	}

	public function menu(): void {
		add_submenu_page( 'woocommerce', __( 'Roast Planner', 'ember-core' ), __( 'Roast Planner', 'ember-core' ), 'edit_shop_orders', 'ember-roast-planner', array( $this, 'render' ) );
	}

	/**
	 * Order lines for a roast date, including subscription renewals that will be created for it.
	 *
	 * @return list<array{coffee:string,bag_oz:float,qty:int,grind:string}>
	 */
	public function lines_for( string $date ): array {
		global $wpdb;
		$lines  = array();
		$orders = wc_get_orders(
			array(
				'status'     => array( 'processing', 'on-hold' ),
				'limit'      => -1,
				'meta_key'   => RoastHooks::META, // phpcs:ignore WordPress.DB.SlowDBQuery
