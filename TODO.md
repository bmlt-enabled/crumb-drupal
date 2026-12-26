# To do

Known follow-up work. None of it is urgent.

## Move the code in `crumb.module` into a class

**When:** before Drupal 13.

Drupal 11.5 deprecated code in `.module` files, and Drupal 13 removes support for it. Until then it only triggers a deprecation notice, which shows up in the Kernel tests on Drupal 12. See the [change record](https://www.drupal.org/node/3619765).

- Move `crumb_help()` to a class in `src/Hook/`, using the `#[Hook('help')]` attribute.
- Delete `crumb_theme()`. It returns an empty array, so nothing depends on it.
- Delete `crumb.module` once it is empty.
- Check which Drupal 11 release first supports the `#[Hook]` attribute, and raise `core_version_requirement` in `crumb.info.yml` if needed. It currently allows any 11.x.

## Bring Drush back to the dev container

**When:** Drush supports Drupal 12.

As of December 2026, no Drush release installs on Drupal 12: Drush 13 excludes it, and Drush 15 depends on `chi-teck/drupal-code-generator`, which needs an older Symfony. The dev container uses `docker/install.php` and Drupal's own `dr` command instead.

To check whether this has changed, run this in a Drupal 12 project:

```bash
composer require drush/drush --dry-run
```

Once it resolves:

- Install Drush in the `Dockerfile` and add back the `make drush` target.
- Update the commands in `README.md` and `CONTRIBUTING.md`.
- Keep `docker/install.php` unless Drush can also install the site. Drush 15 no longer has `site:install`.
