<?php
/**
 * WordPress-level hardening. Network-level protection (WAF, rate limits, IP bans) lives in
 * Cloudflare and fail2ban — see AuthLog and infra/vps/fail2ban.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Security;

defined( 'ABSPATH' ) || exit;

final class Hardening {

	public function register(): void {
		add_filter( 'xmlrpc_enabled', '__return_false' );
		remove_action( 'wp_head', 'wp_generator' );
		add_filter(
			'wp_headers',
			static function ( array $h ): array {
				unset( $h['X-Pingback'] );
				return $h;
			}
		);
		add_filter(
			'rest_endpoints',
			static function ( array $e ): array {
				if ( ! current_user_can( 'list_users' ) ) {
					unset( $e['/wp/v2/users'], $e['/wp/v2/users/(?P<id>[\d]+)'] );
				}
				return $e;
			}
		);
		add_action( 'template_redirect', array( $this, 'headers' ), 0 );
		add_action(
			'template_redirect',
			static function (): void {
				if ( isset( $_GET['author'] ) && ! is_admin() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					wp_safe_redirect( home_url( '/' ), 301 );
					exit;
				}
			},
			1
		);
		add_filter( 'login_errors', static fn() => esc_html__( 'Incorrect username or password.', 'ember-core' ) );
		// Wholesale accounts can place large Net-30 orders: require strong passwords at registration.
		add_action( 'woocommerce_register_post', array( $this, 'password_strength' ), 10, 3 );
	}

	public function headers(): void {
		if ( headers_sent() ) {
			return;
		}
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(self "https://js.stripe.com")' );
		header( "Content-Security-Policy-Report-Only: default-src 'self'; script-src 'self' 'unsafe-inline' https://js.stripe.com https://www.paypal.com; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; connect-src 'self' https://api.stripe.com https://www.paypal.com; frame-src https://js.stripe.com https://hooks.stripe.com https://www.paypal.com; frame-ancestors 'self'; object-src 'none'; base-uri 'self'" );
		if ( is_ssl() ) {
			header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
		}
		if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
			header( 'Cache-Control: no-store, private' );
		}
	}

	public function password_strength( string $username, string $email, \WP_Error $errors ): void {
		// WooCommerce has already verified the registration nonce. Passwords are checked as typed: sanitizing would change them.
		$pw = (string) wp_unslash( $_POST['password'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' !== $pw && ( strlen( $pw ) < 12 || ! preg_match( '/[A-Za-z]/', $pw ) || ! preg_match( '/\d/', $pw ) ) ) {
			$errors->add( 'ec_weak_password', esc_html__( 'Please use at least 12 characters with letters and numbers.', 'ember-core' ) );
		}
	}
}
