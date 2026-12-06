<?php
/**
 * Wholesale applications → review → approval (role + credit limit).
 *
 *   [ember_wholesale_application]  public form (logged-in customers apply; guests are asked to register)
 *   Users → profile → "Wholesale account" panel for the roaster to approve and set terms
 *   wp ember wholesale approve <user> --credit=2000
 *
 * @package Ember\Core
 */

namespace Ember\Core\Wholesale;

defined( 'ABSPATH' ) || exit;

final class Accounts {

	public const ROLE = 'ec_wholesale';

	public function register(): void {
		add_shortcode( 'ember_wholesale_application', array( $this, 'form' ) );
		add_action( 'template_redirect', array( $this, 'submit' ) );
		add_action( 'show_user_profile', array( $this, 'profile_panel' ) );
		add_action( 'edit_user_profile', array( $this, 'profile_panel' ) );
		add_action( 'edit_user_profile_update', array( $this, 'profile_save' ) );
	}

	public static function is_wholesale( ?int $user_id = null ): bool {
		$user = $user_id ? get_userdata( $user_id ) : wp_get_current_user();
		return $user && in_array( self::ROLE, (array) $user->roles, true );
	}

	public static function credit_limit( int $user_id ): float {
		return (float) get_user_meta( $user_id, '_ec_credit_limit', true );
	}

	public static function approve( int $user_id, float $credit_limit ): void {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}
		$user->add_role( self::ROLE );
		update_user_meta( $user_id, '_ec_wholesale_status', 'approved' );
		update_user_meta( $user_id, '_ec_credit_limit', max( 0, $credit_limit ) );
		$m = WC()->mailer();
		$s = __( 'Your Ember & Crow wholesale account is approved', 'ember-core' );
		$m->send( $user->user_email, $s, $m->wrap_message( $s, '<p>' . esc_html__( 'Wholesale pricing now applies automatically when you\'re logged in, and you can pay by invoice (Net 30). Minimum order 5 lb.', 'ember-core' ) . '</p>' ), array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	public function form(): string {
		if ( self::is_wholesale() ) {
			return '<p class="ec-ws-note">' . esc_html__( 'You\'re set up for wholesale — prices in the shop already include your discount.', 'ember-core' ) . '</p>';
		}
		if ( ! is_user_logged_in() ) {
			return '<p>' . sprintf( /* translators: %s: link */ esc_html__( 'Please %s first, then apply here.', 'ember-core' ), '<a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'create an account or log in', 'ember-core' ) . '</a>' ) . '</p>';
		}
		if ( 'pending' === get_user_meta( get_current_user_id(), '_ec_wholesale_status', true ) ) {
			return '<p class="ec-ws-note">' . esc_html__( 'Thanks — your application is with our team. We usually reply within 2 business days.', 'ember-core' ) . '</p>';
		}
		ob_start();
		?>
		<form method="post" class="ec-ws-form">
			<?php wp_nonce_field( 'ec_ws_apply' ); ?>
			<p><label><?php esc_html_e( 'Business name', 'ember-core' ); ?> <input type="text" name="ec_business" required maxlength="120"></label></p>
			<p><label><?php esc_html_e( 'Business type', 'ember-core' ); ?>
				<select name="ec_type"><option>Café</option><option>Restaurant</option><option>Office</option><option>Grocery / retail</option><option>Other</option></select></label></p>
			<p><label><?php esc_html_e( 'Estimated coffee per week (lb)', 'ember-core' ); ?> <input type="number" name="ec_volume" min="1" max="2000" required></label></p>
			<p><label><?php esc_html_e( 'Sales tax resale certificate # (optional)', 'ember-core' ); ?> <input type="text" name="ec_resale" maxlength="40" autocomplete="off"></label></p>
			<p><button class="button alt" name="ec_ws_apply" value="1"><?php esc_html_e( 'Apply for wholesale', 'ember-core' ); ?></button></p>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	public function submit(): void {
		if ( empty( $_POST['ec_ws_apply'] ) || ! is_user_logged_in() ) {
			return;
		}
		check_admin_referer( 'ec_ws_apply' );
		$uid = get_current_user_id();
		update_user_meta( $uid, '_ec_wholesale_status', 'pending' );
		update_user_meta(
			$uid,
			'_ec_wholesale_application',
			array(
				'business' => sanitize_text_field( wp_unslash( $_POST['ec_business'] ?? '' ) ),
				'type'     => sanitize_text_field( wp_unslash( $_POST['ec_type'] ?? '' ) ),
				'volume'   => absint( $_POST['ec_volume'] ?? 0 ),
				'resale'   => sanitize_text_field( wp_unslash( $_POST['ec_resale'] ?? '' ) ),
				'date'     => current_time( 'mysql' ),
			)
		);
		wp_mail( get_option( 'admin_email' ), 'New wholesale application', 'Review: ' . admin_url( 'user-edit.php?user_id=' . $uid ) );
		wc_add_notice( __( 'Application received — we\'ll be in touch within 2 business days.', 'ember-core' ) );
		wp_safe_redirect( wp_get_referer() ?: home_url() );
		exit;
	}

	public function profile_panel( \WP_User $user ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$app    = (array) get_user_meta( $user->ID, '_ec_wholesale_application', true );
		$status = (string) get_user_meta( $user->ID, '_ec_wholesale_status', true ) ?: 'none';
		wp_nonce_field( 'ec_ws_admin', 'ec_ws_admin_nonce' );
		echo '<h2>' . esc_html__( 'Wholesale account', 'ember-core' ) . '</h2><table class="form-table"><tr><th>' . esc_html__( 'Status', 'ember-core' ) . '</th><td><select name="ec_ws_status">';
		foreach ( array( 'none', 'pending', 'approved', 'suspended' ) as $s ) {
			echo '<option ' . selected( $status, $s, false ) . '>' . esc_html( $s ) . '</option>';
		}
		echo '</select></td></tr><tr><th>' . esc_html__( 'Credit limit ($)', 'ember-core' ) . '</th><td><input type="number" name="ec_credit" min="0" step="100" value="' . esc_attr( (string) self::credit_limit( $user->ID ) ) . '"></td></tr>';
		if ( $app ) {
			echo '<tr><th>' . esc_html__( 'Application', 'ember-core' ) . '</th><td>' . esc_html( sprintf( '%s (%s) — ~%d lb/week — resale #%s — %s', $app['business'] ?? '', $app['type'] ?? '', $app['volume'] ?? 0, $app['resale'] ?? '—', $app['date'] ?? '' ) ) . '</td></tr>';
		}
		echo '</table>';
	}

	public function profile_save( int $user_id ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_POST['ec_ws_admin_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ec_ws_admin_nonce'] ) ), 'ec_ws_admin' ) ) {
			return;
		}
		$status = sanitize_key( wp_unslash( $_POST['ec_ws_status'] ?? 'none' ) );
		$credit = (float) sanitize_text_field( wp_unslash( $_POST['ec_credit'] ?? '0' ) );
		if ( 'approved' === $status && ! self::is_wholesale( $user_id ) ) {
			self::approve( $user_id, $credit );
			return;
		}
		update_user_meta( $user_id, '_ec_wholesale_status', $status );
		update_user_meta( $user_id, '_ec_credit_limit', max( 0, $credit ) );
		if ( in_array( $status, array( 'suspended', 'none' ), true ) ) {
			get_userdata( $user_id )?->remove_role( self::ROLE );
		}
	}
}
