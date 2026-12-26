<?php

declare(strict_types=1);

namespace Drupal\crumb\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\crumb\CrumbRenderer;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a "Crumb meeting finder" block.
 */
#[Block(
  id: 'crumb_widget',
  admin_label: new TranslatableMarkup('Crumb meeting finder'),
  category: new TranslatableMarkup('BMLT'),
)]
class CrumbBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected CrumbRenderer $renderer,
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
      $container->get('crumb.renderer')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'server' => '',
      'service_body' => NULL,
      'format_ids' => '',
      'view' => '',
      'language' => '',
      'geolocation' => '',
      'geolocation_on_load' => '',
      'geolocation_radius' => '',
      'update_url' => '',
      'columns' => '',
      'show_formats' => '',
      'inline_formats' => '',
      'query' => '',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $config = $this->getConfiguration();

    $form['server'] = [
      '#type' => 'url',
      '#title' => $this->t('BMLT Server URL'),
      '#description' => $this->t('Optional. Overrides the global setting for this block.'),
      '#default_value' => $config['server'] ?? '',
    ];
    $form['service_body'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Service Body IDs'),
      '#description' => $this->t('Optional. Single ID or comma-separated. Leave blank to inherit; enter a single space to explicitly omit and show all meetings.'),
      '#default_value' => $config['service_body'] ?? '',
    ];
    $form['format_ids'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Format IDs'),
      '#description' => $this->t('Optional. Single ID or comma-separated. Leave blank to inherit from global settings.'),
      '#default_value' => $config['format_ids'] ?? '',
      '#placeholder' => '17 or 17,54,78',
    ];
    $form['view'] = [
      '#type' => 'select',
      '#title' => $this->t('Default view'),
      '#options' => [
        '' => $this->t('— Inherit —'),
        'list' => $this->t('List'),
        'map' => $this->t('Map'),
        'both' => $this->t('Both (map above list)'),
      ],
      '#default_value' => $config['view'] ?? '',
    ];
    $form['language'] = [
      '#type' => 'select',
      '#title' => $this->t('Language'),
      '#options' => [
        '' => $this->t('— Inherit —'),
        'en' => 'English (en)',
        'es' => 'Español (es)',
        'fr' => 'Français (fr)',
        'de' => 'Deutsch (de)',
        'pt' => 'Português (pt)',
        'it' => 'Italiano (it)',
        'sv' => 'Svenska (sv)',
        'da' => 'Dansk (da)',
        'el' => 'Ελληνικά (el)',
        'fa' => 'فارسی (fa)',
        'pl' => 'Polski (pl)',
        'ru' => 'Русский (ru)',
        'ja' => '日本語 (ja)',
        'fi' => 'Suomi (fi)',
      ],
      '#default_value' => $config['language'] ?? '',
      '#description' => $this->t('Optional. Overrides the global Language setting for this block.'),
    ];
    $form['geolocation'] = [
      '#type' => 'select',
      '#title' => $this->t('Geolocation'),
      '#options' => [
        '' => $this->t('— Inherit —'),
        'true' => $this->t('Enabled'),
        'false' => $this->t('Disabled'),
      ],
      '#default_value' => $config['geolocation'] ?? '',
    ];
    $form['geolocation_on_load'] = [
      '#type' => 'select',
      '#title' => $this->t('Ask for Location on Page Load'),
      '#options' => [
        '' => $this->t('— Inherit —'),
        'true' => $this->t('Yes'),
        'false' => $this->t('No'),
      ],
      '#default_value' => $config['geolocation_on_load'] ?? '',
      '#description' => $this->t('Optional. Only applies when geolocation is on. Choose No to show the full meeting list first and ask only when the visitor uses Near Me. Ignored on the aggregator with no service body.'),
    ];
    $form['geolocation_radius'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Geolocation Radius'),
      '#description' => $this->t('Optional. Non-zero integer. Positive = fixed radius in miles; negative integer = BMLT auto-radius (e.g. <code>-50</code> finds ~50 nearby meetings). Leave blank to inherit.'),
      '#default_value' => $config['geolocation_radius'] ?? '',
      '#size' => 10,
    ];
    $form['update_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Update Meeting URL'),
      '#description' => $this->t('Optional. Overrides the global Update Meeting URL template for this block. Leave empty to inherit.'),
      '#default_value' => $config['update_url'] ?? '',
      '#placeholder' => 'https://example.org/meeting-update-form/?meeting_id={meeting_id}',
      '#maxlength' => 1024,
    ];
    $form['columns'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Columns'),
      '#description' => $this->t('Optional. Comma-separated list of columns to show in list view. Available: <code>time</code>, <code>distance</code> (only with geolocation), <code>name</code>, <code>location</code>, <code>address</code>, <code>service_body</code>, <code>formats</code>. They render in the order listed. Leave empty to inherit.'),
      '#default_value' => $config['columns'] ?? '',
      '#placeholder' => 'time,name,location,address,service_body',
    ];
    $form['show_formats'] = [
      '#type' => 'select',
      '#title' => $this->t('Show Formats'),
      '#options' => [
        '' => $this->t('— Inherit —'),
        '1' => $this->t('Shown'),
        '0' => $this->t('Hidden'),
      ],
      '#default_value' => $config['show_formats'] ?? '',
      '#description' => $this->t('Optional. Shows a comma-separated list of format codes (e.g. <code>C, O, BT</code>) beneath each meeting name.'),
    ];
    $form['inline_formats'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Inline Formats'),
      '#description' => $this->t('Optional. Comma-separated BMLT format keys (e.g. <code>M,W</code>) to highlight next to each meeting name, shown as their localized names. Keys vary by server. Leave empty to inherit.'),
      '#default_value' => $config['inline_formats'] ?? '',
      '#placeholder' => 'M,W',
    ];
    $form['query'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Raw BMLT query'),
      '#description' => $this->t('Optional. Raw BMLT query string passed through to <code>rawQuery()</code> for filters the structured options can\'t express (e.g. multi-value <code>meeting_key_value[]</code>). When set, this <strong>replaces</strong> the default load entirely — Service Body and Format IDs are ignored — and forces geolocation off. Per-block only; no global setting. Example: <code>meeting_key=location_nation&amp;meeting_key_value[]=USA</code>'),
      '#default_value' => $config['query'] ?? '',
      '#placeholder' => 'meeting_key=location_nation&meeting_key_value[]=USA',
      '#maxlength' => 2048,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $keys = [
      'server',
      'service_body',
      'format_ids',
      'view',
      'language',
      'geolocation',
      'geolocation_on_load',
      'geolocation_radius',
      'update_url',
      'columns',
      'show_formats',
      'inline_formats',
      'query',
    ];
    foreach ($keys as $key) {
      $this->configuration[$key] = $form_state->getValue($key);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $config = $this->getConfiguration();
    $overrides = [];

    if (!empty($config['server'])) {
      $overrides['server'] = $config['server'];
    }
    // Treat a single space as the explicit "show all meetings" sentinel.
    if (isset($config['service_body']) && $config['service_body'] !== '') {
      $overrides['service_body'] = trim($config['service_body']);
    }
    if (isset($config['format_ids']) && $config['format_ids'] !== '') {
      $overrides['format_ids'] = trim($config['format_ids']);
    }
    if (!empty($config['view'])) {
      $overrides['view'] = $config['view'];
    }
    if (!empty($config['language'])) {
      $overrides['language'] = $config['language'];
    }
    if (isset($config['geolocation']) && $config['geolocation'] !== '') {
      $overrides['geolocation'] = $config['geolocation'];
    }
    if (isset($config['geolocation_radius']) && $config['geolocation_radius'] !== '') {
      $overrides['geolocation_radius'] = $config['geolocation_radius'];
    }
    if (!empty($config['update_url'])) {
      $overrides['update_url'] = $config['update_url'];
    }
    if (isset($config['columns']) && $config['columns'] !== '') {
      $overrides['columns'] = trim($config['columns']);
    }
    foreach (['geolocation_on_load', 'show_formats', 'inline_formats'] as $key) {
      if (isset($config[$key]) && $config[$key] !== '') {
        $overrides[$key] = $config[$key];
      }
    }
    if (isset($config['query']) && $config['query'] !== '') {
      $overrides['query'] = trim($config['query']);
    }

    return $this->renderer->build($overrides);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheMaxAge() {
    return 0;
  }

}
