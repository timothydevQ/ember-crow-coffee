<?php
/**
 * Handles one-click links from reminder emails: /?ec_link=<signed token>.
 * Shows a confirmation page first (GET must not change state — email scanners pre-fetch links),
 * then applies the action on POST.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

use Ember\Core\Security\SignedLink;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class LinkController {

	public function __construct( private Settings $settings, private Repository $repo ) {}

	public function register(): void {
		add_action( 'template_redirect', array( $this, 'handle' ), 5 );
	}

	private function links(): SignedLink {
		return new SignedLink( defined( 'EMBER_LINK_SECRET' ) ? (string) EMBER_LINK_SECRET : wp_salt( 'ember_links' ) );
	}

	public function handle(): void {
		$token = isset( $_REQUEST['ec_link'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['ec_link'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the signed token is the credential
		if ( '' === $token ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex' );

		$sid    = SignedLink::peek_subscription( $token );
		$sub    = $sid ? $this->repo->find( $sid ) : null;
		$parsed = $sub ? $this->links()->verify( $token, time(), (int) $sub['link_version'] ) : null;

		if ( ! $parsed || ! $sub || 'cancelled' === $sub['status'] ) {
			wp_die(
				esc_html__( 'This link has expired or was already used. You can manage your subscription from your account.', 'ember-core' ),
				esc_html__( 'Link expired', 'ember-core' ),
				array(
					'response'  => 410,
					'link_url'  => esc_url( wc_get_account_endpoint_url( MyAccount::ENDPOINT ) ),
					'link_text' => esc_html__( 'Go to my account', 'ember-core' ),
				)
			);
		}

		$label = 'skip' === $parsed['a'] ? __( 'Skip this delivery', 'ember-core' ) : __( 'Pause for 4 weeks', 'ember-core' );

		if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) ) {
			$form = '<form method="post"><input type="hidden" name="ec_link" value="' . esc_attr( $token ) . '"><p><button type="submit" class="button" style="font-size:1.1em">' . esc_html( $label ) . '</button></p></form>';
			wp_die(
				wp_kses(
					$form,
					array(
						'form'   => array( 'method' => true ),
						'input'  => array(
							'type'  => true,
							'name'  => true,
							'value' => true,
						),
						'p'      => array(),
						'button' => array(
							'type'  => true,
							'class' => true,
							'style' => true,
						),
					)
				),
				esc_html__( 'Confirm', 'ember-core' ),
				array( 'response' => 200 )
			);
		}

		$id   = (int) $sub['id'];
		$next = new \DateTimeImmutable( $sub['next_renewal'], wp_timezone() );
		if ( 'skip' === $parsed['a'] ) {
			$new = $this->settings->renewals()->after( $next, (int) $sub['interval_weeks'] );
			$this->repo->update(
				$id,
				array(
					'next_renewal' => $new->format( 'Y-m-d' ),
					'link_version' => (int) $sub['link_version'] + 1,
				),
				'active'
			);
		} else {
			$new = $this->settings->renewals()->pause( $next, $this->settings->now(), 4 );
			$this->repo->update(
				$id,
				array(
					'status'       => 'paused',
					'next_renewal' => $new->format( 'Y-m-d' ),
					'link_version' => (int) $sub['link_version'] + 1,
				)
			);
		}
		$this->repo->log( $id, 'email_' . $parsed['a'], null, 'to ' . $new->format( 'Y-m-d' ), 'customer-link' );
		/* translators: %s: date */
		wp_die( esc_html( sprintf( __( 'Done! Your next roast is %s.', 'ember-core' ), wp_date( 'l, M j', $new->getTimestamp() ) ) ), esc_html__( 'Updated', 'ember-core' ), array( 'response' => 200 ) );
	}
}
