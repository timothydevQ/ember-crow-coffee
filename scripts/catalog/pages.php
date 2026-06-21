<?php
/**
 * Content pages, the static front page and navigation menus. Idempotent.
 * Run with `wp eval-file scripts/catalog/pages.php` (after seed.php, so categories exist).
 *
 * @package EmberCrow
 */

defined( 'ABSPATH' ) || exit;

/** Create or update a page by slug; returns its ID. */
$ec_page = static function ( string $slug, string $title, string $content ): int {
	$existing = get_page_by_path( $slug );
	$args     = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => $title,
		'post_content' => $content,
	);
	if ( $existing ) {
		$args['ID'] = $existing->ID;
		return (int) wp_update_post( $args );
	}
	return (int) wp_insert_post( $args );
};

$ec_home = $ec_page( 'home', 'Home', '<!-- wp:paragraph --><p>The homepage layout lives in the theme (front-page.php).</p><!-- /wp:paragraph -->' );

$ec_brew = $ec_page(
	'brew-guide',
	'Brew guide',
	'<!-- wp:paragraph {"className":"ec-lede"} --><p class="ec-lede">Good coffee at home comes down to three things: fresh beans, the right ratio of coffee to water, and a consistent grind. Pick a method, set how much you want to brew, and the calculator does the rest.</p><!-- /wp:paragraph -->'
	. '<!-- wp:shortcode -->[ember_brew_calculator]<!-- /wp:shortcode -->'
	. '<!-- wp:heading --><h2 class="wp-block-heading">Before you brew</h2><!-- /wp:heading -->'
	. '<!-- wp:list --><ul class="wp-block-list"><li><strong>Weigh, don\'t scoop.</strong> A tablespoon of a light roast weighs noticeably more than one of a dark roast.</li><li><strong>Water just off the boil.</strong> 92–96 °C (198–205 °F) for filter; let a boiled kettle sit for 30 seconds.</li><li><strong>Grind right before brewing.</strong> Ground coffee loses most of its aroma within the hour.</li><li><strong>Give it a few days.</strong> Coffee is at its best 4 to 21 days after roasting. Every bag is stamped with its roast date.</li></ul><!-- /wp:list -->'
);

$ec_wholesale = $ec_page(
	'wholesale',
	'Wholesale',
	'<!-- wp:paragraph {"className":"ec-lede"} --><p class="ec-lede">Cafés, offices and restaurants: coffee roasted to order twice a week, tiered pricing from 5 lb, Net-30 invoicing and van delivery around Livingston County.</p><!-- /wp:paragraph -->'
	. '<!-- wp:list --><ul class="wp-block-list"><li>25% off retail from 5 lb a month, 30% from 20 lb, 35% from 50 lb</li><li>Roasted Monday and Thursday, delivered Tuesday and Friday</li><li>Barista training and grinder setup when you start</li></ul><!-- /wp:list -->'
	. '<!-- wp:shortcode -->[ember_wholesale_application]<!-- /wp:shortcode -->'
);

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ec_home );

/* ---------- Menus ---------- */

$ec_cat_url = static function ( string $slug ): string {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	return $t ? (string) get_term_link( $t ) : home_url( '/' );
};

$ec_menus = array(
	'ember-primary'      => array(
		'name'  => 'Primary',
		'items' => array(
			array( 'Shop', get_permalink( wc_get_page_id( 'shop' ) ) ),
			array( 'Single origin', $ec_cat_url( 'single-origin' ) ),
			array( 'Espresso', $ec_cat_url( 'blends' ) ),
			array( 'Gear', $ec_cat_url( 'gear' ) ),
			array( 'Brew guide', get_permalink( $ec_brew ) ),
			array( 'Wholesale', get_permalink( $ec_wholesale ) ),
		),
	),
	'ember-footer-shop'  => array(
		'name'  => 'Footer: Shop',
		'items' => array(
			array( 'All coffee', get_permalink( wc_get_page_id( 'shop' ) ) ),
			array( 'Single origin', $ec_cat_url( 'single-origin' ) ),
			array( 'Blends & espresso', $ec_cat_url( 'blends' ) ),
			array( 'Brew gear', $ec_cat_url( 'gear' ) ),
		),
	),
	'ember-footer-help'  => array(
		'name'  => 'Footer: Help',
		'items' => array(
			array( 'Your account', get_permalink( wc_get_page_id( 'myaccount' ) ) ),
			array( 'Manage subscription', wc_get_account_endpoint_url( 'coffee-subscriptions' ) ),
			array( 'Brew guide', get_permalink( $ec_brew ) ),
			array( 'Wholesale', get_permalink( $ec_wholesale ) ),
		),
	),
);

$ec_locations = (array) get_theme_mod( 'nav_menu_locations', array() );
foreach ( $ec_menus as $location => $menu ) {
	$obj = wp_get_nav_menu_object( $menu['name'] );
	$mid = $obj ? (int) $obj->term_id : (int) wp_create_nav_menu( $menu['name'] );
	foreach ( (array) wp_get_nav_menu_items( $mid ) as $item ) {
		wp_delete_post( $item->ID, true );
	}
	foreach ( $menu['items'] as $pos => [ $title, $url ] ) {
		wp_update_nav_menu_item(
			$mid,
			0,
			array(
				'menu-item-title'    => $title,
				'menu-item-url'      => $url,
				'menu-item-status'   => 'publish',
				'menu-item-type'     => 'custom',
				'menu-item-position' => $pos + 1,
			)
		);
	}
	$ec_locations[ $location ] = $mid;
}
set_theme_mod( 'nav_menu_locations', $ec_locations );

WP_CLI::success( 'Pages and menus ready.' );
