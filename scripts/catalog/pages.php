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

