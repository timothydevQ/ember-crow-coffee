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
		<p class="ec-notes"><?php echo esc_html( ember_notes_sentence( $c ) ); ?></p>
	<?php endif; ?>
	<?php echo ember_roast_meter( $c ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in ember_roast_meter(). ?>
</div>
