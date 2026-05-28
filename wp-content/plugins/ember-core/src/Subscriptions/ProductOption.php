<?php
/**
 * "Subscribe & save" on the product page → cart → order → subscription rows.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

use Ember\Core\Catalog\CoffeeAdmin;
use Ember\Core\Roasting\RoastHooks;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class ProductOption {

	public function __construct( private Settings $settings ) {}

