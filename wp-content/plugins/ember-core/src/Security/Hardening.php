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
		add_filter( 'wp_headers', static function ( array $h ): array {
			unset( $h['X-Pingback'] );
			return $h;
		} );
		add_filter( 'rest_endpoints', static function ( array $e ): array {
			if ( ! current_user_can( 'list_users' ) ) {
				unset( $e['/wp/v2/users'], $e['/wp/v2/users/(?P<id>[\d]+)'] );
			}
			return $e;
		} );
		add_action( 'template_redirect', array( $this, 'headers' ), 0 );
		add_action( 'template_redirect', static function (): void {
			if ( isset( $_GET['author'] ) && ! is_admin() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				wp_safe_redirect( home_url( '/' ), 301 );
				exit;
			}
		}, 1 );
		add_filter( 'login_errors', static fn() => esc_html__( 'Incorrect username or password.', 'ember-core' ) );
		// Wholesale accounts can place large Net-30 orders: require strong passwords at registration.
		add_action( 'woocommerce_register_post', array( $this, 'password_strength' ), 10, 3 );
	}

