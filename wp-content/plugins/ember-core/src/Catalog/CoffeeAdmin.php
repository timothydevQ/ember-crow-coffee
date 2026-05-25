<?php
/**
 * "Coffee" tab in Product data + helpers for reading profiles and bag weights.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Catalog;

defined( 'ABSPATH' ) || exit;

final class CoffeeAdmin {

	public const META = '_ec_coffee';

	public function register(): void {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
	}

	public static function profile( \WC_Product $p ): ?CoffeeProfile {
		return CoffeeProfile::from_array( get_post_meta( $p->get_parent_id() ?: $p->get_id(), self::META, true ) );
	}

	public static function is_coffee( \WC_Product $p ): bool {
		return null !== self::profile( $p );
	}

	public static function is_subscribable( \WC_Product $p ): bool {
		return 'yes' === get_post_meta( $p->get_parent_id() ?: $p->get_id(), '_ec_subscribable', true );
	}

	/** Bag weight in ounces (product weight is stored in oz). */
	public static function bag_oz( \WC_Product $p ): float {
		return (float) wc_get_weight( (float) $p->get_weight(), 'oz' );
	}

