<?php
/**
 * WordPress-level hardening. Network-level protection (WAF, rate limits, IP bans) lives in
 * Cloudflare and fail2ban — see AuthLog and infra/vps/fail2ban.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Security;

defined( 'ABSPATH' ) || exit;

final class Hardening {

