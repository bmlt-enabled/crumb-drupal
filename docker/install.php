<?php

/**
 * @file
 * Dev container setup: installs Drupal on first boot, then enables Crumb.
 *
 * Uses core's installer directly: Drush does not support Drupal 12 yet, and
 * core's own `dr install` command only supports SQLite.
 */

declare(strict_types=1);

use Drupal\Core\Database\Database;
use Drupal\Core\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

$root = '/opt/drupal/web';
chdir($root);
$autoloader = require $root . '/autoload.php';

$settings_file = $root . '/sites/default/settings.php';
$driver = 'Drupal\\mysql\\Driver\\Database\\mysql';

if (!is_file($settings_file) || !str_contains(file_get_contents($settings_file), "\$databases['default']['default'] = ")) {
  echo "[crumb] Installing Drupal...\n";
  $connection = [
    'database' => getenv('DRUPAL_DB_NAME'),
    'username' => getenv('DRUPAL_DB_USER'),
    'password' => getenv('DRUPAL_DB_PASS'),
    'host' => getenv('DRUPAL_DB_HOST'),
    'port' => '3306',
    'prefix' => '',
  ];

  // The container was recreated, so the old site's settings are gone. Clear its
  // leftover tables, or the installer refuses to run.
  $pdo = new PDO(
    "mysql:host={$connection['host']};dbname={$connection['database']}",
    $connection['username'],
    $connection['password'],
  );
  $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
  foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
    $pdo->exec('DROP TABLE `' . $table . '`');
  }
  $pdo = NULL;

  copy($root . '/sites/default/default.settings.php', $settings_file);
  $password = getenv('DRUPAL_ADMIN_PASS');
  require_once $root . '/core/includes/install.core.inc';
  install_drupal($autoloader, [
    'interactive' => FALSE,
    'site_path' => 'sites/default',
    'parameters' => [
      'profile' => getenv('DRUPAL_PROFILE'),
      'langcode' => 'en',
    ],
    'forms' => [
      'install_settings_form' => [
        'driver' => $driver,
        $driver => $connection,
      ],
      'install_configure_form' => [
        'site_name' => getenv('DRUPAL_SITE_NAME'),
        'site_mail' => 'drupal@example.com',
        'account' => [
          'name' => getenv('DRUPAL_ADMIN_USER'),
          'mail' => 'admin@example.com',
          'pass' => ['pass1' => $password, 'pass2' => $password],
        ],
        'enable_update_status_module' => NULL,
        'enable_update_status_emails' => NULL,
      ],
    ],
  ]);
  // Leave the installer's environment before booting the finished site.
  Database::closeConnection();
  passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__), $status);
  exit($status);
}

$request = Request::create('http://localhost/');
$kernel = DrupalKernel::createFromRequest($request, $autoloader, 'prod');
$kernel->boot();
$kernel->preHandle($request);
if (!\Drupal::moduleHandler()->moduleExists('crumb')) {
  echo "[crumb] Enabling crumb module...\n";
  \Drupal::service('module_installer')->install(['crumb']);
}
drupal_flush_all_caches();
echo '[crumb] Running Drupal ' . \Drupal::VERSION . ".\n";
