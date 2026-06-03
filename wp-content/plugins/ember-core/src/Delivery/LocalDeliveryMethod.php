<?php
/**
 * "Roastery van" local delivery — only for allow-listed ZIP codes; the customer picks a
 * time slot at checkout (SlotPicker). Free over the free-shipping threshold.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Delivery;

use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

class LocalDeliveryMethod extends \WC_Shipping_Method {

	/** @param int $instance_id */
	public function __construct( $instance_id = 0 ) {
		$this->id                   = 'ember_local_delivery';
		$this->instance_id          = absint( $instance_id );
		$this->method_title         = __( 'Roastery van (local delivery)', 'ember-core' );
		$this->method_description   = __( 'Scheduled time-slot delivery for nearby ZIP codes.', 'ember-core' );
		$this->supports             = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );
		$this->instance_form_fields = array(
			'title' => array( 'title' => __( 'Title', 'ember-core' ), 'type' => 'text', 'default' => __( 'Local delivery by our van', 'ember-core' ) ),
			'cost'  => array( 'title' => __( 'Cost', 'ember-core' ), 'type' => 'price', 'default' => '4' ),
		);
		$this->init_settings();
		$this->title   = (string) $this->get_option( 'title' );
		$this->enabled = 'yes';
		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	public static function zip_allowed( string $zip, array $allow ): bool {
		return in_array( substr( preg_replace( '/\D/', '', $zip ), 0, 5 ), array_map( 'strval', $allow ), true );
	}

