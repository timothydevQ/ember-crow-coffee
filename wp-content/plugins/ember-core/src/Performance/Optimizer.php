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
				$f['image/jpeg'] = 'image/webp';
				$f['image/png']  = 'image/webp';
			}
			return $f;
		} );
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
	}

	private function shop_context(): bool {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return false;
		}
		if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
			return true;
		}
		$post = get_post();
		return $post && ( has_shortcode( $post->post_content, 'ember_wholesale_application' ) || str_contains( (string) get_post_meta( $post->ID, '_elementor_data', true ), 'woocommerce' ) );
	}

