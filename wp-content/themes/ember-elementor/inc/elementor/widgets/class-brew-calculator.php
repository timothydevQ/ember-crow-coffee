<?php
/**
 * Elementor widget: Brew ratio calculator.
 *
 * @package EmberElementor
 */

namespace Ember\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Brew_Calculator extends Widget_Base {

	public function get_name(): string {
		return 'ember-brew-calculator';
	}

	public function get_title(): string {
		return __( 'Brew Calculator', 'ember-elementor' );
	}

	public function get_icon(): string {
		return 'eicon-number-field';
	}

	public function get_categories(): array {
		return array( 'ember' );
	}

	public function get_keywords(): array {
		return array( 'coffee', 'ratio', 'brew', 'calculator' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', array( 'label' => __( 'Calculator', 'ember-elementor' ) ) );
		$this->add_control(
			'method',
			array(
				'label'   => __( 'Default method', 'ember-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'pour_over',
				'options' => array(
					'pour_over'    => 'Pour over',
					'drip'         => 'Drip',
					'french_press' => 'French press',
					'aeropress'    => 'AeroPress',
					'moka'         => 'Moka pot',
					'espresso'     => 'Espresso',
				),
			)
		);
		$this->add_control(
			'heading',
			array(
				'label'   => __( 'Heading', 'ember-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Dial in your cup', 'ember-elementor' ),
			)
		);
		$this->end_controls_section();
		$this->start_controls_section(
			'style',
			array(
				'label' => __( 'Box', 'ember-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Background', 'ember-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .ec-brew' => 'background: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		if ( $s['heading'] ) {
			echo '<h3 class="ec-brew__title">' . esc_html( $s['heading'] ) . '</h3>';
		}
		echo do_shortcode( '[ember_brew_calculator method="' . esc_attr( $s['method'] ) . '"]' );
	}
}
