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

	public static function profile( \WC_Product $p ): ?CoffeeProfile {
		return CoffeeProfile::from_array( get_post_meta( $p->get_parent_id() ?: $p->get_id(), self::META, true ) );
	}

	public static function is_coffee( \WC_Product $p ): bool {
		return null !== self::profile( $p );
	}

	public static function is_subscribable( \WC_Product $p ): bool {
		return 'yes' === get_post_meta( $p->get_parent_id() ?: $p->get_id(), '_ec_subscribable', true );
	}

	/** Bag weight in ounces (product weight is stored in oz). */
	public static function bag_oz( \WC_Product $p ): float {
		return (float) wc_get_weight( (float) $p->get_weight(), 'oz' );
	}

	public function tab( array $tabs ): array {
		$tabs['ec_coffee'] = array(
			'label'    => __( 'Coffee', 'ember-core' ),
			'target'   => 'ec_coffee_panel',
			'class'    => array(),
			'priority' => 62,
		);
		return $tabs;
	}

	public function panel(): void {
		global $post;
		$d = get_post_meta( $post->ID, self::META, true );
		$d = is_array( $d ) ? $d : array();
		echo '<div id="ec_coffee_panel" class="panel woocommerce_options_panel"><div class="options_group">';
		wp_nonce_field( 'ec_coffee', 'ec_coffee_nonce' );
		$processes = array( 'washed', 'natural', 'honey', 'wet-hulled', 'anaerobic', 'swiss water decaf', 'natural/washed' );
		woocommerce_wp_text_input(
			array(
				'id'    => 'ec_origin',
				'label' => __( 'Origin', 'ember-core' ),
				'value' => $d['origin'] ?? '',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'    => 'ec_region',
				'label' => __( 'Region / farm', 'ember-core' ),
				'value' => $d['region'] ?? '',
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => 'ec_process',
				'label'   => __( 'Process', 'ember-core' ),
				'value'   => $d['process'] ?? 'washed',
				'options' => array_combine( $processes, array_map( 'ucfirst', $processes ) ),
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => 'ec_roast',
				'label'   => __( 'Roast level', 'ember-core' ),
				'value'   => (string) ( $d['roast'] ?? 3 ),
				'options' => array_map( 'strval', CoffeeProfile::ROAST_LABELS ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'    => 'ec_altitude',
				'label' => __( 'Altitude (m)', 'ember-core' ),
				'type'  => 'number',
				'value' => (string) ( $d['altitude_m'] ?? '' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => 'ec_notes',
				'label'       => __( 'Tasting notes', 'ember-core' ),
				'value'       => implode( ', ', (array) ( $d['notes'] ?? array() ) ),
				'placeholder' => 'caramel, red apple, cocoa',
				'desc_tip'    => true,
				'description' => __( 'Up to 5, comma-separated.', 'ember-core' ),
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'    => 'ec_subscribable',
				'label' => __( 'Offer Subscribe & Save', 'ember-core' ),
				'value' => get_post_meta( $post->ID, '_ec_subscribable', true ) ?: 'no',
			)
		);
		echo '</div></div>';
	}

	public function save( \WC_Product $product ): void {
		if ( ! isset( $_POST['ec_coffee_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ec_coffee_nonce'] ) ), 'ec_coffee' ) ) {
			return;
		}
		$profile = CoffeeProfile::from_array(
			array(
				'origin'     => sanitize_text_field( wp_unslash( $_POST['ec_origin'] ?? '' ) ),
				'region'     => sanitize_text_field( wp_unslash( $_POST['ec_region'] ?? '' ) ),
				'process'    => sanitize_text_field( wp_unslash( $_POST['ec_process'] ?? '' ) ),
				'roast'      => absint( $_POST['ec_roast'] ?? 3 ),
				'altitude_m' => absint( $_POST['ec_altitude'] ?? 0 ),
				'notes'      => array_slice( array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_POST['ec_notes'] ?? '' ) ) ) ), 0, 5 ),
			)
		);
		if ( $profile ) {
			$product->update_meta_data( self::META, $profile->to_array() );
		}
		$product->update_meta_data( '_ec_subscribable', isset( $_POST['ec_subscribable'] ) ? 'yes' : 'no' );
	}
}
