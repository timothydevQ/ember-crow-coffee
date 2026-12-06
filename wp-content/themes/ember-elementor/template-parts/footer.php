<?php
/**
 * Site footer: roastery details, link columns and the roast schedule.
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
			<p class="ec-footer__brand"><svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="M16 3c1.2 4.4-3.8 6.6-3.8 11.3 0 2.3 1.4 4 3.2 4.6-.8-2.6 1.1-4.4 2.6-6.4 1.8 2.4 4.9 4.5 4.9 8.4A6.9 6.9 0 0 1 16 27.8a6.9 6.9 0 0 1-6.9-6.9C9.1 12.5 17.3 10.4 16 3Z" fill="currentColor"/></svg><?php esc_html_e( 'Ember & Crow', 'ember-elementor' ); ?></p>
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

		<div class="ec-footer__col">
			<h2 class="ec-footer__heading"><?php esc_html_e( 'Shop', 'ember-elementor' ); ?></h2>
			<?php $ember_menu( 'ember-footer-shop' ); ?>
		</div>

		<div class="ec-footer__col">
			<h2 class="ec-footer__heading"><?php esc_html_e( 'Help', 'ember-elementor' ); ?></h2>
			<?php $ember_menu( 'ember-footer-help' ); ?>
		</div>

		<div class="ec-footer__col">
			<h2 class="ec-footer__heading"><?php esc_html_e( 'Roast schedule', 'ember-elementor' ); ?></h2>
			<dl class="ec-footer__facts">
				<div><dt><?php esc_html_e( 'Roast days', 'ember-elementor' ); ?></dt><dd><?php echo esc_html( ember_roast_days_label() ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Order by', 'ember-elementor' ); ?></dt><dd>
					<?php
					$ember_cutoff = (int) ember_setting( 'roast_cutoff_hour', 20 );
					/* translators: %s: time, e.g. 8 pm */
					echo esc_html( sprintf( __( '%s the night before', 'ember-elementor' ), gmdate( 'g a', gmmktime( $ember_cutoff, 0, 0 ) ) ) );
					?>
				</dd></div>
				<div><dt><?php esc_html_e( 'Free shipping', 'ember-elementor' ); ?></dt><dd>
					<?php
					/* translators: %s: amount */
					echo esc_html( sprintf( __( 'Over %s, and on every subscription', 'ember-elementor' ), wp_strip_all_tags( wc_price( (float) ember_setting( 'free_shipping_subtotal', 45 ), array( 'decimals' => 0 ) ) ) ) );
					?>
				</dd></div>
			</dl>
		</div>
	</div>

	<div class="ec-footer__base">
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php esc_html_e( 'Ember & Crow Coffee Roasters. A fictional store built as a portfolio project.', 'ember-elementor' ); ?></p>
		<p><?php esc_html_e( 'Photography: Pexels contributors', 'ember-elementor' ); ?></p>
	</div>
</footer>
