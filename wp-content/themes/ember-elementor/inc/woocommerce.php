<?php
/**
 * Coffee-shop presentation: spec lines and tasting notes on cards, roast meter + origin facts
 * on the product page, "The coffee" and "Brew guide" tabs, button selectors for size and grind.
 *
 * @package EmberElementor
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

function ember_coffee( ?WC_Product $target = null ): ?\Ember\Core\Catalog\CoffeeProfile {
	if ( ! $target ) {
		global $product;
		$target = $product instanceof WC_Product ? $product : null;
	}
	return ( $target && class_exists( \Ember\Core\Catalog\CoffeeAdmin::class ) ) ? \Ember\Core\Catalog\CoffeeAdmin::profile( $target ) : null;
}

/** "Ethiopia · Washed · 2,000 m" for coffees, the category name for everything else. */
function ember_spec_line( WC_Product $p, bool $with_altitude = false ): string {
	$c = ember_coffee( $p );
	if ( $c ) {
		$parts = array( $c->origin, ucfirst( $c->process ) );
		if ( $with_altitude && $c->altitude_m ) {
			$parts[] = number_format_i18n( $c->altitude_m ) . ' m';
		}
		return implode( ' · ', $parts );
	}
	$terms = get_the_terms( $p->get_id(), 'product_cat' );
	return $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '';
}

/** "Tastes like jasmine, bergamot and lemon curd." */
function ember_notes_sentence( \Ember\Core\Catalog\CoffeeProfile $c ): string {
	$notes = array_map( 'strtolower', $c->notes );
	if ( ! $notes ) {
		return '';
	}
	$last = array_pop( $notes );
	/* translators: 1: comma-separated notes 2: last note */
	$list = $notes ? sprintf( __( '%1$s and %2$s', 'ember-elementor' ), implode( ', ', $notes ), $last ) : $last;
	/* translators: %s: tasting notes */
	return sprintf( __( 'Tastes like %s.', 'ember-elementor' ), $list );
}

/** Five-step roast scale. `$compact` is the small card version. */
function ember_roast_meter( \Ember\Core\Catalog\CoffeeProfile $c, bool $compact = false ): string {
	$dots = '';
	for ( $i = 1; $i <= 5; $i++ ) {
		$dots .= '<span class="ec-meter__dot' . ( $i <= $c->roast ? ' is-on' : '' ) . '"></span>';
	}
	/* translators: 1: roast label 2: level */
	$label = sprintf( __( 'Roast: %1$s (%2$d of 5)', 'ember-elementor' ), $c->roast_label(), $c->roast );
	if ( $compact ) {
		return '<span class="ec-meter ec-meter--compact" role="img" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $c->roast_label() ) . '"><span class="ec-meter__track">' . $dots . '</span></span>';
	}
	return '<div class="ec-meter" role="img" aria-label="' . esc_attr( $label ) . '"><span class="ec-meter__label">' . esc_html__( 'Roast', 'ember-elementor' ) . '</span><span class="ec-meter__track">' . $dots . '</span><span class="ec-meter__value">' . esc_html( $c->roast_label() ) . '</span></div>';
}

/* ---------- Product cards ---------- */

// The whole card links to the product; size and grind are chosen on the product page.
remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );

add_action(
	'woocommerce_shop_loop_item_title',
	static function (): void {
		global $product;
		$line = $product instanceof WC_Product ? ember_spec_line( $product ) : '';
		if ( $line ) {
			echo '<p class="ec-card-spec">' . esc_html( $line ) . '</p>';
		}
	},
	5
);

add_action(
	'woocommerce_after_shop_loop_item_title',
	static function (): void {
		$c = ember_coffee();
		if ( $c && $c->notes ) {
			echo '<p class="ec-card-notes">' . esc_html( ucfirst( implode( ', ', array_slice( $c->notes, 0, 3 ) ) ) ) . '</p>';
		} else {
			global $product;
			if ( $product instanceof WC_Product && $product->get_short_description() ) {
				echo '<p class="ec-card-notes">' . esc_html( wp_trim_words( wp_strip_all_tags( $product->get_short_description() ), 12 ) ) . '</p>';
			}
		}
		echo '<div class="ec-card-foot">';
	},
	4
);

add_action(
	'woocommerce_after_shop_loop_item_title',
	static function (): void {
		$c = ember_coffee();
		if ( $c ) {
			/* translators: %s: roast level, e.g. Light-medium */
			echo '<span class="ec-card-roast">' . esc_html( sprintf( __( '%s roast', 'ember-elementor' ), $c->roast_label() ) ) . '</span>';
		}
		echo '</div>';
	},
	12
);

// "From $17.00" reads better than a "$17.00 – $42.00" range for a bag-size choice.
add_filter(
	'woocommerce_variable_price_html',
	static function ( string $html, WC_Product_Variable $p ): string {
		$min = $p->get_variation_price( 'min', true );
		$max = $p->get_variation_price( 'max', true );
		/* translators: %s: price */
		return $min !== $max ? sprintf( __( 'From %s', 'ember-elementor' ), wc_price( $min ) ) : $html;
	},
	10,
	2
);

/* ---------- Product page ---------- */

// Spec line above the title.
add_action(
	'woocommerce_single_product_summary',
	static function (): void {
		global $product;
		$line = $product instanceof WC_Product ? ember_spec_line( $product, true ) : '';
		if ( $line ) {
			echo '<p class="ec-product-spec">' . esc_html( $line ) . '</p>';
		}
	},
	4
);

// Tasting notes + roast meter right under the title: that's how people choose coffee.
add_action(
	'woocommerce_single_product_summary',
	static function (): void {
		$c = ember_coffee();
		if ( $c ) {
			get_template_part( 'template-parts/coffee-summary', null, array( 'coffee' => $c ) );
		}
	},
	7
);
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );

add_filter(
	'woocommerce_product_tabs',
	static function ( array $tabs ): array {
		$c = ember_coffee();
		if ( $c ) {
			$tabs['coffee'] = array(
				'title'    => __( 'The coffee', 'ember-elementor' ),
				'priority' => 5,
				'callback' => static fn() => get_template_part( 'template-parts/coffee-details', null, array( 'coffee' => $c ) ),
			);
			$tabs['brew']   = array(
				'title'    => __( 'Brew guide', 'ember-elementor' ),
				'priority' => 15,
				'callback' => static function () use ( $c ): void {
					echo '<p>' . esc_html__( 'Our starting recipe for this coffee. Adjust to taste:', 'ember-elementor' ) . '</p>';
					echo do_shortcode( '[ember_brew_calculator method="' . esc_attr( $c->suggested_methods()[0] ) . '"]' );
				},
			);
		}
		unset( $tabs['additional_information'] );
		if ( isset( $tabs['description'] ) ) {
			$tabs['description']['title'] = __( 'Details', 'ember-elementor' );
		}
		return $tabs;
	}
);

// Tab panels repeat the tab name as an <h2>; the tab itself already labels the panel.
add_filter( 'woocommerce_product_description_heading', '__return_empty_string' );

add_filter( 'woocommerce_product_related_products_heading', static fn() => __( 'You might also like', 'ember-elementor' ) );
add_filter(
	'woocommerce_output_related_products_args',
	static fn( array $a ) => array_merge(
		$a,
		array(
			'posts_per_page' => 3,
			'columns'        => 3,
		)
	)
);

/**
 * Button selectors for Size / Grind instead of dropdowns. The native <select> stays
 * (visually hidden) as the source of truth for WooCommerce's variation logic.
 */
add_filter(
	'woocommerce_dropdown_variation_attribute_options_html',
	static function ( string $html, array $args ): string {
		$name = wc_attribute_label( $args['attribute'] );
		if ( ! preg_match( '/size|grind/i', $name ) || empty( $args['options'] ) ) {
			return $html;
		}
		$buttons = '';
		foreach ( $args['options'] as $opt ) {
			$buttons .= sprintf( '<button type="button" class="ec-option" data-value="%1$s" aria-pressed="%2$s">%3$s</button>', esc_attr( $opt ), $args['selected'] === $opt ? 'true' : 'false', esc_html( $opt ) );
		}
		return '<div class="ec-options" role="group" aria-label="' . esc_attr( $name ) . '">' . $buttons . '</div><div class="ec-options__native">' . $html . '</div>';
	},
	10,
	2
);

// Default to a 12 oz bag of whole bean (best flavour) so one click adds to cart.
add_filter(
	'woocommerce_dropdown_variation_attribute_options_args',
	static function ( array $args ): array {
		if ( empty( $args['selected'] ) && preg_match( '/grind/i', (string) $args['attribute'] ) && in_array( 'Whole bean', (array) $args['options'], true ) ) {
			$args['selected'] = 'Whole bean';
		}
		if ( empty( $args['selected'] ) && preg_match( '/size/i', (string) $args['attribute'] ) && in_array( '12 oz', (array) $args['options'], true ) ) {
			$args['selected'] = '12 oz';
		}
		return $args;
	}
);

/* ---------- Catalog ---------- */

add_filter( 'loop_shop_per_page', static fn() => 18 );
add_filter( 'woocommerce_breadcrumb_defaults', static fn( array $d ) => array_merge( $d, array( 'delimiter' => '<span class="ec-crumb-sep" aria-hidden="true">/</span>' ) ) );

// Category tabs above the grid: All · Single origin · Blends & espresso · Brew gear.
add_action(
	'woocommerce_before_shop_loop',
	static function (): void {
		$links = array( array( __( 'All', 'ember-elementor' ), wc_get_page_permalink( 'shop' ), is_shop() ) );
		foreach ( array(
			'single-origin' => __( 'Single origin', 'ember-elementor' ),
			'blends'        => __( 'Blends & espresso', 'ember-elementor' ),
			'gear'          => __( 'Brew gear', 'ember-elementor' ),
		) as $slug => $label ) {
			$t = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $t ) {
				$links[] = array( $label, get_term_link( $t ), is_product_category( $slug ) );
			}
		}
		echo '<nav class="ec-tabs" aria-label="' . esc_attr__( 'Shop by category', 'ember-elementor' ) . '">';
		foreach ( $links as [ $label, $url, $current ] ) {
			echo '<a class="ec-tabs__link"' . ( $current ? ' aria-current="page"' : '' ) . ' href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
	},
	5
);

/* ---------- Cart link fragment ---------- */

function ember_cart_link(): string {
	$n = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	return sprintf(
		'<a class="ec-cart-link" href="%1$s" aria-label="%2$s">%3$s <span class="ec-cart-count" data-count="%4$d" aria-hidden="true">%4$d</span></a>',
		esc_url( wc_get_cart_url() ),
		/* translators: %d: count */
		esc_attr( sprintf( _n( 'Bag, %d item', 'Bag, %d items', $n, 'ember-elementor' ), $n ) ),
		esc_html__( 'Bag', 'ember-elementor' ),
		$n
	);
}
add_shortcode( 'ember_cart_link', 'ember_cart_link' );
add_filter( 'woocommerce_add_to_cart_fragments', static fn( array $f ) => array_merge( $f, array( 'a.ec-cart-link' => ember_cart_link() ) ) );
