<?php
/**
 * One subscription card in My Account. Variables: $sub (row), $product (WC_Product|false), $this (MyAccount).
 *
 * @package Ember\Core
 */

defined( 'ABSPATH' ) || exit;

$ec_status = (string) $sub['status'];
$ec_next   = wp_date( 'l, M j', strtotime( (string) $sub['next_renewal'] ) );
$ec_badge  = array(
	'active'   => __( 'Active', 'ember-core' ),
	'paused'   => __( 'Paused', 'ember-core' ),
	'past_due' => __( 'Payment needed', 'ember-core' ),
)[ $ec_status ] ?? $ec_status;
?>
<section class="ec-sub ec-sub--<?php echo esc_attr( $ec_status ); ?>">
	<header class="ec-sub__head">
		<h3><?php echo esc_html( $product ? $product->get_name() : __( 'Coffee', 'ember-core' ) ); ?> × <?php echo (int) $sub['qty']; ?></h3>
		<span class="ec-sub__badge"><?php echo esc_html( $ec_badge ); ?></span>
	</header>
	<p>
		<?php
		echo esc_html(
			'paused' === $ec_status
				/* translators: %s: date */
				? sprintf( __( 'Paused — resumes automatically on %s.', 'ember-core' ), $ec_next )
				/* translators: 1: date 2: grind 3: weeks */
				: sprintf( _n( 'Next roast %1$s · %2$s · every %3$d week', 'Next roast %1$s · %2$s · every %3$d weeks', (int) $sub['interval_weeks'], 'ember-core' ), $ec_next, $sub['grind'], (int) $sub['interval_weeks'] )
		);
		?>
	</p>

	<form method="post" class="ec-sub__actions">
		<?php wp_nonce_field( 'ec_sub_manage' ); ?>
		<input type="hidden" name="ec_sub_id" value="<?php echo esc_attr( (string) $sub['id'] ); ?>">
		<?php if ( 'active' === $ec_status ) : ?>
			<button class="button" name="ec_sub_action" value="skip"><?php esc_html_e( 'Skip next delivery', 'ember-core' ); ?></button>
			<button class="button" name="ec_sub_action" value="pause"><?php esc_html_e( 'Pause 4 weeks', 'ember-core' ); ?></button>
		<?php elseif ( 'paused' === $ec_status ) : ?>
			<button class="button alt" name="ec_sub_action" value="resume"><?php esc_html_e( 'Resume now', 'ember-core' ); ?></button>
		<?php endif; ?>
	</form>

	<details class="ec-sub__edit">
		<summary><?php esc_html_e( 'Change grind or frequency', 'ember-core' ); ?></summary>
		<form method="post">
			<?php wp_nonce_field( 'ec_sub_manage' ); ?>
			<input type="hidden" name="ec_sub_id" value="<?php echo esc_attr( (string) $sub['id'] ); ?>">
			<label><?php esc_html_e( 'Grind', 'ember-core' ); ?>
				<select name="ec_grind">
					<?php foreach ( \Ember\Core\Subscriptions\MyAccount::grinds() as $ec_g ) : ?>
						<option <?php selected( $sub['grind'], $ec_g ); ?>><?php echo esc_html( $ec_g ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Every', 'ember-core' ); ?>
				<select name="ec_weeks">
					<?php foreach ( array( 1, 2, 3, 4 ) as $ec_w ) : ?>
						<option value="<?php echo esc_attr( (string) $ec_w ); ?>" <?php selected( (int) $sub['interval_weeks'], $ec_w ); ?>><?php echo esc_html( sprintf( /* translators: %d: weeks */ _n( '%d week', '%d weeks', $ec_w, 'ember-core' ), $ec_w ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<button class="button" name="ec_sub_action" value="update"><?php esc_html_e( 'Save', 'ember-core' ); ?></button>
		</form>
	</details>

	<details class="ec-sub__cancel">
		<summary><?php esc_html_e( 'Cancel subscription', 'ember-core' ); ?></summary>
		<form method="post">
			<?php wp_nonce_field( 'ec_sub_manage' ); ?>
			<input type="hidden" name="ec_sub_id" value="<?php echo esc_attr( (string) $sub['id'] ); ?>">
			<p><?php esc_html_e( 'Too much coffee? Skipping or pausing might be easier. If you still want to cancel, we\'d love to know why:', 'ember-core' ); ?></p>
			<select name="ec_reason">
				<option value=""><?php esc_html_e( 'Prefer not to say', 'ember-core' ); ?></option>
				<option><?php esc_html_e( 'Too much coffee', 'ember-core' ); ?></option>
				<option><?php esc_html_e( 'Too expensive', 'ember-core' ); ?></option>
				<option><?php esc_html_e( 'Didn\'t love the taste', 'ember-core' ); ?></option>
				<option><?php esc_html_e( 'Moving / other', 'ember-core' ); ?></option>
			</select>
			<button class="button ec-danger" name="ec_sub_action" value="cancel"><?php esc_html_e( 'Cancel subscription', 'ember-core' ); ?></button>
		</form>
	</details>
</section>
