<p align="center">
  <img src="crumb-logo.svg" alt="Crumb Widget logo" width="128" height="128">
</p>

# Crumb for Drupal

Drupal module that embeds the [Crumb Widget](https://github.com/bmlt-enabled/crumb-widget) meeting finder via a block, a `[crumb]` shortcode in filtered text, or programmatically via a render service.

## Requirements

- Drupal 11 or 12
- PHP 8.3+ (Drupal 12 itself needs PHP 8.5)

## Installation

1. Place this directory at `web/modules/custom/crumb` (or install via Composer once published).
2. Enable the module via **Extend** (or `drush en crumb`).
3. Visit **Configuration → Web services → Crumb** and enter your BMLT Server URL.

## Usage

### Block

Place the **Crumb meeting finder** block (category: BMLT) in any region. Per-block settings allow overriding the server, service body, formats, view, columns, language, geolocation, and more.

### Shortcode in body fields

Add the **Crumb meeting finder shortcode** filter to a text format, then use:

```
[crumb]
[crumb server="https://your-server/main_server" service_body="42" view="map" geolocation="true"]
[crumb update_url="https://example.org/meeting-update-form/?meeting_id={meeting_id}"]
[crumb columns="time,name,location,address,service_body"]
[crumb language="es"]
[crumb view="both" show_formats="true" inline_formats="M,W"]
[crumb geolocation="true" geolocation_on_load="false"]
[crumb service_body=""]
```

An empty `service_body` or `format_ids` removes the saved filter for that page.

### Meeting and group counts

The same filter prints totals from your BMLT server:

```
[meeting_count] meetings in [group_count] groups
[meeting_count service_body="42" format_ids="17"]
```

Counts use the saved server, service bodies, and formats, and are cached for one hour. Nothing is printed if the server can't be reached. Drupal's Internal Page Cache doesn't expire pages by age, so anonymous visitors may see an older count until that page's cache is cleared.

### Programmatic

```php
$build = \Drupal::service('crumb.renderer')->build([
  'server'       => 'https://your-server/main_server',
  'service_body' => '42',
  'view'         => 'map',
]);
```

### Altering widget config

Implement `hook_crumb_config_alter()` in any custom module:

```php
function MYMODULE_crumb_config_alter(array &$config): void {
  $config['language']          = 'es';
  $config['geolocation']       = TRUE;
  $config['geolocationRadius'] = 20;
  $config['height']            = 800;
}
```

## Settings

| Setting              | Description                                            |
|----------------------|--------------------------------------------------------|
| Server URL           | Required. Full URL to your BMLT Server.                |
| Service Body IDs     | Optional. Single ID or comma-separated.                |
| Default View         | Optional. `list`, `map`, or `both` (map above list).  |
| Language             | Optional. Forces the UI language (`en`, `es`, `fr`, `de`, `pt`, `it`, `sv`, `da`, `el`, `fa`, `pl`, `ru`, `ja`, `fi`). Empty = auto-detect from browser. |
| CSS Template         | Optional. Full Width or Full Width (Force Viewport).   |
| Base Path            | Optional. Path of the page holding the widget, e.g. `meetings`. Meeting URLs below it, like `/meetings/monday-night-42`, load that page. Existing content below the path still takes priority. |
| Header               | Optional. Show or hide the widget's header bar.        |
| Geolocation          | Optional. Turn location-based search on or off.        |
| Ask for Location on Page Load | Optional. Choose No to ask only when the visitor uses Near Me. |
| Geolocation Radius   | Optional. Positive = fixed radius, negative = find about that many meetings. |
| Update Meeting URL   | Optional. URL template for the "Update Meeting Info" link. Tokens: `{meeting_id}`, `{meeting_name}`, `{server_url}`, `{return_url}`. Works with bmlt-workflow, hosted forms, or `mailto:` URLs. |
| Columns              | Optional. Comma-separated list of columns to show in list view (e.g. `time,name,location,address,service_body`). Omit a name to hide that column. Also available: `distance`, `formats`. |
| Show Formats         | Optional. Show format codes beneath each meeting name. |
| Inline Formats       | Optional. Format keys (e.g. `M,W`) to highlight next to each meeting name. |
| Widget Configuration | Optional. JSON for `CrumbWidgetConfig`, including options with no field of their own such as `addressFormat`, `nowOffset`, and `inProgressOpen`. |

## Local development

```bash
make dev      # Bring up Drupal 12 + MariaDB on http://localhost:8080
make dr ARGS="cache:rebuild"
make shell
make nuke     # Wipe DB volume for a clean reinstall

DRUPAL_VERSION=11 make dev   # Use Drupal 11 instead (reinstalls the site)
```

The compose file mounts this repo at `/opt/drupal/web/modules/custom/crumb` and auto-installs Drupal on first boot. Default admin: `admin / admin`.

## Commands

```bash
make lint     # Run PHP_CodeSniffer (Drupal standards)
make fmt      # Auto-fix style with phpcbf
make test     # Run PHPUnit unit tests
make build    # Create a distributable zip
```

Full widget docs at **[crumb.bmlt.app](https://crumb.bmlt.app/)**.
