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
		$manifest = is_readable( $f ) ? (array) json_decode( (string) file_get_contents( $f ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local build manifest.
	}
	if ( isset( $manifest[ $entry ] ) ) {
		return EMBER_THEME_URI . '/dist/' . $manifest[ $entry ];
	}
	return str_ends_with( $entry, '.css' ) && is_readable( EMBER_THEME_DIR . '/src/' . $entry ) ? EMBER_THEME_URI . '/src/' . $entry : null;
}

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		$css = ember_asset( 'css/main.css' );
		if ( $css ) {
			wp_enqueue_style( 'ember-theme', $css, array( 'hello-elementor' ), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}
		$js = ember_asset( 'js/main.js' );
		if ( $js ) {
			$cfg = (array) get_option( 'ember_core', array() );
			wp_enqueue_script(
				'ember-theme',
				$js,
				array(),
				null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- file name is content-hashed.
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
			wp_localize_script(
				'ember-theme',
				'EmberTheme',
				array(
					// Static config (cache-safe); the browser does the time math.
					'roastDays'  => array_map( 'intval', (array) ( $cfg['roast_days'] ?? array( 1, 4 ) ) ),
					'cutoffHour' => (int) ( $cfg['roast_cutoff_hour'] ?? 20 ),
					'closed'     => array_values( (array) ( $cfg['closed_dates'] ?? array() ) ),
					'timezone'   => wp_timezone_string(),
				)
			);
		}
	},
	20
);

add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );

// Preload the self-hosted variable font (used above the fold on every page).
add_action(
	'wp_head',
	static function (): void {
		foreach ( array( 'archivo-var.woff2' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . PHP_EOL, esc_url( EMBER_THEME_URI . '/assets/fonts/' . $font ) );
		}
	},
	3
);
