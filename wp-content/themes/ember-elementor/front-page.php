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

