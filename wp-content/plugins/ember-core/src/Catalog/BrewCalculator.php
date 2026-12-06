<?php
/**
 * [ember_brew_calculator] — interactive ratio calculator (also wrapped by an Elementor widget).
 * Content marketing that ranks ("coffee to water ratio") and sends people to the shop.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Catalog;

defined( 'ABSPATH' ) || exit;

final class BrewCalculator {

	public function register(): void {
		add_shortcode( 'ember_brew_calculator', array( $this, 'render' ) );
	}

	public function render( $atts = array() ): string {
		$atts = shortcode_atts( array( 'method' => 'pour_over' ), (array) $atts );
		wp_enqueue_script(
			'ember-brew',
			EMBER_URL . 'assets/js/brew-calculator.js',
			array(),
			EMBER_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script( 'ember-brew', 'EmberBrew', array( 'methods' => BrewRatio::to_json_config() ) );
		wp_enqueue_style( 'ember', EMBER_URL . 'assets/css/ember.css', array(), EMBER_VERSION );

		$options = '';
		foreach ( BrewRatio::METHODS as $key => [ $label ] ) {
			$options .= sprintf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $atts['method'], $key, false ), esc_html( $label ) );
		}
		return '<form class="ec-brew" data-ec-brew onsubmit="return false">
			<label>' . esc_html__( 'Brew method', 'ember-core' ) . ' <select name="method">' . $options . '</select></label>
			<label>' . esc_html__( 'Coffee (g)', 'ember-core' ) . ' <input type="number" name="coffee" min="5" max="200" step="1" inputmode="decimal"></label>
			<label>' . esc_html__( 'Water (g / ml)', 'ember-core' ) . ' <input type="number" name="water" min="30" max="3000" step="5" inputmode="decimal"></label>
			<output class="ec-brew__ratio" aria-live="polite"></output>
		</form>';
	}
}
