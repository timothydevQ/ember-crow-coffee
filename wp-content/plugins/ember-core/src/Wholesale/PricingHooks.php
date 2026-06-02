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

	public function apply( \WC_Cart $cart ): void {
		if ( ( is_admin() && ! wp_doing_ajax() ) || ! Accounts::is_wholesale() ) {
			return;
		}
		$tiers = $this->settings->wholesale();
		$pct   = $tiers->for_pounds( $this->cart_pounds( $cart ) )['pct'];
		foreach ( $cart->get_cart() as $l ) {
			if ( CoffeeAdmin::is_coffee( $l['data'] ) ) {
				$retail = (float) wc_get_product( $l['data']->get_id() )->get_regular_price( 'edit' );
				$l['data']->set_price( $tiers->unit_price( $retail, $pct ) );
			}
		}
	}

	public function minimum(): void {
		if ( ! Accounts::is_wholesale() || ! WC()->cart ) {
			return;
		}
		$r = $this->settings->wholesale()->for_pounds( $this->cart_pounds( WC()->cart ) );
		if ( ! $r['meets_minimum'] ) {
			/* translators: %s: pounds */
			wc_add_notice( sprintf( __( 'Wholesale orders start at %1$s lb of coffee — add %2$s lb more.', 'ember-core' ), (float) $this->settings->get( 'wholesale_min_lb' ), $r['short_lb'] ), 'error' );
		}
	}

	public function banner(): void {
		if ( ! Accounts::is_wholesale() ) {
			return;
		}
		$r = $this->settings->wholesale()->for_pounds( $this->cart_pounds( WC()->cart ) );
		echo '<div class="ec-ws-banner">' . esc_html( sprintf( /* translators: %s: percent */ __( 'Wholesale pricing: %s%% off retail.', 'ember-core' ), $r['pct'] ) );
		if ( null !== $r['next_lb'] ) {
			/* translators: 1: lb 2: percent */
			echo ' ' . esc_html( sprintf( __( 'Add %1$s lb more to reach %2$s%% off.', 'ember-core' ), $r['next_lb'], $r['next_pct'] ) );
		}
		echo '</div>';
	}

	public function price_html( string $html, \WC_Product $product ): string {
		if ( ! Accounts::is_wholesale() || ! CoffeeAdmin::is_coffee( $product ) || is_admin() ) {
			return $html;
		}
		$base = $this->settings->wholesale()->for_pounds( (float) $this->settings->get( 'wholesale_min_lb' ) )['pct'];
		/* translators: %s: percent */
		return $html . ' <span class="ec-ws-price">' . esc_html( sprintf( __( 'wholesale from %s%% off', 'ember-core' ), $base ) ) . '</span>';
	}

	/** Café packs are hidden from retail shoppers, visible to wholesale accounts. */
	public function visibility( bool $visible, int $product_id ): bool {
		if ( has_term( 'wholesale', 'product_cat', $product_id ) ) {
			return Accounts::is_wholesale();
		}
		return $visible;
	}

	public function purchasable( bool $ok, \WC_Product $p ): bool {
		return $ok && ( ! has_term( 'wholesale', 'product_cat', $p->get_parent_id() ?: $p->get_id() ) || Accounts::is_wholesale() );
	}

	/** Retail promo codes don't stack on wholesale pricing. */
	public function no_retail_coupons( bool $valid, \WC_Coupon $coupon ): bool {
		if ( $valid && Accounts::is_wholesale() && ! $coupon->get_meta( '_ec_wholesale_ok' ) ) {
			throw new \Exception( esc_html__( 'Promo codes can\'t be combined with wholesale pricing.', 'ember-core' ) );
		}
		return $valid;
	}
}
