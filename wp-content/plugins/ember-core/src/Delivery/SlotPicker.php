<?php
/**
 * Delivery time-slot picker at checkout, capacity enforcement, and the driver's run sheet.
 *
 * Capacity race: two shoppers could pick the last slot at the same moment. The booking is
 * re-checked inside a MySQL named lock (GET_LOCK) per date+slot when the order is created,
 * so only one of them gets it; the other sees a clear error and picks again.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Delivery;

use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class SlotPicker {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'field' ), 3 );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 10, 2 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'book' ), 5, 3 );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'release' ) );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( $this, 'admin' ) );
		add_action( 'woocommerce_email_before_order_table', array( $this, 'email' ), 6, 3 );
	}

	private static function chosen_local(): bool {
		foreach ( (array) WC()->session?->get( 'chosen_shipping_methods', array() ) as $m ) {
			if ( str_starts_with( (string) $m, 'ember_local_delivery' ) ) {
				return true;
			}
		}
		return false;
	}

	/** @return array<string,int> */
	private function booked(): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT delivery_date, slot, COUNT(*) n FROM {$wpdb->prefix}ec_delivery_slots WHERE delivery_date >= %s GROUP BY delivery_date, slot", wp_date( 'Y-m-d' ) ), ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ $r['delivery_date'] . '|' . $r['slot'] ] = (int) $r['n'];
		}
		return $out;
	}

	public function field(): void {
		if ( ! self::chosen_local() ) {
			return;
		}
		$slots = $this->settings->slots()->available( $this->settings->now(), $this->booked() );
		echo '<fieldset class="ec-slots"><legend>' . esc_html__( 'Choose a delivery window', 'ember-core' ) . '</legend>';
		if ( ! $slots ) {
			echo '<p>' . esc_html__( 'All delivery windows are full — please choose shipping or pickup.', 'ember-core' ) . '</p></fieldset>';
			return;
		}
		echo '<div class="ec-slots__grid">';
		foreach ( array_slice( $slots, 0, 8 ) as $i => $s ) {
			$value = $s['date'] . '|' . $s['slot'];
			printf(
				'<label class="ec-slot"><input type="radio" name="ec_slot" value="%1$s" %2$s required><span class="ec-slot__day">%3$s</span><span class="ec-slot__time">%4$s–%5$s</span>%6$s</label>',
				esc_attr( $value ),
				checked( 0, $i, false ),
				esc_html( wp_date( 'D M j', strtotime( $s['date'] ) ) ),
				esc_html( $s['start'] ),
				esc_html( $s['end'] ),
				$s['remaining'] <= 2 ? '<span class="ec-slot__left">' . esc_html( sprintf( /* translators: %d: count */ _n( '%d spot left', '%d spots left', $s['remaining'], 'ember-core' ), $s['remaining'] ) ) . '</span>' : ''
			);
		}
		echo '</div></fieldset>';
	}

	/** @param array<string,mixed> $data */
	public function validate( array $data, \WP_Error $errors ): void {
		if ( ! self::chosen_local() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the checkout nonce.
		$raw             = sanitize_text_field( wp_unslash( $_POST['ec_slot'] ?? '' ) );
		[ $date, $slot ] = array_pad( explode( '|', $raw ), 2, '' );
		if ( ! $this->settings->slots()->is_available( $date, $slot, $this->settings->now(), $this->booked() ) ) {
			$errors->add( 'ec_slot', esc_html__( 'Please choose an available delivery window.', 'ember-core' ) );
		}
	}

	/**
	 * @param int       $order_id
	 * @param array     $posted
	 * @param \WC_Order $order
	 * @throws \Exception When the slot filled up a moment ago.
	 */
	public function book( $order_id, $posted, $order ): void {
		global $wpdb;
		if ( ! $order->has_shipping_method( 'ember_local_delivery' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		[ $date, $slot ] = array_pad( explode( '|', sanitize_text_field( wp_unslash( $_POST['ec_slot'] ?? '' ) ) ), 2, '' );
		$lock            = 'ec_slot_' . md5( $date . $slot );
		$wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) );
		try {
			if ( ! $this->settings->slots()->is_available( $date, $slot, $this->settings->now(), $this->booked() ) ) {
				throw new \Exception( esc_html__( 'That delivery window just filled up. Please pick another.', 'ember-core' ) );
			}
			$wpdb->replace(
				$wpdb->prefix . 'ec_delivery_slots',
				array(
					'order_id'      => $order_id,
					'delivery_date' => $date,
					'slot'          => $slot,
					'created_at'    => current_time( 'mysql', true ),
				)
			);
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
		$order->update_meta_data( '_ec_delivery', $date . '|' . $slot );
		$order->save();
	}

	public function release( int $order_id ): void {
		global $wpdb;
		$wpdb->delete( $wpdb->prefix . 'ec_delivery_slots', array( 'order_id' => $order_id ) );
	}

	private function label( \WC_Order $order ): string {
		[ $date, $slot ] = array_pad( explode( '|', (string) $order->get_meta( '_ec_delivery' ) ), 2, '' );
		$def             = ( (array) $this->settings->get( 'delivery_slots' ) )[ $slot ] ?? null;
		return $date && $def ? wp_date( 'l, M j', strtotime( $date ) ) . ', ' . $def[0] . '–' . $def[1] : '';
	}

	public function admin( \WC_Order $order ): void {
		$l = $this->label( $order );
		if ( $l ) {
			echo '<p><strong>🚐 ' . esc_html__( 'Van delivery:', 'ember-core' ) . '</strong> ' . esc_html( $l ) . '</p>';
		}
	}

	/** @param \WC_Order $order */
	public function email( $order, bool $sent_to_admin, bool $plain ): void {
		$l = $order instanceof \WC_Order ? $this->label( $order ) : '';
		if ( $l ) {
			/* translators: %s: window */
			$t = sprintf( __( 'Our van will deliver on %s.', 'ember-core' ), $l );
			echo $plain ? esc_html( $t ) . "\n" : '<p><strong>' . esc_html( $t ) . '</strong></p>';
		}
	}

	/** @return list<array{order:int,slot:string,name:string,address:string,phone:string}> Driver run sheet for a date. */
	public static function run_sheet( string $date ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT order_id, slot FROM {$wpdb->prefix}ec_delivery_slots WHERE delivery_date = %s ORDER BY slot", $date ), ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$o = wc_get_order( (int) $r['order_id'] );
			if ( $o ) {
				$out[] = array(
					'order'   => $o->get_id(),
					'slot'    => $r['slot'],
					'name'    => $o->get_formatted_shipping_full_name(),
					'address' => wp_strip_all_tags( str_replace( '<br/>', ', ', (string) $o->get_formatted_shipping_address() ) ),
					'phone'   => $o->get_billing_phone(),
				);
			}
		}
		return $out;
	}
}
