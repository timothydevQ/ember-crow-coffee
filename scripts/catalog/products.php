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

		/* ------------------------------------------------------- Single origin */
		array(
			'sku'         => 'EC-ETH-YIRGA',
			'name'        => 'Ethiopia Yirgacheffe',
			'category'    => 'single-origin',
			'featured'    => true,
			'images'      => array( 'ethiopia-yirgacheffe', 'kraft-bag' ),
			'prices'      => array( 19, 46 ),
			'coffee'      => array( 'origin' => 'Ethiopia', 'region' => 'Yirgacheffe, Gedeo', 'process' => 'washed', 'roast' => 2, 'altitude_m' => 2000, 'notes' => array( 'jasmine', 'bergamot', 'lemon curd' ) ),
			'short'       => 'Floral and bright, with a tea-like body and a lemony finish.',
			'description' => '<p>Grown by smallholders around Yirgacheffe and processed at a community washing station, this is the coffee we use to show people what a light roast can do. Expect jasmine on the nose, bergamot in the cup and a clean, lemon-curd sweetness as it cools.</p><p>Best as pour-over or filter. We roast it light enough to keep the florals and long enough that it never tastes sour.</p>',
		),
		array(
			'sku'         => 'EC-KEN-NYERI',
			'name'        => 'Kenya Nyeri',
			'category'    => 'single-origin',
			'featured'    => true,
			'images'      => array( 'kenya-nyeri', 'kraft-bag' ),
			'prices'      => array( 21, 50 ),
			'coffee'      => array( 'origin' => 'Kenya', 'region' => 'Nyeri', 'process' => 'washed', 'roast' => 2, 'altitude_m' => 1800, 'notes' => array( 'blackcurrant', 'grapefruit', 'brown sugar' ) ),
			'short'       => 'Juicy and structured: blackcurrant up front, brown sugar to finish.',
			'description' => '<p>Kenyan coffees are known for a bright, savoury-sweet acidity, and this lot from the slopes of Mount Kenya is a textbook example. Blackcurrant and pink grapefruit lead, with a brown-sugar finish that rounds it out.</p><p>Brilliant as filter coffee; surprisingly good as a long black.</p>',
		),
		array(
			'sku'         => 'EC-COL-HUILA',
			'name'        => 'Colombia Huila',
			'category'    => 'single-origin',
			'featured'    => true,
			'images'      => array( 'colombia-huila', 'kraft-bag' ),
			'prices'      => array( 17, 42 ),
			'coffee'      => array( 'origin' => 'Colombia', 'region' => 'Huila', 'process' => 'washed', 'roast' => 3, 'altitude_m' => 1700, 'notes' => array( 'red apple', 'caramel', 'milk chocolate' ) ),
			'short'       => 'Balanced and sweet. The one everybody likes.',
			'description' => '<p>A crowd-pleaser from the southern Andes: red apple, caramel and milk chocolate, with enough body to stand up to milk. If you are buying one coffee for a household with different tastes, buy this one.</p><p>Works in every brewer we own, from drip machine to moka pot.</p>',
		),
		array(
			'sku'         => 'EC-SUM-GAYO',
			'name'        => 'Sumatra Gayo',
			'category'    => 'single-origin',
			'images'      => array( 'sumatra-gayo', 'kraft-bag' ),
			'prices'      => array( 17, 42 ),
			'coffee'      => array( 'origin' => 'Indonesia', 'region' => 'Aceh, Gayo highlands', 'process' => 'wet-hulled', 'roast' => 4, 'altitude_m' => 1400, 'notes' => array( 'cedar', 'dark chocolate', 'brown spice' ) ),
			'short'       => 'Heavy, earthy and low in acidity. Great with milk.',
			'description' => '<p>Wet-hulling, the traditional process in Sumatra, gives this coffee its heavy body and low acidity. Cedar, dark chocolate and a little brown spice: a cold-morning coffee.</p><p>Excellent in a French press or with a splash of milk.</p>',
		),

		/* --------------------------------------------------- Blends & espresso */
		array(
			'sku'         => 'EC-CROW-BLEND',
			'name'        => "Crow's Nest Espresso",
			'category'    => 'blends',
			'featured'    => true,
			'images'      => array( 'crows-nest-espresso', 'kraft-bag' ),
			'prices'      => array( 16, 39 ),
			'coffee'      => array( 'origin' => 'Brazil & Colombia', 'region' => 'Blend', 'process' => 'natural/washed', 'roast' => 4, 'altitude_m' => 1200, 'notes' => array( 'cocoa', 'hazelnut', 'molasses' ) ),
			'short'       => 'Our house espresso. Thick crema, chocolatey shots, forgiving in any machine.',
			'description' => '<p>A natural Brazil for body and sweetness, a washed Colombia for structure. It pulls a syrupy, cocoa-and-hazelnut shot across a wide range of grind settings, which is why most of our café partners pour it.</p><p>Also makes a very good moka pot or strong French press.</p>',
		),
		array(
			'sku'         => 'EC-DECAF',
			'name'        => 'Swiss Water Decaf',
			'category'    => 'blends',
			'featured'    => true,
			'images'      => array( 'swiss-water-decaf', 'kraft-bag' ),
			'prices'      => array( 18, 44 ),
			'coffee'      => array( 'origin' => 'Mexico', 'region' => 'Chiapas', 'process' => 'swiss water decaf', 'roast' => 3, 'altitude_m' => 1300, 'notes' => array( 'toffee', 'almond', 'cocoa' ) ),
			'short'       => 'All of the flavour, 99.9% caffeine-free, decaffeinated with water only.',
			'description' => '<p>Decaffeinated using only water, temperature and time, then roasted with the same care as everything else on the menu. Toffee, almond and cocoa: nobody will know.</p>',
		),

		/* ------------------------------------------------------------- Gear */
		array(
			'sku'         => 'EC-GEAR-DRIPPER',
			'name'        => 'Glass Dripper & Server',
			'category'    => 'gear',
			'images'      => array( 'pour-over-set' ),
			'price'       => 42,
			'weight'      => 28,
			'stock'       => 24,
			'short'       => 'Heat-resistant glass dripper with a 600 ml server. Brews one to three cups.',
			'description' => '<p>The pour-over set we use for tastings. Borosilicate glass dripper and server, dishwasher safe. Takes standard cone filters.</p>',
		),
		array(
			'sku'         => 'EC-GEAR-KETTLE',
			'name'        => 'Gooseneck Pour-Over Kettle',
			'category'    => 'gear',
			'images'      => array( 'gooseneck-kettle' ),
			'price'       => 64,
			'weight'      => 36,
			'stock'       => 15,
			'short'       => 'A slow, steady pour for even extraction. 1 litre, stovetop safe.',
			'description' => '<p>A narrow gooseneck spout gives you control over flow rate, which matters more for pour-over than almost anything else. Matte black steel with a walnut-finish handle; works on gas, electric and induction.</p>',
		),
		array(
			'sku'         => 'EC-GEAR-GRINDER',
			'name'        => 'Hand Coffee Grinder',
			'category'    => 'gear',
			'images'      => array( 'hand-grinder' ),
			'price'       => 58,
			'weight'      => 40,
			'stock'       => 12,
			'short'       => 'Burr grinder with a catch drawer. Adjustable from espresso to French press.',
			'description' => '<p>Freshly ground coffee is the single biggest upgrade to home brewing. This box grinder uses conical steel burrs for an even grind and holds enough for four cups in its drawer.</p>',
		),
		array(
			'sku'         => 'EC-GEAR-PRESS',
			'name'        => 'French Press, 34 oz',
			'category'    => 'gear',
			'images'      => array( 'french-press' ),
			'price'       => 36,
			'weight'      => 30,
			'stock'       => 20,
			'short'       => 'Glass and stainless steel with a bamboo handle. Eight cups.',
			'description' => '<p>Full-bodied coffee with nothing but a kettle. Borosilicate glass beaker, four-part stainless filter and a bamboo lid and handle.</p>',
		),
		array(
			'sku'         => 'EC-GEAR-FILTER',
			'name'        => 'Paper Filters (100)',
			'category'    => 'gear',
			'images'      => array( 'paper-filters' ),
			'price'       => 7,
			'weight'      => 4,
			'stock'       => 200,
			'short'       => 'Unbleached cone filters, size 02. Rinse before brewing.',
			'description' => '<p>Oxygen-whitened cone filters that fit our glass dripper and most size-02 brewers.</p>',
		),

		/* -------------------------------------------------------- Wholesale */
		array(
			'sku'         => 'EC-WHOLESALE-5LB',
			'name'        => "Crow's Nest Espresso, 5 lb",
			'category'    => 'wholesale',
			'hidden'      => true,
			'images'      => array( 'crows-nest-espresso' ),
			'price'       => 95,
			'weight'      => 80,
			'coffee'      => array( 'origin' => 'Brazil & Colombia', 'region' => 'Blend', 'process' => 'natural/washed', 'roast' => 4, 'altitude_m' => 1200, 'notes' => array( 'cocoa', 'hazelnut', 'molasses' ) ),
			'short'       => 'Café pack. Roasted to order.',
			'description' => '',
		),
	),
);
