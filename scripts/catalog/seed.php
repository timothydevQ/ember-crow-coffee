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

