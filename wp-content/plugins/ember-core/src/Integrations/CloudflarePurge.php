<?php
/**
 * Async Cloudflare cache purge when a coffee's price, availability or content changes.
 * (The VPS also runs nginx FastCGI cache; deploy.sh clears that one.)
 *
 * @package Ember\Core
 */

namespace Ember\Core\Integrations;

defined( 'ABSPATH' ) || exit;

final class CloudflarePurge {

	public const HOOK = 'ember_cf_purge';

	/** @var array<string,true> */
	private array $urls = array();

	public static function configured(): bool {
		return defined( 'EMBER_CF_ZONE_ID' ) && EMBER_CF_ZONE_ID && defined( 'EMBER_CF_API_TOKEN' ) && EMBER_CF_API_TOKEN;
	}

	public function register(): void {
		if ( ! self::configured() ) {
			return;
		}
		add_action( 'woocommerce_update_product', array( $this, 'collect' ) );
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'collect' ) );
		add_action( 'shutdown', array( $this, 'dispatch' ) );
		add_action( self::HOOK, array( self::class, 'purge' ) );
	}

