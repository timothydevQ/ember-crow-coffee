<?php
/**
 * E-commerce analytics via Cloudflare Zaraz (third-party tags run at the edge, not in the
 * browser — zero JS cost for GA4/Meta pixels). Falls back to dataLayer when Zaraz isn't on.
 *
 * Events: view_item, begin_checkout, purchase (dedup per order) and subscription-specific
 * `subscription_started` (with interval) so LTV can be modelled per acquisition channel.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Integrations;

defined( 'ABSPATH' ) || exit;

final class Analytics {

	/** @var list<array{0:string,1:array<string,mixed>}> */
	private array $events = array();

