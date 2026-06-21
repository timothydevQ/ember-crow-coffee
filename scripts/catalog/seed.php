<?php
/**
 * Seeds the sample catalog from products.php: categories, products, variations and photos.
 * Run with `wp eval-file scripts/catalog/seed.php`. Idempotent: products are matched by SKU and
 * updated in place; each photo is imported once and reused (tracked by `_ec_source_image`).
 *
 * @package EmberCrow
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$ec_catalog = require __DIR__ . '/products.php';
$ec_images  = __DIR__ . '/images';

/** Attachment ID for images/<name>.jpg, importing it on first use. */
$ec_image = static function ( string $name ) use ( $ec_images ): int {
	$found = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_ec_source_image', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $name,              // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	if ( $found ) {
		return (int) $found[0];
	}
	$src = "{$ec_images}/{$name}.jpg";
	if ( ! is_readable( $src ) ) {
		WP_CLI::warning( "missing image {$name}.jpg" );
		return 0;
	}
	$tmp = wp_tempnam( $name );
	copy( $src, $tmp );
	$id = media_handle_sideload( array( 'name' => "{$name}.jpg", 'tmp_name' => $tmp ), 0 );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( "{$name}: " . $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_ec_source_image', $name );
	return (int) $id;
};

/* ---------- Categories ---------- */

$ec_cats = array();
foreach ( $ec_catalog['categories'] as $slug => $c ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $term ) {
		wp_update_term( $term->term_id, 'product_cat', array( 'name' => $c['name'], 'description' => $c['description'] ) );
		$ec_cats[ $slug ] = (int) $term->term_id;
	} else {
		$ec_cats[ $slug ] = (int) wp_insert_term( $c['name'], 'product_cat', array( 'slug' => $slug, 'description' => $c['description'] ) )['term_id'];
	}
}
// WooCommerce's default "Uncategorized" should not show up in the shop navigation.
$ec_uncat = get_term_by( 'slug', 'uncategorized', 'product_cat' );
if ( $ec_uncat ) {
	update_option( 'default_product_cat', $ec_cats['single-origin'] );
	wp_delete_term( $ec_uncat->term_id, 'product_cat' );
}

/* ---------- Products ---------- */

$ec_order = 0;
foreach ( $ec_catalog['products'] as $p ) {
	$is_coffee_variable = isset( $p['prices'] );
	$id                 = wc_get_product_id_by_sku( $p['sku'] );
	$product            = $id ? wc_get_product( $id ) : null;

	if ( ! $product ) {
		$product = $is_coffee_variable ? new WC_Product_Variable() : new WC_Product_Simple();
		$product->set_sku( $p['sku'] );
	}

	$product->set_name( $p['name'] );
	$product->set_status( 'publish' );
	$product->set_short_description( $p['short'] );
	$product->set_description( $p['description'] );
	$product->set_category_ids( array( $ec_cats[ $p['category'] ] ) );
	$product->set_featured( ! empty( $p['featured'] ) );
	$product->set_catalog_visibility( empty( $p['hidden'] ) ? 'visible' : 'hidden' );
	$product->set_menu_order( $ec_order++ );

	$images = array_values( array_filter( array_map( $ec_image, $p['images'] ) ) );
	$product->set_image_id( $images[0] ?? 0 );
	$product->set_gallery_image_ids( array_slice( $images, 1 ) );

	if ( $is_coffee_variable ) {
		$size = new WC_Product_Attribute();
		$size->set_name( 'Size' );
		$size->set_options( array( '12 oz', '2 lb' ) );
		$size->set_visible( true );
		$size->set_variation( true );
		$grind = new WC_Product_Attribute();
		$grind->set_name( 'Grind' );
		$grind->set_options( array( 'Whole bean', 'Drip', 'Pour over', 'French press', 'Espresso' ) );
		$grind->set_visible( true );
		$grind->set_variation( true );
		$product->set_attributes( array( $size, $grind ) );
		$product->set_default_attributes( array( 'size' => '12 oz', 'grind' => 'Whole bean' ) );
	} else {
		$product->set_regular_price( (string) $p['price'] );
		$product->set_weight( (string) $p['weight'] );
		if ( isset( $p['stock'] ) ) {
			$product->set_manage_stock( true );
			$product->set_stock_quantity( $p['stock'] );
		}
	}

	$product_id = $product->save();

	if ( isset( $p['coffee'] ) ) {
		update_post_meta( $product_id, '_ec_coffee', $p['coffee'] );
		update_post_meta( $product_id, '_ec_subscribable', $is_coffee_variable ? 'yes' : 'no' );
	}

	if ( $is_coffee_variable ) {
		// "Any grind" variation per size: grind is recorded on the line item.
		foreach ( array( '12 oz' => array( 12, $p['prices'][0], '-12' ), '2 lb' => array( 32, $p['prices'][1], '-32' ) ) as $label => [ $oz, $price, $suffix ] ) {
			$vid       = wc_get_product_id_by_sku( $p['sku'] . $suffix );
			$variation = $vid ? wc_get_product( $vid ) : new WC_Product_Variation();
			$variation->set_parent_id( $product_id );
			$variation->set_sku( $p['sku'] . $suffix );
			$variation->set_attributes( array( 'size' => $label ) );
			$variation->set_regular_price( (string) $price );
			$variation->set_weight( (string) $oz );
			$variation->set_manage_stock( false );
			$variation->set_status( 'publish' );
			$variation->save();
		}
		WC_Product_Variable::sync( $product_id );
	}

	WP_CLI::log( sprintf( '  %s %s', $id ? '~' : '+', $p['name'] ) );
}

// Retire SKUs from earlier versions of this seed so the catalog matches products.php.
foreach ( array( 'EC-GEAR-V60' ) as $old ) {
	$old_id = wc_get_product_id_by_sku( $old );
	if ( $old_id ) {
		wp_trash_post( $old_id );
	}
}

/* ---------- Site imagery used by the theme (homepage sections) ---------- */

$ec_site = array();
foreach ( array( 'hero-roaster', 'roastery-cooling', 'roaster-at-work', 'brew-chemex', 'kraft-bag' ) as $name ) {
	$ec_site[ $name ] = $ec_image( $name );
}
update_option( 'ember_site_images', $ec_site, false );

WP_CLI::success( count( $ec_catalog['products'] ) . ' products seeded.' );
