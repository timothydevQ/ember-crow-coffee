<?php
/**
 * Writes authentication failures to a log file that fail2ban watches on the VPS
 * (infra/vps/fail2ban). fail2ban then bans the attacker *at Cloudflare's edge* via the API —
 * banning at the server firewall would do nothing, because every request arrives from a
 * Cloudflare IP. Covers wp-login.php, WooCommerce My Account logins and XML-RPC probes.
 *
 * Line format (matched by filter.d/ember-wordpress.conf):
 *   2026-12-04T20:31:07+00:00 ember-auth fail ip=203.0.113.7 user="admin" via=wp-login
 *
 * @package Ember\Core
 */

namespace Ember\Core\Security;

defined( 'ABSPATH' ) || exit;

final class AuthLog {

	public function register(): void {
		add_action( 'wp_login_failed', array( $this, 'failed' ), 10, 1 );
		add_action( 'xmlrpc_call', static fn() => self::write( 'xmlrpc', '-', 'xmlrpc' ) );
	}

	public function failed( string $username ): void {
		$via = isset( $_POST['woocommerce-login-nonce'] ) ? 'my-account' : 'wp-login'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only classification
		self::write( 'fail', $username, $via );
	}

	/**
	 * Real client IP. Trusted only because nginx on the VPS sets REMOTE_ADDR from CF-Connecting-IP
	 * exclusively for Cloudflare's address ranges (real_ip_from), and the firewall drops
	 * everything that isn't Cloudflare.
	 */
	public static function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}

	public static function format( string $event, string $ip, string $user, string $via, int $time ): string {
		// Strip anything that could forge a second log line or break the fail2ban regex.
		$user = substr( preg_replace( '/[^\w.@+-]/', '_', $user ) ?? '', 0, 60 );
		return sprintf( "%s ember-auth %s ip=%s user=\"%s\" via=%s\n", gmdate( 'c', $time ), $event, $ip, $user, preg_replace( '/\W/', '', $via ) );
	}

	private static function write( string $event, string $user, string $via ): void {
		$file = defined( 'EMBER_AUTH_LOG' ) ? (string) EMBER_AUTH_LOG : '';
		if ( '' === $file || ! is_writable( dirname( $file ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- system log dir outside WP_Filesystem.
			return;
		}
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		@file_put_contents( $file, self::format( $event, self::client_ip(), $user, $via, time() ), FILE_APPEND | LOCK_EX );
	}
}
