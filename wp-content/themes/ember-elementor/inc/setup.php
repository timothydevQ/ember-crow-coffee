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
				'product_grid'          => array(
					'default_columns' => 3,
					'default_rows'    => 4,
					'min_columns'     => 2,
					'max_columns'     => 4,
				),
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
		add_filter(
			'woocommerce_get_image_size_thumbnail',
			static fn() => array(
				'width'  => 600,
				'height' => 600,
				'crop'   => 1,
			)
		);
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

// Light UI: native controls (scrollbars, date pickers) and the mobile browser bar match the page.
add_action( 'wp_head', static fn() => print( '<meta name="color-scheme" content="light">' . "\n" . '<meta name="theme-color" content="#ffffff">' . "\n" ), 1 );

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

/**
 * Responsive <img> (srcset + sizes) for a homepage image seeded by scripts/catalog/seed.php
 * (option `ember_site_images`), or '' if it is missing.
 *
 * @param array<string,string> $attr Extra attributes: class, alt, sizes, loading, fetchpriority.
 */
function ember_site_image_tag( string $name, array $attr = array() ): string {
	$ids = (array) get_option( 'ember_site_images', array() );
	if ( empty( $ids[ $name ] ) ) {
		return '';
	}
	$attr = array_merge(
		array(
			'alt'      => '',
			'loading'  => 'lazy',
			'decoding' => 'async',
		),
		$attr
	);
	return (string) wp_get_attachment_image( (int) $ids[ $name ], 'full', false, $attr );
}

/** Store settings the storefront copy quotes (so marketing text never drifts from the rules). */
function ember_setting( string $key, mixed $fallback = null ): mixed {
	$cfg = (array) get_option( 'ember_core', array() );
	return $cfg[ $key ] ?? $fallback;
}

/** "Monday & Thursday" from the configured ISO weekdays. */
function ember_roast_days_label(): string {
	$names = array(
		1 => 'Monday',
		2 => 'Tuesday',
		3 => 'Wednesday',
		4 => 'Thursday',
		5 => 'Friday',
		6 => 'Saturday',
		7 => 'Sunday',
	);
	$days  = array_map( static fn( $d ) => $names[ (int) $d ] ?? '', (array) ember_setting( 'roast_days', array( 1, 4 ) ) );
	return implode( ' & ', array_filter( $days ) );
}
