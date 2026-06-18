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

