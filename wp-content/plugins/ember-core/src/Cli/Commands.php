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
			$rows[] = array( 'coffee' => $coffee, 'bags' => $r['bags'], 'green_g' => $r['green_g'], 'batches' => $r['batches'], 'grind' => wp_json_encode( $r['grinds'] ) );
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

