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

	public function collect( int $product_id ): void {
		$p = wc_get_product( $product_id );
		if ( ! $p ) {
			return;
		}
		$id = $p->get_parent_id() ?: $p->get_id();
		foreach ( array( get_permalink( $id ), home_url( '/' ), wc_get_page_permalink( 'shop' ) ) as $u ) {
			if ( $u ) {
				$this->urls[ $u ] = true;
			}
		}
		foreach ( (array) wp_get_post_terms( $id, 'product_cat', array( 'fields' => 'ids' ) ) as $t ) {
			$l = get_term_link( (int) $t, 'product_cat' );
			if ( ! is_wp_error( $l ) ) {
				$this->urls[ $l ] = true;
			}
		}
	}

	public function dispatch(): void {
		if ( $this->urls && function_exists( 'as_enqueue_async_action' ) ) {
			foreach ( array_chunk( array_keys( $this->urls ), 30 ) as $chunk ) {
				as_enqueue_async_action( self::HOOK, array( 'urls' => $chunk ), 'ember' );
			}
			$this->urls = array();
		}
	}

	/** @param list<string>|null $urls null = everything */
	public static function purge( ?array $urls = null ): bool {
		$res = wp_remote_post(
			'https://api.cloudflare.com/client/v4/zones/' . rawurlencode( EMBER_CF_ZONE_ID ) . '/purge_cache',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . EMBER_CF_API_TOKEN,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( null === $urls ? array( 'purge_everything' => true ) : array( 'files' => array_values( $urls ) ) ),
			)
		);
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			throw new \RuntimeException( 'Cloudflare purge failed' );
		}
		return true;
	}
}
