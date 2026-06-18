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

