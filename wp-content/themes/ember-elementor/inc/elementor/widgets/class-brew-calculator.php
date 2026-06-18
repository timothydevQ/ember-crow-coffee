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

