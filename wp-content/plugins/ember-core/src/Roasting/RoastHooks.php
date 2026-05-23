<?php
/**
 * Puts the roast calendar in front of customers and onto orders.
 *
 *  - Product page: "Roasted to order — next roast Thursday, Dec 10" (+ bag servings)
 *  - Each order is stamped with the roast it belongs to (drives the Roast Planner)
 *  - Order emails/My Account show the roast date; it's printed on the bag label too
 *
 * @package Ember\Core
 */

namespace Ember\Core\Roasting;

use Ember\Core\Catalog\BrewRatio;
use Ember\Core\Catalog\CoffeeAdmin;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class RoastHooks {

	public const META = '_ec_roast_date';

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'woocommerce_single_product_summary', array( $this, 'pdp_note' ), 22 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'stamp' ) );
		add_action( 'woocommerce_email_before_order_table', array( $this, 'email_note' ), 5, 3 );
		add_action( 'woocommerce_order_details_before_order_table', array( $this, 'account_note' ) );
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'column' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'column_value' ), 10, 2 );
	}

	public function pdp_note(): void {
		global $product;
		if ( ! $product instanceof \WC_Product || ! CoffeeAdmin::is_coffee( $product ) ) {
			return;
		}
		$roast = $this->settings->roasts()->next_roast( $this->settings->now() );
		$cut   = $this->settings->roasts()->cutoff_for( $roast );
		// The date is cache-safe for hours; the theme's countdown widget handles live minutes.
		printf(
			'<p class="ec-roast-note" data-ec-roast="%1$s" data-ec-cutoff="%2$d"><strong>%3$s</strong> %4$s</p>',
			esc_attr( $roast->format( 'Y-m-d' ) ),
			(int) $cut->getTimestamp(),
