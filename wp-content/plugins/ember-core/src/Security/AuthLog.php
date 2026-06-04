<?php
/**
 * Writes authentication failures to a log file that fail2ban watches on the VPS
 * (infra/vps/fail2ban). fail2ban then bans the attacker *at Cloudflare's edge* via the API —
 * banning at the server firewall would do nothing, because every request arrives from a
 * Cloudflare IP. Covers wp-login.php, WooCommerce My Account logins and XML-RPC probes.
 *
 * Line format (matched by filter.d/ember-wordpress.conf):
 *   2026-12-04T20:31:07+00:00 ember-auth fail ip=203.0.113.7 user="admin" via=wp-login
 *
 * @package Ember\Core
 */

namespace Ember\Core\Security;

defined( 'ABSPATH' ) || exit;

final class AuthLog {

