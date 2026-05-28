<?php
/**
 * "Subscribe & save" on the product page → cart → order → subscription rows.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

use Ember\Core\Catalog\CoffeeAdmin;
use Ember\Core\Roasting\RoastHooks;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class ProductOption {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'field' ), 20 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'cart_data' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'price' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'line_meta' ), 10, 3 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'create_subscriptions' ), 20, 3 );
		add_filter( 'woocommerce_checkout_registration_required', array( $this, 'require_account' ) );
	}

	public static function cart_has_subscription(): bool {
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $l ) {
			if ( ! empty( $l['ec_sub'] ) ) {
				return true;
			}
		}
		return false;
	}

