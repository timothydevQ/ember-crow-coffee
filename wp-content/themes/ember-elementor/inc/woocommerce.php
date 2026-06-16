<?php
/**
 * Coffee-shop presentation: spec lines and tasting notes on cards, roast meter + origin facts
 * on the product page, "The coffee" and "Brew guide" tabs, button selectors for size and grind.
 *
 * @package EmberElementor
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

function ember_coffee( ?WC_Product $for = null ): ?\Ember\Core\Catalog\CoffeeProfile {
	if ( ! $for ) {
		global $product;
		$for = $product instanceof WC_Product ? $product : null;
	}
	return ( $for && class_exists( \Ember\Core\Catalog\CoffeeAdmin::class ) ) ? \Ember\Core\Catalog\CoffeeAdmin::profile( $for ) : null;
}

