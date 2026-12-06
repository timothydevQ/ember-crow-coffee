<?php
/**
 * "Invoice (Net 30)" payment gateway — only for approved wholesale accounts within their credit
 * limit and with no overdue invoices. Orders go to processing (so they roast on schedule), the
 * invoice is tracked as order meta, and Invoices sends reminders until it's marked paid.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Wholesale;

defined( 'ABSPATH' ) || exit;

class NetTermsGateway extends \WC_Payment_Gateway {

	public function __construct() {
		$this->id                 = 'ember_net_terms';
		$this->method_title       = __( 'Invoice (Net terms)', 'ember-core' );
		$this->method_description = __( 'Approved wholesale accounts pay by invoice within the configured terms, subject to their credit limit.', 'ember-core' );
		$this->has_fields         = true;
		$this->supports           = array( 'products' );
		$this->init_form_fields();
		$this->init_settings();
		$this->title       = (string) $this->get_option( 'title', 'Invoice (Net 30)' );
		$this->description = (string) $this->get_option( 'description' );
		$this->enabled     = (string) $this->get_option( 'enabled', 'no' );
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		// Renewals for wholesale subscribers are invoiced automatically.
		add_filter( 'ember_collect_renewal_payment', array( $this, 'collect_renewal' ), 10, 2 );
	}

	public function init_form_fields(): void {
		$this->form_fields = array(
			'enabled'     => array(
				'title'   => __( 'Enable', 'ember-core' ),
				'type'    => 'checkbox',
				'default' => 'no',
			),
			'title'       => array(
				'title'   => __( 'Title', 'ember-core' ),
				'type'    => 'text',
				'default' => 'Invoice (Net 30)',
			),
			'description' => array(
				'title'   => __( 'Description', 'ember-core' ),
				'type'    => 'textarea',
				'default' => __( 'We\'ll email an invoice with the shipment. Pay by ACH or check within 30 days.', 'ember-core' ),
			),
			'terms_days'  => array(
				'title'   => __( 'Terms (days)', 'ember-core' ),
				'type'    => 'number',
				'default' => '30',
			),
		);
	}

	/** @return array{allowed:bool,reason:string,available:float} */
	public static function eligibility( int $user_id, float $order_total ): array {
		return CreditPolicy::can_use_terms(
			Accounts::is_wholesale( $user_id ),
			Accounts::credit_limit( $user_id ),
			Invoices::outstanding( $user_id ),
			$order_total,
			Invoices::overdue_count( $user_id )
		);
	}

	public function is_available(): bool {
		if ( ! parent::is_available() || ! is_user_logged_in() || ! Accounts::is_wholesale() ) {
			return false;
		}
		$total = WC()->cart ? (float) WC()->cart->get_total( 'edit' ) : 0.0;
		return self::eligibility( get_current_user_id(), $total )['allowed'];
	}

	public function payment_fields(): void {
		$e = self::eligibility( get_current_user_id(), WC()->cart ? (float) WC()->cart->get_total( 'edit' ) : 0.0 );
		echo wp_kses_post( wpautop( $this->description ) );
		/* translators: %s: amount */
		echo '<p class="ec-credit">' . esc_html( sprintf( __( 'Available credit: %s', 'ember-core' ), wp_strip_all_tags( wc_price( $e['available'] ) ) ) ) . '</p>';
		woocommerce_form_field(
			'ec_po_number',
			array(
				'type'              => 'text',
				'label'             => __( 'PO number (optional)', 'ember-core' ),
				'custom_attributes' => array( 'maxlength' => 40 ),
			)
		);
	}

	/** @param int $order_id */
	public function process_payment( $order_id ): array {
		$order = wc_get_order( $order_id );
		$e     = self::eligibility( (int) $order->get_customer_id(), (float) $order->get_total() );
		if ( ! $e['allowed'] ) {
			wc_add_notice( esc_html( $e['reason'] ), 'error' );
			return array( 'result' => 'failure' );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the checkout nonce.
		$po = sanitize_text_field( wp_unslash( $_POST['ec_po_number'] ?? '' ) );
		Invoices::open( $order, (int) $this->get_option( 'terms_days', 30 ), $po );
		$order->update_status( 'processing', 'Invoiced on Net terms.' );
		WC()->cart->empty_cart();
		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	public function collect_renewal( bool $paid, \WC_Order $order ): bool {
		if ( $paid || ! Accounts::is_wholesale( (int) $order->get_customer_id() ) ) {
			return $paid;
		}
		if ( ! self::eligibility( (int) $order->get_customer_id(), (float) $order->get_total() )['allowed'] ) {
			return false;
		}
		$order->set_payment_method( $this );
		Invoices::open( $order, (int) $this->get_option( 'terms_days', 30 ), 'SUB' );
		$order->update_status( 'processing', 'Subscription renewal invoiced on Net terms.' );
		return true;
	}
}
