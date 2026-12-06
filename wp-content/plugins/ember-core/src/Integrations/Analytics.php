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
		return array(
			'item_id'   => $p->get_sku() ?: (string) $p->get_id(),
			'item_name' => $p->get_name(),
			'price'     => round( $price ?? (float) wc_get_price_to_display( $p ), 2 ),
			'quantity'  => $qty,
		);
	}

	public function view_item(): void {
		global $product;
		if ( $product instanceof \WC_Product ) {
			$this->events[] = array(
				'view_item',
				array(
					'currency' => get_woocommerce_currency(),
					'value'    => (float) wc_get_price_to_display( $product ),
					'items'    => array( self::item( $product ) ),
				),
			);
		}
	}

	public function begin_checkout(): void {
		$this->events[] = array(
			'begin_checkout',
			array(
				'currency' => get_woocommerce_currency(),
				'value'    => (float) WC()->cart->get_total( 'edit' ),
			),
		);
	}

	public function purchase( int $order_id ): void {
		$o = wc_get_order( $order_id );
		if ( ! $o || $o->get_meta( '_ec_tracked' ) ) {
			return;
		}
		$items = array();
		$subs  = array();
		foreach ( $o->get_items() as $i ) {
			/** @var \WC_Order_Item_Product $i */
			if ( $i->get_product() ) {
				$items[] = self::item( $i->get_product(), (int) $i->get_quantity(), (float) $o->get_item_subtotal( $i, false, true ) );
			}
			if ( $i->get_meta( '_ec_sub_weeks' ) ) {
				$subs[] = (int) $i->get_meta( '_ec_sub_weeks' );
			}
		}
		$this->events[] = array(
			'purchase',
			array(
				'transaction_id' => $o->get_order_number(),
				'currency'       => $o->get_currency(),
				'value'          => (float) $o->get_total(),
				'shipping'       => (float) $o->get_shipping_total(),
				'items'          => $items,
			),
		);
		foreach ( $subs as $weeks ) {
			$this->events[] = array(
				'subscription_started',
				array(
					'interval_weeks' => $weeks,
					'value'          => (float) $o->get_total(),
				),
			);
		}
		$o->update_meta_data( '_ec_tracked', time() );
		$o->save();
	}

	public function flush(): void {
		if ( ! $this->events ) {
			return;
		}
		echo '<script>(function(){var q=' . wp_json_encode( $this->events ) . ';q.forEach(function(e){'
			. 'if(window.zaraz&&zaraz.ecommerce&&["view_item","begin_checkout","purchase"].indexOf(e[0])>-1){zaraz.ecommerce({view_item:"Product Viewed",begin_checkout:"Checkout Started",purchase:"Order Completed"}[e[0]],e[1]);}'
			. 'else if(window.zaraz){zaraz.track(e[0],e[1]);}'
			. 'else{(window.dataLayer=window.dataLayer||[]).push({ecommerce:null});dataLayer.push({event:e[0],ecommerce:e[1]});}'
			. '});})();</script>' . "\n";
	}
}
