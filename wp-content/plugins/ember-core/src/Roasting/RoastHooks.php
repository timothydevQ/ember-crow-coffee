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
			esc_html__( 'Roasted to order.', 'ember-core' ),
			/* translators: %s: roast date */
			esc_html( sprintf( __( 'Order now and it\'s roasted %s, shipped the same afternoon.', 'ember-core' ), wp_date( 'l, M j', $roast->getTimestamp() ) ) )
		);
		$profile = CoffeeAdmin::profile( $product );
		$method  = $profile ? $profile->suggested_methods()[0] : 'pour_over';
		printf(
			'<p class="ec-servings">%s</p>',
			/* translators: 1: servings 2: method */
			esc_html( sprintf( __( 'A 12 oz bag makes about %1$d cups as %2$s.', 'ember-core' ), BrewRatio::servings_per_bag( 12, $method ), strtolower( BrewRatio::METHODS[ $method ][0] ) ) )
		);
	}

	public function stamp( \WC_Order $order ): void {
		$order->update_meta_data( self::META, $this->settings->roasts()->next_roast( $this->settings->now() )->format( 'Y-m-d' ) );
	}

	/** @param \WC_Order $order */
	public function email_note( $order, bool $sent_to_admin, bool $plain ): void {
		$date = $order instanceof \WC_Order ? (string) $order->get_meta( self::META ) : '';
		if ( ! $date ) {
			return;
		}
		/* translators: %s: date */
		$text = sprintf( __( 'Your coffee will be roasted on %s and shipped the same day.', 'ember-core' ), wp_date( 'l, F j', strtotime( $date ) ) );
		echo $plain ? esc_html( $text ) . "\n\n" : '<p><strong>☕ ' . esc_html( $text ) . '</strong></p>';
	}

	public function account_note( \WC_Order $order ): void {
		$date = (string) $order->get_meta( self::META );
		if ( $date ) {
			$f = RoastSchedule::freshness( new \DateTimeImmutable( $date, wp_timezone() ), $this->settings->now() );
			echo '<p class="ec-freshness ec-freshness--' . esc_attr( $f['stage'] ) . '">' . esc_html( sprintf( /* translators: 1: date 2: label */ __( 'Roasted %1$s — %2$s', 'ember-core' ), wp_date( 'M j', strtotime( $date ) ), $f['label'] ) ) . '</p>';
		}
	}

	public function column( array $cols ): array {
		return array_slice( $cols, 0, 3, true ) + array( 'ec_roast' => __( 'Roast', 'ember-core' ) ) + $cols;
	}

	/** @param \WC_Order $order */
	public function column_value( string $col, $order ): void {
		if ( 'ec_roast' === $col && $order instanceof \WC_Order ) {
			echo esc_html( (string) $order->get_meta( self::META ) ?: '—' );
		}
	}
}
