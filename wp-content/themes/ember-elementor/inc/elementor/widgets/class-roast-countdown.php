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

