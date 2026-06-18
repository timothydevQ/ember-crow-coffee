<?php
/**
 * Homepage. Copy that quotes store rules (roast days, discount, free-shipping threshold)
 * reads them from the `ember_core` settings so it cannot drift from what checkout enforces.
 * Images are seeded by scripts/catalog/seed.php; sections degrade to text if one is missing.
 *
 * @package EmberElementor
 */

defined( 'ABSPATH' ) || exit;

get_header();

$ember_discount  = (int) ember_setting( 'subscription_discount', 10 );
$ember_free_ship = wp_strip_all_tags( wc_price( (float) ember_setting( 'free_shipping_subtotal', 45 ), array( 'decimals' => 0 ) ) );
$ember_shop_url  = wc_get_page_permalink( 'shop' );
?>
<main id="content" class="ec-home">

	<section class="ec-hero" aria-labelledby="ec-hero-title">
		<?php echo ember_site_image_tag( 'hero-roaster', array( 'class' => 'ec-hero__media', 'sizes' => '100vw', 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?>
		<div class="ec-hero__inner">
			<div class="ec-hero__copy">
				<p class="ec-kicker"><?php esc_html_e( 'Small-batch roastery · Howell, Michigan', 'ember-elementor' ); ?></p>
				<h1 id="ec-hero-title" class="ec-display ec-hero__title"><?php esc_html_e( 'Roasted to order.', 'ember-elementor' ); ?><br><span><?php esc_html_e( 'Shipped the same day.', 'ember-elementor' ); ?></span></h1>
				<p class="ec-hero__lede">
					<?php
					/* translators: %s: roast days */
					echo esc_html( sprintf( __( 'We roast every %s, only what has been ordered, and it leaves the roastery that afternoon. Your coffee arrives days old, not months.', 'ember-elementor' ), ember_roast_days_label() ) );
					?>
				</p>
				<div class="ec-actions">
					<a class="ec-btn ec-btn--primary" href="<?php echo esc_url( $ember_shop_url ); ?>"><?php esc_html_e( 'Shop coffee', 'ember-elementor' ); ?></a>
					<a class="ec-btn ec-btn--ghost" href="#subscribe">
						<?php
						/* translators: %d: percent */
						echo esc_html( sprintf( __( 'Subscribe & save %d%%', 'ember-elementor' ), $ember_discount ) );
						?>
					</a>
				</div>
			</div>

			<aside class="ec-roastcard" data-ec-countdown aria-label="<?php esc_attr_e( 'Next roast', 'ember-elementor' ); ?>">
				<p class="ec-roastcard__label"><span class="ec-status__dot" aria-hidden="true"></span><?php esc_html_e( 'Next roast', 'ember-elementor' ); ?></p>
				<p class="ec-roastcard__day" data-ec-countdown-day><?php echo esc_html( ember_roast_days_label() ); ?></p>
				<p class="ec-roastcard__clock" data-ec-countdown-clock aria-hidden="true">&nbsp;</p>
				<p class="ec-roastcard__note" data-ec-countdown-deadline><?php esc_html_e( 'Order the night before to make the batch.', 'ember-elementor' ); ?></p>
			</aside>
		</div>
	</section>

	<section class="ec-facts-bar" aria-label="<?php esc_attr_e( 'How we work', 'ember-elementor' ); ?>">
		<dl class="ec-facts-bar__inner">
			<div><dt><?php esc_html_e( 'Roast days', 'ember-elementor' ); ?></dt><dd><?php echo esc_html( str_replace( ' & ', ' + ', ember_roast_days_label() ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Peak flavour', 'ember-elementor' ); ?></dt><dd><?php esc_html_e( '4–21 days', 'ember-elementor' ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Subscriptions', 'ember-elementor' ); ?></dt><dd>
				<?php
				/* translators: %d: percent */
				echo esc_html( sprintf( __( '%d%% off, ships free', 'ember-elementor' ), $ember_discount ) );
				?>
			</dd></div>
			<div><dt><?php esc_html_e( 'Free shipping', 'ember-elementor' ); ?></dt><dd>
				<?php
				/* translators: %s: amount */
				echo esc_html( sprintf( __( 'Orders over %s', 'ember-elementor' ), $ember_free_ship ) );
				?>
			</dd></div>
		</dl>
	</section>

