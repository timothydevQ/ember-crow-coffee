<?php
/**
 * Elementor widget: Coffee profile card (notes, roast meter, origin facts) for the current
 * product in Theme Builder templates, or any chosen coffee on a landing page.
 *
 * @package EmberElementor
 */

namespace Ember\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Coffee_Profile extends Widget_Base {

	public function get_name(): string {
		return 'ember-coffee-profile';
	}

	public function get_title(): string {
		return __( 'Coffee Profile', 'ember-elementor' );
	}

	public function get_icon(): string {
		return 'eicon-product-info';
	}

	public function get_categories(): array {
		return array( 'ember' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', array( 'label' => __( 'Coffee', 'ember-elementor' ) ) );
		$this->add_control(
			'product_id',
			array(
				'label' => __( 'Product ID (blank = current product)', 'ember-elementor' ),
				'type'  => Controls_Manager::NUMBER,
			)
		);
		$this->add_control(
			'show_facts',
			array(
				'label'   => __( 'Show origin facts', 'ember-elementor' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$s       = $this->get_settings_for_display();
		$product = ! empty( $s['product_id'] ) ? wc_get_product( (int) $s['product_id'] ) : ( $GLOBALS['product'] ?? null );
		$coffee  = $product instanceof \WC_Product && function_exists( 'ember_coffee' ) ? ember_coffee( $product ) : null;
		if ( ! $coffee ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Pick a coffee (or use on a product template).', 'ember-elementor' ) . '</p>';
			}
			return;
		}
		echo '<div class="ec-profile-card">';
		get_template_part( 'template-parts/coffee-summary', null, array( 'coffee' => $coffee ) );
		if ( 'yes' === $s['show_facts'] ) {
			get_template_part( 'template-parts/coffee-details', null, array( 'coffee' => $coffee ) );
		}
		echo '</div>';
	}
}
