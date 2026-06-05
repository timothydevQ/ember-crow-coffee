<?php
/**
 * Async Cloudflare cache purge when a coffee's price, availability or content changes.
 * (The VPS also runs nginx FastCGI cache; deploy.sh clears that one.)
 *
 * @package Ember\Core
 */

namespace Ember\Core\Integrations;

defined( 'ABSPATH' ) || exit;

final class CloudflarePurge {

	public const HOOK = 'ember_cf_purge';

	/** @var array<string,true> */
	private array $urls = array();

