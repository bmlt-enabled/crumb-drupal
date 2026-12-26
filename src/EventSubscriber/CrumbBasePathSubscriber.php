<?php

declare(strict_types=1);

namespace Drupal\crumb\EventSubscriber;

use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\ConfigCrudEvent;
use Drupal\Core\Config\ConfigEvents;
use Drupal\Core\Config\ConfigFactoryInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Keeps pretty meeting URLs working alongside caching and redirects.
 */
class CrumbBasePathSubscriber implements EventSubscriberInterface {

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected CacheTagsInvalidatorInterface $cacheTagsInvalidator,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      // Before the Redirect module's route normalizer, which runs at 30.
      KernelEvents::REQUEST => ['onRequest', 31],
      ConfigEvents::SAVE => ['onConfigSave'],
    ];
  }

  /**
   * Stops the Redirect module from stripping the meeting slug off the URL.
   */
  public function onRequest(RequestEvent $event): void {
    $base_path = trim((string) ($this->configFactory->get('crumb.settings')->get('base_path') ?? ''), '/');
    if ($base_path === '') {
      return;
    }
    // Allow for a language prefix in front of the base path.
    $pattern = '#^(/[^/]+)?/' . preg_quote($base_path, '#') . '/.#';
    $request = $event->getRequest();
    if (preg_match($pattern, rawurldecode($request->getPathInfo()))) {
      $request->attributes->set('_disable_route_normalizer', TRUE);
    }
  }

  /**
   * Drops cached route matches and 404 pages when the base path changes.
   */
  public function onConfigSave(ConfigCrudEvent $event): void {
    if ($event->getConfig()->getName() === 'crumb.settings' && $event->isChanged('base_path')) {
      $this->cacheTagsInvalidator->invalidateTags(['route_match', '4xx-response']);
    }
  }

}
