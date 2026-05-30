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

