<?php
/**
 * Ember & Crow sample catalog: categories and products.
 *
 * Read by scripts/catalog/seed.php. Image names refer to files in scripts/catalog/images/
 * (CREDITS.md there lists each photo's source and licence). Prices are USD, weights are oz.
 *
 * `coffee` becomes the `_ec_coffee` meta (Ember\Core\Catalog\CoffeeProfile): it drives the
 * tasting-note chips, roast meter, brew guide tab and the roast planner's batch maths.
 * Coffees are variable products (Size); grind is chosen on the product page and stored on
 * the line item, so one variation per size keeps the catalog small.
 *
 * @package EmberCrow
 */

return array(
	'categories' => array(
		'single-origin' => array(
			'name'        => 'Single origin',
			'description' => 'One farm or washing station per bag, roasted to show where it was grown.',
		),
		'blends'        => array(
			'name'        => 'Blends & espresso',
			'description' => 'Consistent, forgiving coffees built for milk drinks and everyday brewing.',
		),
		'gear'          => array(
			'name'        => 'Brew gear',
			'description' => 'The short list of tools we use on the roastery bench.',
		),
		'wholesale'     => array(
			'name'        => 'Wholesale',
			'description' => 'Café packs for approved wholesale accounts.',
		),
	),

	'products'   => array(

