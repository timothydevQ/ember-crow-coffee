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

