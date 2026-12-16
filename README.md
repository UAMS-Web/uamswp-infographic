# UAMSWP Infographic

A WordPress block plugin for UAMS sites. The **Infographic** block (`uamswp/infographic`) shows a unit's key numbers as statistic tiles and horizontal bar charts, with a source line and the date the numbers were true. Every number is live text and every chart is a real table, so screen readers, zoom, translation tools and search engines read exactly what sighted visitors see. It replaces infographic images, which give a screen reader nothing to read.

Editors' guides, the block settings reference and the accessibility record are in the [wiki](https://github.com/UAMS-Web/uamswp-infographic/wiki), published from [`docs/wiki/`](docs/wiki/Home.md). The build spec is [`docs/SPEC.md`](docs/SPEC.md) and the build record is [`docs/STATUS.md`](docs/STATUS.md).

## Requirements

- WordPress 6.8 or newer (tested up to 7.0), single site or multisite.
- PHP 8.2 or newer. On older PHP the plugin shows an admin notice and does not load.
- The UAMS 2020 theme, for the White, Gray and Auto backgrounds and the theme's content widths.

## Installation

1. Deploy the plugin to `wp-content/plugins/uamswp-infographic/`. UAMS sites deploy a branch of this repository through WP Pusher; a site that installs by hand uploads `uamswp-infographic-<version>.zip` from the [latest release](https://github.com/UAMS-Web/uamswp-infographic/releases/latest) under **Plugins**, **Add New**, **Upload Plugin**.
2. Activate **UAMSWP Infographic**. On a multisite network, activate it on each site that needs the block, not across the network.
3. Add the **Infographic** block to a page. [Using the block](https://github.com/UAMS-Web/uamswp-infographic/wiki/Using-the-block) walks through the rest.

Nothing is built at deploy time, and the plugin needs no Composer install on the server. Uninstalling removes its one option; blocks already on pages stay in the post content.

## What is in it

| Path | Purpose |
| --- | --- |
| `uamswp-infographic.php` | The main file: plugin header, direct-access guard, PHP floor guard. |
| `includes/` | Namespaced code (`UAMSWeb\Infographic`) and a small autoloader, so a deployed branch needs no `vendor/`. `Sanitizer`, `NumberFormat`, `ApDate`, `BarScale` and `InlineHtml` are pure PHP with no WordPress calls; `Renderer` turns the checked model into the template's view. |
| `templates/infographic.php` | The block's markup. It escapes and prints, and computes nothing. |
| `blocks/infographic/` | `block.json`, the editor script (no build step), the front-end and editor stylesheets. |
| `uninstall.php` | Removes the version option. Block content stays in the posts. |
| `languages/` | The `.pot` file. |
| `tests/Unit/` | Pest and Brain Monkey: no WordPress, no database. |
| `tests/Integration/` | PHPUnit 9.6 on `wp-phpunit`, with its own `composer.json`. |
| `tests/Fixtures/` | Block attribute sets the suites and the accessibility check share. |
| `tests/a11y/` | The axe-core, reflow and Auto-background check on rendered fixtures, and the keyboard-only editor pass. |
| `docs/` | The spec, the build status, the decision log and the wiki pages. |

## Develop

```bash
composer install
composer setup:integration            # the integration suite's own Composer setup
composer test:unit                    # Pest
composer test:integration             # PHPUnit 9.6 against WordPress and a database
composer stan                         # PHPStan
composer test:pint                    # formatting (composer fix:pint to apply)
composer test:phpcs                   # WordPress security sniffs
composer test:refactor                # Rector, dry run
composer check:archive                # the download holds only what the plugin runs
npm ci && npm run spell               # cspell, with cspell.json and project-words.txt
```

### The accessibility check

playwright-core and axe-core are development dependencies, so `npm ci` installs them. playwright-core brings no browser: the checks use Chrome from `CHROME_PATH`, or `google-chrome` or `chromium` on the path.

```bash
npm ci
npm run test:a11y                                          # render the fixtures to build/a11y, then check them
npm run a11y:render -- ../uams-2020/assets/css/app.css     # or render with the theme stylesheet...
npm run a11y:check                                         # ...and check those pages
```

Each render removes the pages left in `build/a11y` by the one before. `a11y:check` exits `0` only when every page has no violation and no horizontal scroll at 1280 and 320 pixels, and the planted low-contrast fixture is reported on every background.

The keyboard-only editor pass needs a disposable WordPress site with the plugin active, and an account on it. `a11y:site` starts one in WordPress Playground and keeps it until Ctrl+C. Wait for its `Ready!` line, then run the pass in a second terminal:

```bash
npm run a11y:site
IG_URL=http://127.0.0.1:8793 IG_USER=admin IG_PASS=password npm run a11y:editor
```

Both checks run on every pull request.

### The integration suite

It boots WordPress through `wp-phpunit` and **drops and rebuilds every table in its test database**.

1. Create a database you can afford to lose: `mysql -u root -e 'CREATE DATABASE uamswp_infographic_tests'`.
2. Check the plugin out inside a WordPress install (`wp-content/plugins/<slug>`), or point `WP_TESTS_ABSPATH` at a core copy: `wp core download --path=/tmp/wordpress --version=7.0.8`.
3. Run `composer test:integration`. Set `WP_MULTISITE=1` to run it as a multisite. `WP_TESTS_DB_NAME`, `WP_TESTS_DB_USER`, `WP_TESTS_DB_PASSWORD` and `WP_TESTS_DB_HOST` override the defaults.

## Continuous integration

The repository is public and runs its checks in GitHub Actions (`.github/workflows/ci.yml`), which calls the shared chain in `UAMS-Web/uams-ci-workflows`. [Continuous integration](docs/wiki/Continuous-integration.md) lists the jobs.

## Cut a release

[Cutting a release](docs/wiki/Cutting-a-release.md) covers raising the version, publishing the release, and the upload ZIP that `release.yml` attaches to it. Sites deploy a branch through WP Pusher, so nothing is built at deploy time.

## The download keep-list

`.gitattributes` excludes everything from a branch download and names back only what the plugin runs, and `composer check:archive` and CI fail a change that ships anything else. [Adding a runtime folder](docs/wiki/Adding-a-runtime-folder.md) explains how to add a folder.

## Credits

Developed and maintained by UAMS Web Services.

Developers:

- Brent Passmore

## License

GPL-3.0-or-later. Copyright (C) 2026 University of Arkansas for Medical Sciences.
