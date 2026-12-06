<?php
/**
 * Announcement bar (next roast + shipping threshold) and site header: wordmark, navigation, account, bag.
 *
 * The announcement is identical HTML for every visitor (page-cache safe); src/js/countdown.js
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
<div class="ec-announce" data-ec-countdown>
	<div class="ec-announce__inner">
		<?php
		/* translators: %s: roast days, e.g. "Monday & Thursday" */
		$ember_roasting = sprintf( __( 'Roasted to order every %s', 'ember-elementor' ), ember_roast_days_label() );
		?>
		<p class="ec-announce__long" data-ec-countdown-text><?php echo esc_html( $ember_roasting ); ?></p>
		<p class="ec-announce__short" data-ec-countdown-short><?php echo esc_html( $ember_roasting ); ?></p>
		<p class="ec-announce__extra">
			<?php
			/* translators: %s: amount */
			echo esc_html( sprintf( __( 'Free shipping over %s', 'ember-elementor' ), wp_strip_all_tags( wc_price( (float) ember_setting( 'free_shipping_subtotal', 45 ), array( 'decimals' => 0 ) ) ) ) );
			?>
		</p>
	</div>
</div>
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

		<div class="ec-header__tools">
			<?php if ( function_exists( 'wc_get_account_endpoint_url' ) ) : ?>
				<a class="ec-header__link" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php is_user_logged_in() ? esc_html_e( 'Account', 'ember-elementor' ) : esc_html_e( 'Sign in', 'ember-elementor' ); ?></a>
			<?php endif; ?>
			<?php echo function_exists( 'ember_cart_link' ) ? ember_cart_link() : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			<button class="ec-menu-toggle" type="button" aria-expanded="false" aria-controls="ec-nav" data-ec-menu-toggle>
				<span class="ec-menu-toggle__bars" aria-hidden="true"></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'ember-elementor' ); ?></span>
			</button>
		</div>
	</div>
</header>
