<?php
/**
 * Composition root.
 *
 * @package Ember\Core
 */

namespace Ember\Core;

use Ember\Core\Catalog\BrewCalculator;
use Ember\Core\Catalog\CoffeeAdmin;
use Ember\Core\Cli\Commands;
use Ember\Core\Delivery\LocalDeliveryMethod;
use Ember\Core\Delivery\SlotPicker;
use Ember\Core\Integrations\Analytics;
use Ember\Core\Integrations\CloudflarePurge;
use Ember\Core\Performance\Optimizer;
use Ember\Core\Roasting\RoastHooks;
use Ember\Core\Roasting\RoastPlanner;
use Ember\Core\Security\AuthLog;
use Ember\Core\Security\Hardening;
