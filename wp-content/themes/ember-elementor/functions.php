<?php
/**
 * Ember Elementor child theme.
 *
 * @package EmberElementor
 */

defined( 'ABSPATH' ) || exit;

define( 'EMBER_THEME_DIR', get_stylesheet_directory() );
define( 'EMBER_THEME_URI', get_stylesheet_directory_uri() );

require_once EMBER_THEME_DIR . '/inc/setup.php';
require_once EMBER_THEME_DIR . '/inc/assets.php';
require_once EMBER_THEME_DIR . '/inc/woocommerce.php';
require_once EMBER_THEME_DIR . '/inc/elementor/loader.php';
