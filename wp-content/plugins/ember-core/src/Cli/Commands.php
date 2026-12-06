<?php
/**
 * wp ember <roast-plan|renewals|subscriptions|wholesale|deliveries|audit|purge>
 *
 * @package Ember\Core
 */

namespace Ember\Core\Cli;

use Ember\Core\Delivery\SlotPicker;
use Ember\Core\Integrations\CloudflarePurge;
use Ember\Core\Roasting\RoastPlan;
use Ember\Core\Roasting\RoastPlanner;
use Ember\Core\Subscriptions\Renewals;
use Ember\Core\Subscriptions\Repository;
use Ember\Core\Support\Settings;
use Ember\Core\Wholesale\Accounts;

defined( 'ABSPATH' ) || exit;

final class Commands {

	public function __construct( private Settings $settings, private Repository $subs ) {}

	/**
	 * What to roast.
	 *
	 * ## OPTIONS
	 * [--date=<Y-m-d>]
	 * : Roast date (default: next roast).
	 *
	 * [--format=<format>]
	 * : table|csv|json
	 *
	 * @subcommand roast-plan
	 */
	public function roast_plan( array $args, array $assoc ): void {
		$date = $assoc['date'] ?? $this->settings->roasts()->next_roast( $this->settings->now() )->format( 'Y-m-d' );
		$plan = ( new RoastPlan() )->aggregate( ( new RoastPlanner( $this->settings ) )->lines_for( $date ) );
		\WP_CLI::log( "Roast plan for {$date}" );
		$rows = array();
		foreach ( $plan as $coffee => $r ) {
			$rows[] = array(
				'coffee'  => $coffee,
				'bags'    => $r['bags'],
				'green_g' => $r['green_g'],
				'batches' => $r['batches'],
				'grind'   => wp_json_encode( $r['grinds'] ),
			);
		}
		\WP_CLI\Utils\format_items( $assoc['format'] ?? 'table', $rows, array( 'coffee', 'bags', 'green_g', 'batches', 'grind' ) );
	}

	/**
	 * Subscription renewals.
	 *
	 * ## OPTIONS
	 * <action>
	 * : run | reminders | stats
	 */
	public function renewals( array $args ): void {
		$r = new Renewals( $this->settings, $this->subs );
		switch ( $args[0] ?? 'stats' ) {
			case 'run':
				$s = $r->run();
				\WP_CLI::success( sprintf( 'renewed=%d pending_payment=%d failed=%d', $s['renewed'], $s['pending'], $s['failed'] ) );
				break;
			case 'reminders':
				\WP_CLI::success( $r->send_reminders() . ' reminder(s) sent.' );
				break;
			default:
				\WP_CLI\Utils\format_items( 'table', array( $this->subs->counts() ), array_keys( $this->subs->counts() ) );
		}
	}

	/**
	 * Wholesale accounts.
	 *
	 * ## OPTIONS
	 * <action>
	 * : approve
	 *
	 * <user>
	 * : User ID, login or email.
	 *
	 * [--credit=<amount>]
	 * : Credit limit. Default 2000.
	 */
	public function wholesale( array $args, array $assoc ): void {
		$user = get_user_by( is_numeric( $args[1] ?? '' ) ? 'id' : ( is_email( $args[1] ?? '' ) ? 'email' : 'login' ), $args[1] ?? '' );
		if ( 'approve' !== ( $args[0] ?? '' ) || ! $user ) {
			\WP_CLI::error( 'Usage: wp ember wholesale approve <user> [--credit=2000]' );
		}
		Accounts::approve( $user->ID, (float) ( $assoc['credit'] ?? $this->settings->get( 'wholesale_credit_limit' ) ) );
		\WP_CLI::success( "{$user->user_login} approved for wholesale." );
	}

	/**
	 * Driver run sheet for local van deliveries.
	 *
	 * [--date=<Y-m-d>]
	 * : Delivery date (default: today).
	 */
	public function deliveries( array $args, array $assoc ): void {
		$rows = SlotPicker::run_sheet( $assoc['date'] ?? wp_date( 'Y-m-d' ) );
		$rows ? \WP_CLI\Utils\format_items( 'table', $rows, array( 'slot', 'order', 'name', 'address', 'phone' ) ) : \WP_CLI::log( 'No deliveries.' );
	}

	/**
	 * Ops audit — non-zero exit on critical failures.
	 */
	public function audit(): void {
		$prod = 'production' === wp_get_environment_type();
		$rows = array();
		$c    = static function ( string $n, bool $ok, string $d = '', bool $crit = true ) use ( &$rows ): void {
			$rows[] = array(
				'check'  => $n,
				'status' => $ok ? 'ok' : ( $crit ? 'FAIL' : 'warn' ),
				'detail' => $d,
			);
		};
		$c( 'HTTPS', str_starts_with( home_url(), 'https://' ), home_url(), $prod );
		$c( 'WP_DEBUG off', ! ( $prod && WP_DEBUG ) );
		$c( 'File editing disabled', defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT );
		$c( 'Plugin installs disabled', ! $prod || ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ), '', $prod );
		$c( 'Link secret set', defined( 'EMBER_LINK_SECRET' ) && strlen( (string) EMBER_LINK_SECRET ) >= 32, 'signed email links', $prod );
		$c( 'Auth log writable (fail2ban)', defined( 'EMBER_AUTH_LOG' ) && is_writable( dirname( (string) EMBER_AUTH_LOG ) ), (string) ( defined( 'EMBER_AUTH_LOG' ) ? EMBER_AUTH_LOG : '' ), false ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- checks the real log dir that fail2ban reads, not a WP_Filesystem path.
		$c( 'Real cron', defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON, 'systemd timer runs due actions', false );
		$c( 'Object cache', wp_using_ext_object_cache(), '', false );
		$c( 'Renewal job scheduled', function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( 'ember_run_renewals' ) );
		$c( 'Cloudflare purge', CloudflarePurge::configured(), '', false );
		$counts = $this->subs->counts();
		$c( 'Subscriptions', true, sprintf( 'active=%d paused=%d past_due=%d', $counts['active'], $counts['paused'], $counts['past_due'] ) );
		$c( 'Next roast', true, $this->settings->roasts()->next_roast( $this->settings->now() )->format( 'D Y-m-d' ) );
		\WP_CLI\Utils\format_items( 'table', $rows, array( 'check', 'status', 'detail' ) );
		$fails = count( array_filter( $rows, static fn( $r ) => 'FAIL' === $r['status'] ) );
		$fails ? \WP_CLI::error( "{$fails} critical check(s) failed." ) : \WP_CLI::success( 'Audit passed.' );
	}

	/**
	 * Purge Cloudflare (all, or given URLs).
	 *
	 * [<url>...]
	 * : URLs.
	 */
	public function purge( array $args ): void {
		CloudflarePurge::configured() ? CloudflarePurge::purge( $args ?: null ) : \WP_CLI::error( 'Cloudflare not configured.' );
		\WP_CLI::success( 'Purged.' );
	}
}
