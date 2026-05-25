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

