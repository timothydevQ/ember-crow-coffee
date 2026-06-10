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
	}
};
?>
<footer class="ec-footer">
	<div class="ec-footer__inner">
		<div class="ec-footer__lead">
			<p class="ec-kicker"><?php esc_html_e( 'The roastery', 'ember-elementor' ); ?></p>
			<p class="ec-footer__pitch">
				<?php
				/* translators: %s: roast days */
				echo esc_html( sprintf( __( 'Small-batch coffee, roasted to order every %s and shipped the same afternoon.', 'ember-elementor' ), ember_roast_days_label() ) );
				?>
			</p>
			<address class="ec-footer__address">
				<?php echo esc_html( get_option( 'woocommerce_store_address', '88 Roaster Row' ) ); ?><br>
				<?php echo esc_html( trim( get_option( 'woocommerce_store_city', 'Howell' ) . ', MI ' . get_option( 'woocommerce_store_postcode', '' ) ) ); ?>
			</address>
		</div>

