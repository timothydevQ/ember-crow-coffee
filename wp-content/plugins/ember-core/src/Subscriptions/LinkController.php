<?php
/**
 * Handles one-click links from reminder emails: /?ec_link=<signed token>.
 * Shows a confirmation page first (GET must not change state — email scanners pre-fetch links),
 * then applies the action on POST.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

use Ember\Core\Security\SignedLink;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class LinkController {

	public function __construct( private Settings $settings, private Repository $repo ) {}

	public function register(): void {
		add_action( 'template_redirect', array( $this, 'handle' ), 5 );
	}

