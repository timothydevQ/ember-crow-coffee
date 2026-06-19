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

	<section class="ec-section" aria-labelledby="ec-menu-title">
		<header class="ec-section__head">
			<p class="ec-index">01</p>
			<h2 id="ec-menu-title" class="ec-display ec-section__title"><?php esc_html_e( 'On the roaster this week', 'ember-elementor' ); ?></h2>
			<a class="ec-link-arrow" href="<?php echo esc_url( $ember_shop_url ); ?>"><?php esc_html_e( 'All coffee', 'ember-elementor' ); ?></a>
		</header>
		<?php echo do_shortcode( '[products category="single-origin,blends" limit="6" columns="3" orderby="menu_order" order="ASC"]' ); ?>
	</section>

	<section class="ec-split" aria-labelledby="ec-process-title">
		<?php $ember_tag = ember_site_image_tag( 'roastery-cooling', array( 'alt' => __( 'Freshly roasted beans being emptied from the cooling tray', 'ember-elementor' ), 'sizes' => '(min-width: 900px) 50vw, 100vw' ) ); ?>
		<?php if ( $ember_tag ) : ?>
			<figure class="ec-split__media"><?php echo $ember_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?></figure>
		<?php endif; ?>
		<div class="ec-split__body">
			<p class="ec-index">02</p>
			<h2 id="ec-process-title" class="ec-display ec-section__title"><?php esc_html_e( 'From the drum to your door', 'ember-elementor' ); ?></h2>
			<ol class="ec-steps">
				<li>
					<h3><?php esc_html_e( 'You order', 'ember-elementor' ); ?></h3>
					<p>
						<?php
						/* translators: %s: cutoff time, e.g. 8 pm */
						echo esc_html( sprintf( __( 'Orders close at %s the night before each roast. The roast plan is built from them, so we only roast what has been bought.', 'ember-elementor' ), gmdate( 'g a', gmmktime( (int) ember_setting( 'roast_cutoff_hour', 20 ), 0, 0 ) ) ) );
						?>
					</p>
				</li>
				<li>
					<h3><?php esc_html_e( 'We roast', 'ember-elementor' ); ?></h3>
					<p>
						<?php
						/* translators: %s: roast days */
						echo esc_html( sprintf( __( 'Every %s morning, in small batches, each coffee to its own profile.', 'ember-elementor' ), ember_roast_days_label() ) );
						?>
					</p>
				</li>
				<li>
					<h3><?php esc_html_e( 'It ships', 'ember-elementor' ); ?></h3>
					<p><?php esc_html_e( 'Bagged with a one-way valve, stamped with the roast date and out the door that afternoon.', 'ember-elementor' ); ?></p>
				</li>
				<li>
					<h3><?php esc_html_e( 'You brew', 'ember-elementor' ); ?></h3>
					<p><?php esc_html_e( 'It lands a few days off roast, right as it opens up, and stays at its best for about three weeks.', 'ember-elementor' ); ?></p>
				</li>
			</ol>
		</div>
	</section>

	<section class="ec-subscribe" id="subscribe" aria-labelledby="ec-sub-title">
		<div class="ec-subscribe__inner">
			<div class="ec-subscribe__body">
				<p class="ec-index">03</p>
				<h2 id="ec-sub-title" class="ec-display ec-section__title">
					<?php
					/* translators: %d: percent */
					echo esc_html( sprintf( __( 'Never run out. Save %d%% on every bag.', 'ember-elementor' ), $ember_discount ) );
					?>
				</h2>
				<p class="ec-subscribe__lede"><?php esc_html_e( 'Choose any coffee on its product page and pick "Subscribe". A fresh bag arrives on your schedule, roasted for you that week.', 'ember-elementor' ); ?></p>
				<ul class="ec-ticks">
					<li><?php esc_html_e( 'Every 1, 2, 3 or 4 weeks', 'ember-elementor' ); ?></li>
					<li><?php esc_html_e( 'Free shipping on every delivery', 'ember-elementor' ); ?></li>
					<li><?php esc_html_e( 'Reminder email 3 days before, with one-click skip or pause', 'ember-elementor' ); ?></li>
					<li><?php esc_html_e( 'Change grind or frequency, or cancel, from your account', 'ember-elementor' ); ?></li>
				</ul>
				<a class="ec-btn ec-btn--dark" href="<?php echo esc_url( $ember_shop_url ); ?>"><?php esc_html_e( 'Choose your coffee', 'ember-elementor' ); ?></a>
			</div>
			<?php $ember_tag = ember_site_image_tag( 'kraft-bag', array( 'alt' => __( 'A kraft coffee bag held in two hands', 'ember-elementor' ), 'sizes' => '(min-width: 900px) 45vw, 100vw' ) ); ?>
			<?php if ( $ember_tag ) : ?>
				<figure class="ec-subscribe__media"><?php echo $ember_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?></figure>
			<?php endif; ?>
		</div>
	</section>

	<section class="ec-section" aria-labelledby="ec-gear-title">
		<header class="ec-section__head">
			<p class="ec-index">04</p>
			<h2 id="ec-gear-title" class="ec-display ec-section__title"><?php esc_html_e( 'Brew gear', 'ember-elementor' ); ?></h2>
			<?php
			$ember_gear = get_term_by( 'slug', 'gear', 'product_cat' );
			if ( $ember_gear ) :
				?>
				<a class="ec-link-arrow" href="<?php echo esc_url( get_term_link( $ember_gear ) ); ?>"><?php esc_html_e( 'All gear', 'ember-elementor' ); ?></a>
			<?php endif; ?>
		</header>
		<?php echo do_shortcode( '[products category="gear" limit="4" columns="4" orderby="menu_order" order="ASC"]' ); ?>
	</section>

	<section class="ec-brew-band" aria-labelledby="ec-brew-title">
		<div class="ec-brew-band__inner">
			<div class="ec-brew-band__body">
				<p class="ec-index">05</p>
				<h2 id="ec-brew-title" class="ec-display ec-section__title"><?php esc_html_e( 'Dial it in', 'ember-elementor' ); ?></h2>
				<p><?php esc_html_e( 'Most bad coffee at home is a ratio problem. Pick a method and a dose; the calculator gives you the water.', 'ember-elementor' ); ?></p>
				<?php echo do_shortcode( '[ember_brew_calculator]' ); ?>
				<a class="ec-link-arrow" href="<?php echo esc_url( home_url( '/brew-guide/' ) ); ?>"><?php esc_html_e( 'Read the brew guide', 'ember-elementor' ); ?></a>
			</div>
			<?php $ember_tag = ember_site_image_tag( 'brew-chemex', array( 'alt' => __( 'Water poured from a kettle into a pour-over brewer', 'ember-elementor' ), 'sizes' => '(min-width: 900px) 40vw, 100vw' ) ); ?>
			<?php if ( $ember_tag ) : ?>
				<figure class="ec-brew-band__media"><?php echo $ember_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?></figure>
			<?php endif; ?>
		</div>
	</section>

	<section class="ec-wholesale" aria-labelledby="ec-ws-title">
		<?php echo ember_site_image_tag( 'roaster-at-work', array( 'class' => 'ec-wholesale__media', 'sizes' => '100vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?>
		<div class="ec-wholesale__inner">
			<p class="ec-kicker"><?php esc_html_e( 'Wholesale', 'ember-elementor' ); ?></p>
			<h2 id="ec-ws-title" class="ec-display ec-section__title"><?php esc_html_e( 'Pour it at your café', 'ember-elementor' ); ?></h2>
			<p><?php esc_html_e( 'Tiered pricing from 5 lb a month, Net-30 invoicing, and van delivery around Livingston County every Tuesday and Friday.', 'ember-elementor' ); ?></p>
			<a class="ec-btn ec-btn--primary" href="<?php echo esc_url( home_url( '/wholesale/' ) ); ?>"><?php esc_html_e( 'Apply for an account', 'ember-elementor' ); ?></a>
		</div>
	</section>

</main>
<?php
get_footer();
