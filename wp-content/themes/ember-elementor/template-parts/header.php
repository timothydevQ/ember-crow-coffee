<?php
/**
 * Site header: wordmark, primary navigation, live roast status and bag.
 *
 * The roast status is identical HTML for every visitor (page-cache safe); src/js/countdown.js
 * fills in the next roast day and time left from the roast calendar config.
 *
 * @package EmberElementor
 */

defined( 'ABSPATH' ) || exit;

$ember_fallback_nav = static function (): void {
	echo '<ul class="ec-nav__list">';
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		echo '<li><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Shop all', 'ember-elementor' ) . '</a></li>';
	}
	echo '<li><a href="' . esc_url( home_url( '/brew-guide/' ) ) . '">' . esc_html__( 'Brew guide', 'ember-elementor' ) . '</a></li>';
	echo '<li><a href="' . esc_url( home_url( '/wholesale/' ) ) . '">' . esc_html__( 'Wholesale', 'ember-elementor' ) . '</a></li>';
	echo '</ul>';
};
?>
<header class="ec-header" data-ec-header>
	<div class="ec-header__inner">
		<a class="ec-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<svg class="ec-brand__mark" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="M16 3c1.2 4.4-3.8 6.6-3.8 11.3 0 2.3 1.4 4 3.2 4.6-.8-2.6 1.1-4.4 2.6-6.4 1.8 2.4 4.9 4.5 4.9 8.4A6.9 6.9 0 0 1 16 27.8a6.9 6.9 0 0 1-6.9-6.9C9.1 12.5 17.3 10.4 16 3Z" fill="currentColor"/></svg>
			<span class="ec-brand__name"><?php esc_html_e( 'Ember & Crow', 'ember-elementor' ); ?></span>
		</a>

		<nav class="ec-nav" id="ec-nav" aria-label="<?php esc_attr_e( 'Primary', 'ember-elementor' ); ?>" data-ec-nav>
			<?php
			if ( has_nav_menu( 'ember-primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'ember-primary',
						'container'      => false,
						'menu_class'     => 'ec-nav__list',
						'depth'          => 1,
					)
				);
			} else {
				$ember_fallback_nav();
			}
			?>
		</nav>

