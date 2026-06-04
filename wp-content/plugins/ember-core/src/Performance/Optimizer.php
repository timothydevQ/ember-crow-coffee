<?php
/**
 * Front-end performance: trim WooCommerce assets off non-shop pages, preload the product hero,
 * WebP sub-sizes, quieter heartbeat, short Action Scheduler retention.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Performance;

defined( 'ABSPATH' ) || exit;

final class Optimizer {

	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'trim' ), 99 );
		add_action( 'wp_head', array( $this, 'preload' ), 2 );
		add_filter( 'heartbeat_settings', static fn( array $s ) => array_merge( $s, array( 'interval' => 60 ) ) );
		add_filter( 'action_scheduler_retention_period', static fn() => 14 * DAY_IN_SECONDS ); // subscription history matters
		add_filter( 'big_image_size_threshold', static fn() => 2048 );
		add_filter( 'image_editor_output_format', static function ( array $f ): array {
			if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
