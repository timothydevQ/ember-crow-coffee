<?php
/**
 * Homepage. Copy that quotes store rules (roast days, cutoff, discount, free-shipping threshold)
 * reads them from the `ember_core` settings so it cannot drift from what checkout enforces.
 * Images are seeded by scripts/catalog/seed.php; sections degrade to text if one is missing.
 *
 * @package EmberElementor
 */

defined( 'ABSPATH' ) || exit;

get_header();

$ember_discount = (int) ember_setting( 'subscription_discount', 10 );
$ember_shop_url = wc_get_page_permalink( 'shop' );

// The roast week, worked out from the first configured roast day and the order cutoff.
$ember_days       = array(
	1 => 'Monday',
	2 => 'Tuesday',
	3 => 'Wednesday',
	4 => 'Thursday',
	5 => 'Friday',
	6 => 'Saturday',
	7 => 'Sunday',
);
$ember_roast_days = array_map( 'intval', (array) ember_setting( 'roast_days', array( 1, 4 ) ) );
$ember_first      = $ember_roast_days[0] ?? 1;
$ember_eve        = 1 === $ember_first ? 7 : $ember_first - 1;
$ember_cutoff     = gmdate( 'g a', gmmktime( (int) ember_setting( 'roast_cutoff_hour', 20 ), 0, 0 ) );
?>
<main id="content" class="ec-home">

	<section class="ec-hero" aria-labelledby="ec-hero-title">
		<div class="ec-hero__inner">
			<div class="ec-hero__copy">
				<h1 id="ec-hero-title" class="ec-hero__title"><?php esc_html_e( 'Coffee roasted the week you order it.', 'ember-elementor' ); ?></h1>
				<p class="ec-hero__lede">
					<?php
					/* translators: %s: roast days */
					echo esc_html( sprintf( __( 'We roast small batches every %s, only what has been ordered, and ship the same afternoon. No warehouse, no shelf time.', 'ember-elementor' ), ember_roast_days_label() ) );
					?>
				</p>
				<div class="ec-actions">
					<a class="ec-btn ec-btn--primary" href="<?php echo esc_url( $ember_shop_url ); ?>"><?php esc_html_e( 'Shop coffee', 'ember-elementor' ); ?></a>
					<a class="ec-btn" href="#subscribe"><?php esc_html_e( 'How subscriptions work', 'ember-elementor' ); ?></a>
				</div>
				<p class="ec-hero__next" data-ec-countdown>
					<?php esc_html_e( 'Next roast:', 'ember-elementor' ); ?>
					<strong data-ec-countdown-day><?php echo esc_html( ember_roast_days_label() ); ?></strong>.
					<span data-ec-countdown-deadline>
						<?php
						/* translators: %s: time, e.g. 8 pm */
						echo esc_html( sprintf( __( 'Order by %s the night before', 'ember-elementor' ), $ember_cutoff ) );
						?>
					</span>.
				</p>
			</div>
			<?php
			$ember_tag = ember_site_image_tag(
				'hero-roaster',
				array(
					'sizes'   => '(min-width: 900px) 52vw, 100vw',
					'loading' => 'eager',
				)
			);
			?>
			<?php if ( $ember_tag ) : ?>
				<figure class="ec-hero__media"><?php echo $ember_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?></figure>
			<?php endif; ?>
		</div>
	</section>

	<section class="ec-section" aria-labelledby="ec-menu-title">
		<header class="ec-section__head">
			<div>
				<h2 id="ec-menu-title" class="ec-section__title"><?php esc_html_e( 'This week’s coffees', 'ember-elementor' ); ?></h2>
				<p><?php esc_html_e( 'Single origins and blends, each roasted to its own profile.', 'ember-elementor' ); ?></p>
			</div>
			<a class="ec-link" href="<?php echo esc_url( $ember_shop_url ); ?>"><?php esc_html_e( 'Shop all coffee', 'ember-elementor' ); ?> &rarr;</a>
		</header>
		<?php echo do_shortcode( '[products category="single-origin,blends" limit="6" columns="3" orderby="menu_order" order="ASC"]' ); ?>
	</section>

	<section class="ec-split" aria-labelledby="ec-process-title">
		<?php
		$ember_tag = ember_site_image_tag(
			'roastery-cooling',
			array(
				'alt'   => __( 'Freshly roasted beans being emptied from the cooling tray', 'ember-elementor' ),
				'sizes' => '(min-width: 900px) 50vw, 100vw',
			)
		);
		?>
		<?php if ( $ember_tag ) : ?>
			<figure class="ec-split__media"><?php echo $ember_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?></figure>
		<?php endif; ?>
		<div class="ec-split__body">
			<h2 id="ec-process-title" class="ec-section__title"><?php esc_html_e( 'A roast week at Ember & Crow', 'ember-elementor' ); ?></h2>
			<p><?php esc_html_e( 'The roast plan is built from the orders, so nothing sits on a shelf waiting for you. Here is what happens to a bag ordered for our next roast.', 'ember-elementor' ); ?></p>
			<ol class="ec-timeline">
				<li>
					<span class="ec-timeline__when">
						<?php
						/* translators: 1: weekday 2: time */
						echo esc_html( sprintf( __( '%1$s, %2$s', 'ember-elementor' ), $ember_days[ $ember_eve ], $ember_cutoff ) );
						?>
					</span>
					<span class="ec-timeline__what"><?php esc_html_e( 'Orders close and the roast plan is set.', 'ember-elementor' ); ?></span>
				</li>
				<li>
					<span class="ec-timeline__when">
						<?php
						/* translators: %s: weekday */
						echo esc_html( sprintf( __( '%s morning', 'ember-elementor' ), $ember_days[ $ember_first ] ) );
						?>
					</span>
					<span class="ec-timeline__what"><?php esc_html_e( 'We roast in small batches, each coffee to its own profile.', 'ember-elementor' ); ?></span>
				</li>
				<li>
					<span class="ec-timeline__when">
						<?php
						/* translators: %s: weekday */
						echo esc_html( sprintf( __( '%s afternoon', 'ember-elementor' ), $ember_days[ $ember_first ] ) );
						?>
					</span>
					<span class="ec-timeline__what"><?php esc_html_e( 'Bagged with a one-way valve, stamped with the roast date and shipped.', 'ember-elementor' ); ?></span>
				</li>
				<li>
					<span class="ec-timeline__when"><?php esc_html_e( 'A few days later', 'ember-elementor' ); ?></span>
					<span class="ec-timeline__what"><?php esc_html_e( 'It arrives just as it opens up, and stays at its best for about three weeks.', 'ember-elementor' ); ?></span>
				</li>
			</ol>
		</div>
	</section>

	<section class="ec-subscribe" id="subscribe" aria-labelledby="ec-sub-title">
		<div class="ec-subscribe__inner">
			<div class="ec-subscribe__body">
				<h2 id="ec-sub-title" class="ec-section__title">
					<?php
					/* translators: %d: percent */
					echo esc_html( sprintf( __( 'Subscribe and save %d%% on every bag', 'ember-elementor' ), $ember_discount ) );
					?>
				</h2>
				<p class="ec-subscribe__lede"><?php esc_html_e( 'Pick any coffee and choose "Subscribe" on its page. A fresh bag arrives on your schedule, roasted for you that week.', 'ember-elementor' ); ?></p>
				<ul class="ec-ticks">
					<li><?php esc_html_e( 'Every 1, 2, 3 or 4 weeks', 'ember-elementor' ); ?></li>
					<li><?php esc_html_e( 'Free shipping on every delivery', 'ember-elementor' ); ?></li>
					<li><?php esc_html_e( 'A reminder 3 days before, with one-click skip or pause', 'ember-elementor' ); ?></li>
					<li><?php esc_html_e( 'Change grind or frequency, or cancel, from your account', 'ember-elementor' ); ?></li>
				</ul>
				<a class="ec-btn ec-btn--light" href="<?php echo esc_url( $ember_shop_url ); ?>"><?php esc_html_e( 'Choose your coffee', 'ember-elementor' ); ?></a>
			</div>
			<?php
			$ember_tag = ember_site_image_tag(
				'kraft-bag',
				array(
					'alt'   => __( 'A kraft coffee bag held in two hands', 'ember-elementor' ),
					'sizes' => '(min-width: 900px) 45vw, 100vw',
				)
			);
			?>
			<?php if ( $ember_tag ) : ?>
				<figure class="ec-subscribe__media"><?php echo $ember_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?></figure>
			<?php endif; ?>
		</div>
	</section>

	<section class="ec-section" aria-labelledby="ec-gear-title">
		<header class="ec-section__head">
			<div>
				<h2 id="ec-gear-title" class="ec-section__title"><?php esc_html_e( 'Brew gear', 'ember-elementor' ); ?></h2>
				<p><?php esc_html_e( 'The kit we use at the roastery, and nothing we would not use at home.', 'ember-elementor' ); ?></p>
			</div>
			<?php
			$ember_gear = get_term_by( 'slug', 'gear', 'product_cat' );
			if ( $ember_gear ) :
				?>
				<a class="ec-link" href="<?php echo esc_url( get_term_link( $ember_gear ) ); ?>"><?php esc_html_e( 'Shop all gear', 'ember-elementor' ); ?> &rarr;</a>
			<?php endif; ?>
		</header>
		<?php echo do_shortcode( '[products category="gear" limit="4" columns="4" orderby="menu_order" order="ASC"]' ); ?>
	</section>

	<section class="ec-brew-band" aria-labelledby="ec-brew-title">
		<div class="ec-brew-band__inner">
			<div class="ec-brew-band__body">
				<h2 id="ec-brew-title" class="ec-section__title"><?php esc_html_e( 'Get the ratio right', 'ember-elementor' ); ?></h2>
				<p><?php esc_html_e( 'Most disappointing coffee at home comes down to the ratio. Pick a method and a dose, and the calculator gives you the water.', 'ember-elementor' ); ?></p>
				<?php echo do_shortcode( '[ember_brew_calculator]' ); ?>
				<a class="ec-link" href="<?php echo esc_url( home_url( '/brew-guide/' ) ); ?>"><?php esc_html_e( 'Read the brew guide', 'ember-elementor' ); ?> &rarr;</a>
			</div>
			<?php
			$ember_tag = ember_site_image_tag(
				'brew-chemex',
				array(
					'alt'   => __( 'Water poured from a kettle into a pour-over brewer', 'ember-elementor' ),
					'sizes' => '(min-width: 900px) 40vw, 100vw',
				)
			);
			?>
			<?php if ( $ember_tag ) : ?>
				<figure class="ec-brew-band__media"><?php echo $ember_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?></figure>
			<?php endif; ?>
		</div>
	</section>

	<section class="ec-wholesale" aria-labelledby="ec-ws-title">
		<?php
		$ember_tag = ember_site_image_tag(
			'roaster-at-work',
			array(
				'alt'   => __( 'A roaster checking a batch at the drum', 'ember-elementor' ),
				'sizes' => '(min-width: 900px) 50vw, 100vw',
			)
		);
		?>
		<?php if ( $ember_tag ) : ?>
			<figure class="ec-wholesale__media"><?php echo $ember_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped. ?></figure>
		<?php endif; ?>
		<div class="ec-wholesale__body">
			<h2 id="ec-ws-title" class="ec-section__title"><?php esc_html_e( 'Coffee for your café or office', 'ember-elementor' ); ?></h2>
			<p><?php esc_html_e( 'Tiered pricing from 5 lb a month, Net-30 invoicing, and van delivery around Livingston County every Tuesday and Friday. We will help set up your grinder and train your team.', 'ember-elementor' ); ?></p>
			<div class="ec-actions">
				<a class="ec-btn ec-btn--primary" href="<?php echo esc_url( home_url( '/wholesale/' ) ); ?>"><?php esc_html_e( 'Apply for a wholesale account', 'ember-elementor' ); ?></a>
			</div>
		</div>
	</section>

</main>
<?php
get_footer();
