<?php
/**
 * Net-terms invoice tracking on orders (HPOS-safe meta) + reminders + "mark paid" in wp-admin.
 *
 *   _ec_invoice_status  open | paid
 *   _ec_invoice_due     Y-m-d
 *   _ec_po_number       customer PO
 *
 * @package Ember\Core
 */

namespace Ember\Core\Wholesale;

use Ember\Core\Support\Installer;

defined( 'ABSPATH' ) || exit;

final class Invoices {

	public function register(): void {
		add_action( Installer::INVOICE_HOOK, array( $this, 'remind' ) );
		add_filter( 'woocommerce_order_actions', array( $this, 'action' ), 10, 2 );
		add_action( 'woocommerce_order_action_ec_mark_invoice_paid', array( $this, 'mark_paid' ) );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'panel' ) );
		add_action( 'woocommerce_email_after_order_table', array( $this, 'email' ), 10, 3 );
	}

