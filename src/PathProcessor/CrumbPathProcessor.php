<?php

declare(strict_types=1);

namespace Drupal\crumb\PathProcessor;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\PathProcessor\InboundPathProcessorInterface;
use Drupal\path_alias\AliasManagerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Serves the widget's page for pretty meeting URLs below the base path.
 *
 * The widget routes /meetings/some-meeting-42 in the browser, but a direct
 * visit or a refresh asks Drupal for that path. Resolve it to /meetings.
 */
class CrumbPathProcessor implements InboundPathProcessorInterface {

  /**
   * Constructs the path processor.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Drupal\path_alias\AliasManagerInterface $aliasManager
   *   The alias manager.
   * @param \Closure $routeProvider
   *   Returns the route provider. It depends on the path processors, so
   *   injecting it directly would be a circular reference.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected AliasManagerInterface $aliasManager,
    protected \Closure $routeProvider,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function processInbound($path, Request $request): string {
    $base_path = trim((string) ($this->configFactory->get('crumb.settings')->get('base_path') ?? ''), '/');
    if ($base_path === '' || !str_starts_with($path, '/' . $base_path . '/')) {
      return $path;
    }

    // Real content below the base path always wins.
    if ($this->aliasManager->getPathByAlias($path) !== $path) {
      return $path;
    }
    if (($this->routeProvider)()->getRoutesByPattern($path)->count() > 0) {
      return $path;
    }

    return '/' . $base_path;
  }

}
