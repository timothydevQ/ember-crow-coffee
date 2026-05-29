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
