<?php
/**
 * HMAC-signed, expiring, single-purpose links (pure, unit tested).
 *
 * Lets subscribers "Skip this delivery" or "Pause 4 weeks" straight from an email without logging
 * in, while a leaked or forwarded link can only do that one thing to that one subscription until
 * it expires. Format: base64url(json payload) . "." . base64url(hmac-sha256).
 *
 * @package Ember\Core
 */

namespace Ember\Core\Security;

final class SignedLink {

	public const ACTIONS = array( 'skip', 'pause4', 'view' );

	public function __construct( private string $secret ) {
		if ( strlen( $secret ) < 16 ) {
			throw new \InvalidArgumentException( 'Link secret must be at least 16 characters.' );
		}
	}

	private static function b64( string $s ): string {
		return rtrim( strtr( base64_encode( $s ), '+/', '-_' ), '=' );
	}

