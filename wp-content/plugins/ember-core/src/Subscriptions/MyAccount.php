<?php
/**
 * My Account → Coffee subscriptions: skip, pause, change grind/frequency, cancel.
 * Self-service is the #1 retention feature: people cancel when they can't easily skip.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class MyAccount {

	public const ENDPOINT = 'coffee-subscriptions';
	private const GRINDS  = array( 'Whole bean', 'Drip', 'Pour over', 'French press', 'Espresso' );

	public function __construct( private Settings $settings, private Repository $repo ) {}

