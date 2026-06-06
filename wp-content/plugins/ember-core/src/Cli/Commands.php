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

