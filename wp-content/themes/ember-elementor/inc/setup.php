<?php
/**
 * Theme supports, menus, favicon and the header/footer takeover from Hello Elementor.
 *
 * @package EmberElementor
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 600,
				'single_image_width'    => 1000,
				'product_grid'          => array( 'default_columns' => 3, 'default_rows' => 4, 'min_columns' => 2, 'max_columns' => 4 ),
			)
		);
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );

		register_nav_menus(
			array(
				'ember-primary'     => __( 'Primary navigation', 'ember-elementor' ),
				'ember-footer-shop' => __( 'Footer: Shop', 'ember-elementor' ),
				'ember-footer-help' => __( 'Footer: Help', 'ember-elementor' ),
			)
		);

		// Coffee photographs best square.
		add_filter( 'woocommerce_get_image_size_thumbnail', static fn() => array( 'width' => 600, 'height' => 600, 'crop' => 1 ) );
	},
	20
);

// Header and footer come from this theme's template-parts/ (overriding Hello's own).
// A published Elementor Pro Theme Builder header/footer still takes precedence.
add_filter( 'hello_elementor_header_footer', '__return_true' );

// Keep Hello's reset.css; this theme provides layout, header and footer styles itself.
add_filter( 'hello_elementor_enqueue_theme_style', '__return_false' );
add_action( 'wp_enqueue_scripts', static fn() => wp_dequeue_style( 'hello-elementor-header-footer' ), 20 );

// The homepage renders its own hero, and shop pages render their own header.
add_filter( 'hello_elementor_page_title', static fn( bool $show ): bool => $show && ! is_front_page() && ! ( function_exists( 'is_woocommerce' ) && is_woocommerce() ), 20 );

// Dark UI: tell the browser so native controls (scrollbars, date pickers) match.
add_action( 'wp_head', static fn() => print( '<meta name="color-scheme" content="dark">' . "\n" . '<meta name="theme-color" content="#12100e">' . "\n" ), 1 );

// Favicon: the ember mark, unless a Site Icon has been set in the Customizer.
add_action(
	'wp_head',
	static function (): void {
		if ( has_site_icon() ) {
			return;
		}
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( EMBER_THEME_URI . '/assets/icons/favicon.svg' ) );
	},
	2
);

