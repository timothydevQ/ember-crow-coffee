<?php
/**
 * Applies wholesale tier pricing in the cart, enforces the minimum, and shows wholesale
 * customers their price (and the next tier) everywhere they shop.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Wholesale;

use Ember\Core\Catalog\CoffeeAdmin;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class PricingHooks {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply' ), 30 );
		add_action( 'woocommerce_check_cart_items', array( $this, 'minimum' ) );
		add_action( 'woocommerce_before_cart_table', array( $this, 'banner' ) );
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_html' ), 20, 2 );
		add_filter( 'woocommerce_product_is_visible', array( $this, 'visibility' ), 10, 2 );
		add_filter( 'woocommerce_is_purchasable', array( $this, 'purchasable' ), 10, 2 );
		add_filter( 'woocommerce_coupon_is_valid', array( $this, 'no_retail_coupons' ), 10, 2 );
	}

	private function cart_pounds( \WC_Cart $cart ): float {
		$oz = 0.0;
		foreach ( $cart->get_cart() as $l ) {
			if ( CoffeeAdmin::is_coffee( $l['data'] ) ) {
				$oz += CoffeeAdmin::bag_oz( $l['data'] ) * (int) $l['quantity'];
			}
		}
		return TierPricing::oz_to_lb( $oz );
	}

