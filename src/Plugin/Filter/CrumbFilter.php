<?php

declare(strict_types=1);

namespace Drupal\crumb\Plugin\Filter;

use Drupal\Component\Utility\Html;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;
use Drupal\crumb\CrumbCounter;
use Drupal\crumb\CrumbRenderer;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Replaces [crumb …] and count tokens in text.
 */
#[Filter(
  id: 'crumb',
  title: new TranslatableMarkup('Crumb meeting finder shortcode'),
  type: FilterInterface::TYPE_TRANSFORM_IRREVERSIBLE,
  description: new TranslatableMarkup('Replaces [crumb] / [crumb attr="value"] with the meeting finder widget, and [meeting_count] / [group_count] with totals.'),
)]
class CrumbFilter extends FilterBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected CrumbRenderer $renderer,
    protected CrumbCounter $counter,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('crumb.renderer'),
      $container->get('crumb.counter'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function process($text, $langcode): FilterProcessResult {
    $result = new FilterProcessResult($text);

    if (!preg_match('/\[(crumb|meeting_count|group_count)\b/i', $text)) {
      return $result;
    }

    $pattern = '/\[crumb(\s+[^\]]*)?\]/i';
    $text = preg_replace_callback($pattern, function (array $match) use ($result): string {
      $overrides = $this->parseAttributes($match[1] ?? '');
      $build = $this->renderer->build($overrides);
      $renderer = \Drupal::service('renderer');
      $html = (string) $renderer->renderInIsolation($build);
      $bubbleable = BubbleableMetadata::createFromRenderArray($build);
      $result->addAttachments($build['#attached'] ?? []);
      $result->addCacheableDependency($bubbleable);
      return $html;
    }, $text);

    $pattern = '/\[(meeting|group)_count(\s+[^\]]*)?\]/i';
    $text = preg_replace_callback($pattern, function (array $match) use ($result): string {
      $type = strtolower($match[1]);
      $counts = $this->counter->getCounts($this->parseAttributes($match[2] ?? ''));
      $result->addCacheTags(['config:crumb.settings']);
      $result->mergeCacheMaxAge($counts === NULL ? CrumbCounter::CACHE_TTL_FAILURE : CrumbCounter::CACHE_TTL);
      // Show nothing rather than a wrong zero when the server is unreachable.
      return $counts === NULL ? '' : '<span class="crumb-' . $type . '-count">' . $counts[$type . 's'] . '</span>';
    }, $text);

    $result->setProcessedText($text);
    return $result;
  }

  /**
   * {@inheritdoc}
   */
  public function tips($long = FALSE) {
    if ($long) {
      return $this->t('Use <code>[crumb]</code> to embed the Crumb meeting finder. Optional attributes: <code>server</code>, <code>service_body</code>, <code>format_ids</code>, <code>view</code> (<code>list</code>, <code>map</code> or <code>both</code>), <code>language</code>, <code>geolocation</code>, <code>geolocation_on_load</code>, <code>geolocation_radius</code>, <code>update_url</code>, <code>columns</code>, <code>show_formats</code>, <code>inline_formats</code>, <code>query</code> (raw BMLT query — replaces the default load, disables geolocation; encode brackets as <code>%5B</code> / <code>%5D</code> because the shortcode parser stops at a literal <code>]</code>). Example: <code>[crumb server="https://your-server/main_server" service_body="42" format_ids="17,54" view="map" language="es" geolocation="true" geolocation_radius="-50" update_url="https://example.org/meeting-update-form/?meeting_id={meeting_id}" columns="time,name,location,address,service_body"]</code>. Use <code>[meeting_count]</code> and <code>[group_count]</code> to print totals; both accept <code>service_body</code> and <code>format_ids</code>.');
    }
    return $this->t('Use [crumb] to embed the meeting finder.');
  }

  /**
   * Parse `key="value" key=value` attribute strings into an array.
   *
   * Values are decoded because editors store `&` as `&amp;`; the renderer
   * escapes them again on output.
   */
  protected function parseAttributes(string $attrs): array {
    $out = [];
    if (trim($attrs) === '') {
      return $out;
    }
    preg_match_all('/(\w+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|(\S+))/', $attrs, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
    foreach ($matches as $m) {
      $key = strtolower($m[1]);
      $out[$key] = Html::decodeEntities($m[2] ?? $m[3] ?? $m[4] ?? '');
    }
    return $out;
  }

}
