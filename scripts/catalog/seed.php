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

