<?php

declare(strict_types=1);

namespace Drupal\crumb;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Fetches meeting and group counts from the configured BMLT server.
 */
class CrumbCounter {

  /**
   * Seconds to keep successful counts. */
  public const CACHE_TTL = 3600;

  /**
   * Seconds to wait before retrying after a failed request. */
  public const CACHE_TTL_FAILURE = 60;

  protected const TIMEOUT = 3;

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected ClientInterface $httpClient,
    protected CacheBackendInterface $cache,
    protected TimeInterface $time,
  ) {}

  /**
   * Get the counts for a set of filters.
   *
   * The server always comes from the saved settings: letting text authors pick
   * it would let them make this site send requests to arbitrary URLs.
   *
   * @param array $overrides
   *   Optional keys: service_body, format_ids. An empty string removes the
   *   saved filter.
   *
   * @return array{meetings: int, groups: int}|null
   *   The counts, or NULL when they are unavailable.
   */
  public function getCounts(array $overrides = []): ?array {
    $config = $this->configFactory->get('crumb.settings');
    $server = trim((string) ($config->get('server') ?? ''));
    if ($server === '') {
      return NULL;
    }

    $url = $this->buildUrl(
      $server,
      (string) ($overrides['service_body'] ?? $config->get('service_body') ?? ''),
      (string) ($overrides['format_ids'] ?? $config->get('format_ids') ?? ''),
    );
    $cid = 'crumb:counts:' . hash('sha256', $url);
    if ($cached = $this->cache->get($cid)) {
      return $cached->data;
    }

    $counts = $this->fetch($url);
    $ttl = $counts === NULL ? self::CACHE_TTL_FAILURE : self::CACHE_TTL;
    $this->cache->set($cid, $counts, $this->time->getRequestTime() + $ttl);
    return $counts;
  }

  /**
   * Request the meetings and count them.
   */
  protected function fetch(string $url): ?array {
    try {
      $response = $this->httpClient->request('GET', $url, ['timeout' => self::TIMEOUT]);
    }
    catch (GuzzleException) {
      return NULL;
    }
    $meetings = json_decode((string) $response->getBody(), TRUE);
    if (!is_array($meetings) || !array_is_list($meetings)) {
      return NULL;
    }
    return [
      'meetings' => count($meetings),
      'groups' => $this->countGroups($meetings),
    ];
  }

  /**
   * Build the GetSearchResults URL.
   */
  protected function buildUrl(string $server, string $service_body, string $format_ids): string {
    $parts = [
      'switcher=GetSearchResults',
      'data_field_key=' . rawurlencode('service_body_bigint,meeting_name,venue_type,latitude,longitude,virtual_meeting_link,virtual_meeting_additional_info'),
    ];
    $service_ids = $this->parseIds($service_body);
    foreach ($service_ids as $id) {
      $parts[] = 'services%5B%5D=' . $id;
    }
    // Match the widget, which always includes child service bodies.
    if ($service_ids) {
      $parts[] = 'recursive=1';
    }
    foreach ($this->parseIds($format_ids) as $id) {
      $parts[] = 'formats%5B%5D=' . $id;
    }
    return rtrim($server, '/') . '/client_interface/json/?' . implode('&', $parts);
  }

  /**
   * Parse a comma-separated list of IDs, dropping anything non-numeric.
   */
  protected function parseIds(string $csv): array {
    return array_values(array_filter(array_map('intval', explode(',', $csv))));
  }

  /**
   * Count groups: distinct service body, meeting name and location.
   *
   * Virtual meetings are located by their link instead of coordinates.
   */
  protected function countGroups(array $meetings): int {
    $seen = [];
    foreach ($meetings as $meeting) {
      if (!is_array($meeting)) {
        continue;
      }
      if ((int) ($meeting['venue_type'] ?? 0) === 2) {
        $location = [
          $meeting['virtual_meeting_link'] ?? '',
          $meeting['virtual_meeting_additional_info'] ?? '',
        ];
      }
      else {
        $location = [
          number_format((float) ($meeting['latitude'] ?? 0), 6, '.', ''),
          number_format((float) ($meeting['longitude'] ?? 0), 6, '.', ''),
        ];
      }
      $seen[serialize([
        (string) ($meeting['service_body_bigint'] ?? ''),
        $meeting['meeting_name'] ?? '',
        $location,
      ])] = TRUE;
    }
    return count($seen);
  }

}
