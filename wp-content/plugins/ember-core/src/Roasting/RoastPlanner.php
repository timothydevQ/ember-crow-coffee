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
				'meta_value' => $date,            // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				/** @var \WC_Order_Item_Product $item */
				$p = $item->get_product();
				if ( $p && CoffeeAdmin::is_coffee( $p ) ) {
					$lines[] = array(
						'coffee' => wc_get_product( $p->get_parent_id() ?: $p->get_id() )->get_name(),
						'bag_oz' => CoffeeAdmin::bag_oz( $p ),
						'qty'    => (int) $item->get_quantity(),
						'grind'  => (string) ( $item->get_meta( 'grind' ) ?: $item->get_meta( 'pa_grind' ) ?: 'Whole bean' ),
					);
				}
			}
		}
		// Renewals scheduled for this roast that haven't become orders yet.
		$subs = $wpdb->get_results( $wpdb->prepare( "SELECT product_id, variation_id, qty, grind FROM {$wpdb->prefix}ec_subscriptions WHERE status = 'active' AND next_renewal = %s", $date ), ARRAY_A );
		foreach ( (array) $subs as $s ) {
			$p = wc_get_product( (int) ( $s['variation_id'] ?: $s['product_id'] ) );
			if ( $p ) {
				$lines[] = array(
					'coffee' => wc_get_product( (int) $s['product_id'] )->get_name(),
					'bag_oz' => CoffeeAdmin::bag_oz( $p ),
					'qty'    => (int) $s['qty'],
					'grind'  => (string) $s['grind'],
				);
			}
		}
		return $lines;
	}

	public function render(): void {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$next = $this->settings->roasts()->next_roast( $this->settings->now()->modify( '-1 day' ) )->format( 'Y-m-d' );
		$date = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only date filter.
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			$date = $next;
		}
		$plan = ( new RoastPlan() )->aggregate( $this->lines_for( $date ) );

		echo '<div class="wrap"><h1>' . esc_html__( 'Roast Planner', 'ember-core' ) . '</h1>';
		echo '<form method="get"><input type="hidden" name="page" value="ember-roast-planner"><input type="date" name="date" value="' . esc_attr( $date ) . '"> ';
		submit_button( __( 'Show', 'ember-core' ), 'secondary', '', false );
		echo ' <button type="button" class="button" onclick="window.print()">' . esc_html__( 'Print', 'ember-core' ) . '</button></form>';

		if ( ! $plan ) {
			echo '<p>' . esc_html__( 'Nothing to roast for this date yet.', 'ember-core' ) . '</p></div>';
			return;
		}
		echo '<table class="widefat striped" style="margin-top:1em"><thead><tr>';
		foreach ( array( 'Coffee', 'Bags', 'Roasted (g)', 'Green to weigh (g)', 'Batches', 'Grind' ) as $h ) {
			echo '<th>' . esc_html( $h ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		$total_green = 0;
		foreach ( $plan as $coffee => $row ) {
			$total_green += $row['green_g'];
			$grinds       = implode( ', ', array_map( static fn( $g, $n ) => "{$n}× {$g}", array_keys( $row['grinds'] ), $row['grinds'] ) );
			printf( '<tr><td><strong>%s</strong></td><td>%d</td><td>%s</td><td>%s</td><td>%d</td><td>%s</td></tr>', esc_html( $coffee ), (int) $row['bags'], esc_html( number_format_i18n( $row['roasted_g'] ) ), esc_html( number_format_i18n( $row['green_g'] ) ), (int) $row['batches'], esc_html( $grinds ) );
		}
		echo '</tbody><tfoot><tr><th colspan="3">' . esc_html__( 'Total green coffee', 'ember-core' ) . '</th><th colspan="3">' . esc_html( number_format_i18n( $total_green / 1000, 1 ) ) . ' kg</th></tr></tfoot></table>';
		echo '<p class="description">' . esc_html__( 'Includes paid orders stamped for this roast and active subscriptions renewing that day. Assumes 15% roast loss and a 3% buffer.', 'ember-core' ) . '</p></div>';
	}
}
