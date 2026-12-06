<?php
/**
 * Elementor widget: "Next roast" countdown card. Static placeholder + live JS countdown from the
 * roast calendar, so the page stays fully cacheable.
 *
 * @package EmberElementor
 */

namespace Ember\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Roast_Countdown extends Widget_Base {

	public function get_name(): string {
		return 'ember-roast-countdown';
	}

	public function get_title(): string {
		return __( 'Roast Countdown', 'ember-elementor' );
	}

	public function get_icon(): string {
		return 'eicon-countdown';
	}

	public function get_categories(): array {
		return array( 'ember' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', array( 'label' => __( 'Text', 'ember-elementor' ) ) );
		$this->add_control(
			'eyebrow',
			array(
				'label'   => __( 'Eyebrow', 'ember-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Fresh from the roaster', 'ember-elementor' ),
			)
		);
		$this->add_control(
			'fallback',
			array(
				'label'   => __( 'Fallback', 'ember-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'We roast every Monday and Thursday.', 'ember-elementor' ),
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		echo '<div class="ec-countdown-card" data-ec-countdown>';
		if ( $s['eyebrow'] ) {
			echo '<p class="ec-countdown-card__eyebrow">' . esc_html( $s['eyebrow'] ) . '</p>';
		}
		echo '<p class="ec-countdown-card__text" data-ec-countdown-text>' . esc_html( $s['fallback'] ) . '</p>';
		echo '<p class="ec-countdown-card__clock" data-ec-countdown-clock aria-hidden="true"></p></div>';
	}
}
