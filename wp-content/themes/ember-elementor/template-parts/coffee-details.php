<?php
/**
 * "The coffee" tab: origin facts.
 *
 * @package EmberElementor
 * @var array{coffee:\Ember\Core\Catalog\CoffeeProfile} $args
 */

defined( 'ABSPATH' ) || exit;

$c    = $args['coffee'];
$rows = array_filter(
	array(
		__( 'Origin', 'ember-elementor' )      => $c->origin,
		__( 'Region', 'ember-elementor' )      => $c->region,
		__( 'Process', 'ember-elementor' )     => ucfirst( $c->process ),
		__( 'Altitude', 'ember-elementor' )    => $c->altitude_m ? number_format_i18n( $c->altitude_m ) . ' m' : '',
		__( 'Roast', 'ember-elementor' )       => $c->roast_label(),
		__( 'Tastes like', 'ember-elementor' ) => implode( ', ', $c->notes ),
	)
);
?>
<dl class="ec-facts">
	<?php foreach ( $rows as $label => $value ) : ?>
		<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
	<?php endforeach; ?>
</dl>
<p class="ec-facts__note"><?php esc_html_e( 'Every bag is stamped with its roast date. Coffee is at its best between 4 and 21 days after roasting — which is exactly when ours arrives.', 'ember-elementor' ); ?></p>
