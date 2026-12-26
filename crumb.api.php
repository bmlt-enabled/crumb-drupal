<?php

/**
 * @file
 * Hooks provided by the Crumb module.
 */

declare(strict_types=1);

/**
 * Alter the CrumbWidgetConfig array before it is emitted to the page.
 *
 * @param array $config
 *   The widget configuration array. See https://crumb.bmlt.app/ for available
 *   keys (language, geolocation, geolocationOnLoad, geolocationRadius,
 *   addressFormat, height, darkMode, nowOffset, inProgressOpen, hideHeader,
 *   columns, showFormats, inlineFormats, map, …).
 */
function hook_crumb_config_alter(array &$config): void {
  $config['language'] = 'es';
  $config['geolocation'] = TRUE;
  $config['geolocationRadius'] = 20;
}
