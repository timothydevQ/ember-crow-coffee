<?php
/**
 * Tasting notes + roast meter under the product title.
 *
 * @package EmberElementor
 * @var array{coffee:\Ember\Core\Catalog\CoffeeProfile} $args
 */

defined( 'ABSPATH' ) || exit;

$c = $args['coffee'];
?>
<div class="ec-summary">
	<?php if ( $c->notes ) : ?>
		<ul class="ec-notes" aria-label="<?php esc_attr_e( 'Tasting notes', 'ember-elementor' ); ?>">
			<?php foreach ( $c->notes as $note ) : ?>
				<li><?php echo esc_html( $note ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php echo ember_roast_meter( $c ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in ember_roast_meter(). ?>
</div>
