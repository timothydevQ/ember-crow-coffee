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

	private static function unb64( string $s ): string|false {
		return base64_decode( strtr( $s, '-_', '+/' ), true );
	}

	public function make( int $subscription_id, string $action, int $expires_at, int $version = 1 ): string {
		if ( ! in_array( $action, self::ACTIONS, true ) ) {
			throw new \InvalidArgumentException( "Unknown action {$action}" );
		}
		$payload = self::b64( (string) json_encode( array( 's' => $subscription_id, 'a' => $action, 'e' => $expires_at, 'v' => $version ) ) );
		return $payload . '.' . self::b64( hash_hmac( 'sha256', $payload, $this->secret, true ) );
	}

	/**
	 * Reads the subscription id from a token WITHOUT trusting it — only so the caller can load the
	 * subscription's current link_version and then call verify(). Never act on this value alone.
	 */
	public static function peek_subscription( string $token ): ?int {
		$payload = explode( '.', $token )[0] ?? '';
		$json    = self::unb64( $payload );
		$data    = false === $json ? null : json_decode( $json, true );
		return is_array( $data ) && isset( $data['s'] ) && is_int( $data['s'] ) ? $data['s'] : null;
	}

	/**
	 * @param int $current_version Bump the subscription's link version to revoke all outstanding links.
	 * @return array{s:int,a:string,e:int,v:int}|null
	 */
	public function verify( string $token, int $now, int $current_version = 1 ): ?array {
		$parts = explode( '.', $token );
		if ( 2 !== count( $parts ) ) {
			return null;
		}
		[ $payload, $sig ] = $parts;
		$expected = self::b64( hash_hmac( 'sha256', $payload, $this->secret, true ) );
		if ( ! hash_equals( $expected, $sig ) ) {
			return null;
		}
		$json = self::unb64( $payload );
		$data = false === $json ? null : json_decode( $json, true );
		if ( ! is_array( $data ) || ! isset( $data['s'], $data['a'], $data['e'], $data['v'] ) ) {
			return null;
		}
		if ( (int) $data['e'] < $now || (int) $data['v'] !== $current_version || ! in_array( $data['a'], self::ACTIONS, true ) ) {
			return null;
		}
		return array( 's' => (int) $data['s'], 'a' => (string) $data['a'], 'e' => (int) $data['e'], 'v' => (int) $data['v'] );
	}
}
