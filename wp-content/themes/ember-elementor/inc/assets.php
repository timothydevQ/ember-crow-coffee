<?php
/**
 * Hashed assets via dist/manifest.json + roast-calendar config for the countdown.
 *
 * @package EmberElementor
 */

defined( 'ABSPATH' ) || exit;

function ember_asset( string $entry ): ?string {
	static $manifest = null;
	if ( null === $manifest ) {
		$f        = EMBER_THEME_DIR . '/dist/manifest.json';
		$manifest = is_readable( $f ) ? (array) json_decode( (string) file_get_contents( $f ), true ) : array();
	}
	if ( isset( $manifest[ $entry ] ) ) {
		return EMBER_THEME_URI . '/dist/' . $manifest[ $entry ];
	}
	return str_ends_with( $entry, '.css' ) && is_readable( EMBER_THEME_DIR . '/src/' . $entry ) ? EMBER_THEME_URI . '/src/' . $entry : null;
}

