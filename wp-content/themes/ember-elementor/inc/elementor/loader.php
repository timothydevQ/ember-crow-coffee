<?php
/**
 * Elementor: "Ember" widget category, widgets, performance defaults.
 *
 * @package EmberElementor
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'elementor/elements/categories_registered',
	static fn( $m ) => $m->add_category(
		'ember',
		array(
			'title' => __( 'Ember & Crow', 'ember-elementor' ),
			'icon'  => 'eicon-cart',
		)
	)
);

add_action(
	'elementor/widgets/register',
	static function ( $w ): void {
		require_once __DIR__ . '/widgets/class-brew-calculator.php';
		require_once __DIR__ . '/widgets/class-roast-countdown.php';
		require_once __DIR__ . '/widgets/class-coffee-profile.php';
		$w->register( new \Ember\Elementor\Brew_Calculator() );
		$w->register( new \Ember\Elementor\Roast_Countdown() );
		$w->register( new \Ember\Elementor\Coffee_Profile() );
	}
);

add_action(
	'after_switch_theme',
	static function (): void {
		update_option( 'elementor_css_print_method', 'external' );
		update_option( 'elementor_experiment-e_optimized_markup', 'active' );
		update_option( 'elementor_experiment-e_font_icon_svg', 'active' );
		update_option( 'elementor_disable_color_schemes', 'yes' );
		update_option( 'elementor_disable_typography_schemes', 'yes' );
		update_option( 'elementor_google_font', '0' );
	}
);
