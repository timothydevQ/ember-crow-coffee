<?php
/**
 * Site footer: roastery details, link columns and an oversized wordmark.
 *
 * @package EmberElementor
 */

defined( 'ABSPATH' ) || exit;

$ember_menu = static function ( string $location ): void {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => false,
				'menu_class'     => 'ec-footer__links',
				'depth'          => 1,
			)
		);
