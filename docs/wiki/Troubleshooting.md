One entry per symptom, as you meet it: the message or behavior, its cause, and the fix.

**For editors**

- [The block is not in the inserter](#the-block-is-not-in-the-inserter)
- [The page cannot be saved: the block needs a source or an "as of" date](#the-page-cannot-be-saved-the-block-needs-a-source-or-an-as-of-date)
- [Not a real date under As of](#not-a-real-date-under-as-of)
- [Check this block: messages in the editor](#check-this-block-messages-in-the-editor)
- [A chart value sits under its bar](#a-chart-value-sits-under-its-bar)
- [A tile number has no comma](#a-tile-number-has-no-comma)

**For developers**

- [Refusing to run: the Integration suite's own Composer setup is not installed](#refusing-to-run-the-integration-suites-own-composer-setup-is-not-installed)
- [Refusing to run: no WordPress at the path](#refusing-to-run-no-wordpress-at-the-path)
- [Refusing to run: WP_TESTS_DB_NAME is the database the install uses](#refusing-to-run-wp_tests_db_name-is-the-database-the-install-uses)
- [FAIL: files in the download are not what the plugin runs](#fail-files-in-the-download-are-not-what-the-plugin-runs)
- [A file the plugin needs is missing after a WP Pusher install](#a-file-the-plugin-needs-is-missing-after-a-wp-pusher-install)
- [The plugin requires PHP 8.2 or newer and has not loaded](#the-plugin-requires-php-82-or-newer-and-has-not-loaded)
- [No Version header in uamswp-infographic.php](#no-version-header-in-uamswp-infographicphp)
- [Fixed](#fixed)

## The block is not in the inserter

Searching the inserter for "Infographic" finds nothing, and typing `/infographic` offers no block.

**Cause:** the plugin is activated per site, and it is not active on this one. On a page template that allows only a fixed list of blocks, the block is offered only where the plugin adds it to that list: the UAMS 2020 theme's Marketing Landing Page template, and any template a developer adds through the `uamswp_infographic_allowed_templates` filter ([Block settings](Block-settings.md#for-developers-templates-that-restrict-blocks)).

**Fix:** ask Web Services to activate **UAMSWP Infographic** on the site. If it is active, check the page's template.

## The page cannot be saved: the block needs a source or an "as of" date

A notice at the top of the editor reads one of:

```text
The Infographic block "<heading>" needs a source and an "as of" date before this page can be saved.
The Infographic block "<heading>" needs a source before this page can be saved.
The Infographic block "<heading>" needs a valid "as of" date before this page can be saved.
The Infographic block "<heading>" needs a second tile before this page can be saved. Add one, or remove the only tile.
The Infographic block "<heading>" needs a valid "as of" date for "<tile or chart>" before this page can be saved. Set it under "Different source or date".
```

When more than one thing is missing, one notice names them together.

A block with no heading is named "An Infographic block with no heading" instead.

**Cause:** every number must have a source and a date it was true, and tiles are made to sit side by side, so the editor holds the save until the source and date are set and there is not just one tile.

**Fix:** select the block, and in the sidebar under **Source and date**, fill in **Source** and **As of**. When the notice names a tile or chart, open **Different source or date** in it and fill in **As of**, or clear its **Source** to use the block's. For the second tile, add one with a value and a label, or remove the only one. The notice clears as soon as nothing is missing.

## Not a real date under As of

The help text under **As of** reads `Not a real date. Use YYYY-MM-DD (2026-12-11), or YYYY-MM (2026-12) for a whole month.`

**Cause:** the date is in another form (`12/11/2026`, `Dec 11`), or is not a real date (`2026-02-30`).

**Fix:** type it as year, month and day with hyphens, or as year and month for a whole month.

## Check this block: messages in the editor

A **Check this block:** list appears in the editor's preview of the block. Each item names something the block left out of the page, or something it still needs. Visitors never see the list; they see only what the block could show.

| Message | Cause and fix |
| --- | --- |
| `Add the source of these numbers.` | **Source** is empty. Fill it in under **Source and date**. |
| `Add the date these numbers were true.` | **As of** is empty. Fill it in under **Source and date**. |
| `The "as of" date is not shown: use a real date or month.` | **As of** is not a real date. See [Not a real date under As of](#not-a-real-date-under-as-of). |
| `The source link is not shown: it must start with http:// or https://.` | **Source link** is not a web address. Type the full address, or leave it empty. |
| `"<name>" has its own source, so add the date its numbers were true.` | That tile or chart has a **Source** under **Different source or date** and no **As of**. Fill it in, or clear its **Source**. |
| `The "as of" date for "<name>" is not shown: use a real date or month.` | That tile's or chart's own **As of** is not a real date. See [Not a real date under As of](#not-a-real-date-under-as-of). |
| `The source link for "<name>" is not shown: it needs the name of its source.` | That tile or chart has a **Source link** and no **Source**. Fill in **Source**, or clear the link. |
| `The source link for "<name>" is not shown: it must start with http:// or https://.` | That tile's or chart's own **Source link** is not a web address. Type the full address, or leave it empty. |
| `Add a heading. Screen reader users find the block by it.` | **Heading** is empty. Type one; to keep it off the screen, turn on **Hide the heading visually**. |
| `Add a tile or a chart.` | The block has nothing to show. Choose **Add a tile** or **Add a chart**. |
| `Tile <n> is not shown because it has no label.` | Fill in the tile's **Label**, or remove the tile. |
| `Tile <n> is not shown because it has no value.` | Fill in the tile's **Value**, or remove the tile. |
| `The tile "<label>" is not shown: a block shows at most 8 tiles.` | Remove tiles until there are 8, or move some into another block. |
| `Add another tile: a block needs at least 2 tiles, or none.` | Only one tile has both a value and a label. Add or finish a second, or remove it and use a chart. |
| `The link under the numbers is not shown: it needs both button text and a link.` | Fill in **Button text** and **Button link**, or clear every field in that group. |
| `The link under the numbers is not shown: it must start with http:// or https://.` | Type the full address in **Button link**. |
| `Chart <n> is not shown because it has no title.` | Fill in the chart's **Title**. |
| `The chart "<title>" is not shown: a block shows at most 3 charts.` | Remove a chart, or move it into another block. |
| `In "<title>", row <n> is not shown because it has no label.` | Fill in the row's **Label**, or remove the row. |
| `In "<title>", the row "<label>" is not shown: its value must be a number of 0 or more.` | **Value** is empty, negative or not a number. Type the number alone; put any wording in **Show instead**. |
| `In "<title>", the row "<label>" is not shown: a chart shows at most 12 rows.` | Remove rows, or split the chart in two. |
| `The chart "<title>" is not shown: a chart needs at least 2 rows with a label and a value.` | Fix the rows reported above it, or add a row. |

[Block settings](Block-settings.md) lists every limit and what each field accepts.

## A chart value sits under its bar

On the page, one row's value appears below its bar instead of beside it, usually the longest bar in a chart at **Content** width.

**Cause:** this is by design. When the bar leaves no room for its value on the same line, the value moves below the bar so nothing is cut off. It happens most with a long **Show instead** text, such as "$142.5 million", on the largest row.

**Fix:** none is needed. To keep values beside their bars, use **Wide** width, or a shorter **Show instead** text.

## A tile number has no comma

A tile shows `1000` where `1,000` was meant.

**Cause:** tile values are shown exactly as typed. Only chart values are formatted by the block.

**Fix:** type the value as it should read, following [Writing numbers in AP style](Writing-numbers-in-AP-style.md).

## Refusing to run: the Integration suite's own Composer setup is not installed

`composer test:integration` stops with:

```text
Refusing to run: the Integration suite's own Composer setup is not installed.
Run `composer setup:integration` (or `composer install` in tests/Integration) first.
```

**Cause:** the integration suite has its own `composer.json` in `tests/Integration/` (PHPUnit 9.6, `wp-phpunit`, the polyfills), separate from the root's Pest setup, and its `vendor/` is missing.

**Fix:** run `composer setup:integration`.

## Refusing to run: no WordPress at the path

`composer test:integration` stops with `Refusing to run: no WordPress at <path>.`

**Cause:** the suite boots a real WordPress. Unset, `WP_TESTS_ABSPATH` points at the install this checkout sits in, five levels up from `tests/Integration/`, and there is none there.

**Fix:** check the plugin out inside a WordPress install (`wp-content/plugins/<slug>`), or point `WP_TESTS_ABSPATH` at a core copy, for example one fetched with `wp core download --path=<dir>`.

## Refusing to run: WP_TESTS_DB_NAME is the database the install uses

`composer test:integration` stops with:

```text
Refusing to run: WP_TESTS_DB_NAME is '<name>', the database the
WordPress install at <path> uses. The test installer drops every table it
finds. Point WP_TESTS_DB_NAME at a database you can afford to lose.
```

**Cause:** the test installer drops every table it finds and rebuilds the schema. The bootstrap reads `DB_NAME` from the surrounding install's `wp-config.php` and refuses when the test database is the same one.

**Fix:** set `WP_TESTS_DB_NAME` to a database nothing else uses, and create it first (the default is `uamswp_infographic_tests`).

## FAIL: files in the download are not what the plugin runs

`composer check:archive`, or the download-archive check in CI, ends with:

```text
FAIL: <n> of <m> file(s) in the download are not what the plugin runs; add a keep-list to .gitattributes (see the keep-the-download-to-what-runs rule)
```

Each offending path is listed above it as `not for the download: <path>`.

**Cause:** a keep-list line puts back a path that is configuration, documentation, tests or build tooling, or the first two deny lines of `.gitattributes` were removed.

**Fix:** remove the offending `-export-ignore` line, or restore `/* export-ignore` and `/.* export-ignore` at the top of the keep-list. [Adding a runtime folder](Adding-a-runtime-folder.md) shows the shape.

## A file the plugin needs is missing after a WP Pusher install

The plugin works in development and fails on a site, and the site's copy of the plugin has no folder the code loads from.

**Cause:** the folder is not in the keep-list, so `git archive` leaves it out of the branch download and the release ZIP. The download-archive check reports files that should not ship; it does not report a runtime file that is missing.

**Fix:** add the folder's two `-export-ignore` lines, as [Adding a runtime folder](Adding-a-runtime-folder.md) describes.

## The plugin requires PHP 8.2 or newer and has not loaded

An administrator sees the notice `UAMSWP Infographic requires PHP 8.2 or newer and has not loaded.`, and none of the plugin's screens appear.

**Cause:** the site runs a PHP older than the floor. `Requires PHP` in the header stops an install on an older PHP, but not a site that is downgraded underneath an active plugin; the floor guard in the main file shows this notice instead of a fatal error.

**Fix:** move the site to PHP 8.2 or newer.

## No Version header in uamswp-infographic.php

`composer build` stops with `Error: No Version header in uamswp-infographic.php`.

**Cause:** `scripts/build-zip.mjs` names the ZIP from the main file's `Version` header when no `--version` is passed, and the header has no `Version:` line.

**Fix:** restore the `Version:` line in the plugin header. [Cutting a release](Cutting-a-release.md) covers where the number is written.

## Fixed

Problems fixed in a release stay here, with the release that fixed them, instead of being deleted.
