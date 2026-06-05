<?php
/**
 * E-commerce analytics via Cloudflare Zaraz (third-party tags run at the edge, not in the
 * browser — zero JS cost for GA4/Meta pixels). Falls back to dataLayer when Zaraz isn't on.
 *
 * Events: view_item, begin_checkout, purchase (dedup per order) and subscription-specific
 * `subscription_started` (with interval) so LTV can be modelled per acquisition channel.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Integrations;

defined( 'ABSPATH' ) || exit;

final class Analytics {

	/** @var list<array{0:string,1:array<string,mixed>}> */
	private array $events = array();

	public function register(): void {
		add_action( 'woocommerce_after_single_product', array( $this, 'view_item' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'begin_checkout' ) );
		add_action( 'woocommerce_thankyou', array( $this, 'purchase' ) );
		add_action( 'wp_footer', array( $this, 'flush' ), 99 );
	}

	private static function item( \WC_Product $p, int $qty = 1, ?float $price = null ): array {
		return array( 'item_id' => $p->get_sku() ?: (string) $p->get_id(), 'item_name' => $p->get_name(), 'price' => round( $price ?? (float) wc_get_price_to_display( $p ), 2 ), 'quantity' => $qty );
	}

	public function view_item(): void {
		global $product;
		if ( $product instanceof \WC_Product ) {
			$this->events[] = array( 'view_item', array( 'currency' => get_woocommerce_currency(), 'value' => (float) wc_get_price_to_display( $product ), 'items' => array( self::item( $product ) ) ) );
		}
	}

