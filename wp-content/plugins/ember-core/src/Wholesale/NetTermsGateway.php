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
			'enabled'     => array( 'title' => __( 'Enable', 'ember-core' ), 'type' => 'checkbox', 'default' => 'no' ),
			'title'       => array( 'title' => __( 'Title', 'ember-core' ), 'type' => 'text', 'default' => 'Invoice (Net 30)' ),
			'description' => array( 'title' => __( 'Description', 'ember-core' ), 'type' => 'textarea', 'default' => __( 'We\'ll email an invoice with the shipment. Pay by ACH or check within 30 days.', 'ember-core' ) ),
			'terms_days'  => array( 'title' => __( 'Terms (days)', 'ember-core' ), 'type' => 'number', 'default' => '30' ),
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

