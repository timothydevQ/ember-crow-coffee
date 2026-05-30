<?php
/**
 * "Roastery shipping" — weight-tier parcel rates; free for subscription orders and retail
 * orders over the threshold. Label states when the coffee is roasted and shipped.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Shipping;

use Ember\Core\Subscriptions\ProductOption;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

class WeightRateMethod extends \WC_Shipping_Method {

	/** @param int $instance_id */
	public function __construct( $instance_id = 0 ) {
		$this->id                   = 'ember_weight_rate';
		$this->instance_id          = absint( $instance_id );
		$this->method_title         = __( 'Roastery shipping', 'ember-core' );
		$this->method_description   = __( 'Weight-tier parcel rates. Free for subscriptions and orders over the threshold.', 'ember-core' );
		$this->supports             = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );
		$this->instance_form_fields = array(
			'title' => array( 'title' => __( 'Title', 'ember-core' ), 'type' => 'text', 'default' => __( 'Shipping', 'ember-core' ) ),
		);
		$this->init_settings();
		$this->title   = (string) $this->get_option( 'title' );
		$this->enabled = 'yes';
		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/** @param array<string,mixed> $package */
	public function calculate_shipping( $package = array() ): void {
		$oz = 0.0;
		foreach ( (array) $package['contents'] as $line ) {
			$p = $line['data'] ?? null;
			if ( $p instanceof \WC_Product && $p->needs_shipping() ) {
				$oz += (float) wc_get_weight( (float) $p->get_weight(), 'oz' ) * (int) $line['quantity'];
			}
