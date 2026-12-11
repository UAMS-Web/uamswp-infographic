# Build status

The running record the spec's handoff brief asks for: the phase, what passed, what is next and what is blocked. Newest phase last.

## Where things stand

- **Issue:** #2, on the branch `2-infographic-block`.
- **Phase:** 3, integration, passed. Phase 4, documentation and release preparation, is next.

## Claim register checks

The spec's Assumed and Inferred claims, checked before the code that depends on them.

| Claim | Result | How it was checked |
| --- | --- | --- |
| AP abbreviates Jan., Feb., Aug., Sept., Oct., Nov. and Dec. with a specific date, spells out March through July, and spells out every month alone or with a year only | Confirmed from secondary sources | Several university style guides that reproduce the AP months entry agree; the AP Stylebook itself is behind a paywall and was not read. The `ApDate` tests encode this rule. |
| AP uses a comma in numbers of 1,000 and up, except years, street addresses and room numbers | Confirmed from secondary sources | The same guides. Tiles keep values as typed, so the exceptions never pass through `NumberFormat`. |
| WCAG 2.1 SC 1.4.5 fails text presented as an image when the same visual presentation is possible in text | Confirmed | W3C, Understanding SC 1.4.5: "If the technologies being used can achieve the visual presentation, text is used to convey information rather than images of text." |
| The block editor can lock saving with `lockPostSaving` from the `core/editor` store | Confirmed in documentation | The block editor handbook lists `lockPostSaving` and `unlockPostSaving` as `core/editor` actions. Phase 2 confirms it at runtime. |

## Tooling in this environment

- PHP 8.3.6. The Pest and Pint versions installed here are older than `composer.lock` (Pest 4.7.8, Pint 1.32.3), because the lock's dist downloads are refused in this environment; `vendor/` was copied from Filtered List's tree.
- PHPStan and Rector are not installed here for the same reason. They run in CI.

## Phase 0: scaffold

Passed. The template's names are renamed, the example `Settings` screen is gone, `uamswp/infographic` registers from `blocks/infographic/block.json` with every v1 attribute, and `/blocks` and `/templates` are on the download keep-list. The download check lists 13 files and none from `docs/`, `tests/` or the synced folders.

## Phase 1: the render core (hard gate)

Passed. Every **[gate]** case in the spec's section 7:

| Case | Result | Where |
| --- | --- | --- |
| 1 to 3: `BarScale` | Pass | `tests/Unit/BarScaleTest.php` |
| 4: `NumberFormat` | Pass | `tests/Unit/NumberFormatTest.php` |
| 5: `ApDate` | Pass, every month with a day and four alone | `tests/Unit/ApDateTest.php` |
| 6: `Sanitizer` on `limits.json` and `invalid.json` | Pass: 8 tiles, 3 charts, 12 rows and 5 warnings; 7 warnings and no planted value in the model | `tests/Unit/SanitizerTest.php` |
| 7: `hostile.json` | Pass: no `script`, `img` or event attribute after parsing; the attribute-breaking `">` survives as text in all 9 plain-text fields | `tests/Unit/RendererTest.php` |
| 8: `basic.json` structure | Pass | `tests/Unit/RendererTest.php` |
| 9: axe-core | Pass: no violation on 27 pages (9 fixtures by 3 backgrounds) at 1280 and 320 px; the planted label reported on all 6 of its checks | `tests/a11y/` |
| 10: reflow at 320 px | Pass: no page scrolls sideways. Control: a 600 px element added to a page scrolls it by 312 px, and the check reads that as a failure | `tests/a11y/check.mjs` |

Cases 11 (descending order) and 12 (empty block) pass in `tests/Unit/RendererTest.php`; the editor half of case 12 belongs to Phase 2.

The axe-core run used axe-core 4.14.1 and playwright-core 1.66.0, installed with `npm install --no-save` outside the repository, driving Google Chrome for Testing 158 on Linux. It ran twice: under the UAMS 2020 theme's `assets/css/app.css` (theme 1.10.3, commit `58c6291`), with the block after a white theme module so Auto came out gray (`rgb(250, 248, 249)`, read from the page); and under the block's own stylesheet alone. Both: 60 checks, 0 failures, 6 of 6 planted reports. macOS and Windows are not yet measured.

**Decisions taken while building, within the spec:**

- A tile with no value is dropped with a warning, like a tile with no label. The spec names only the label; a tile showing a label and no number reads as broken.
- A block with no heading renders no heading element and leaves its `section` unlabeled, and the preview asks for a heading. Pointing `aria-labelledby` at nothing would be worse.
- On the front end, a block missing its source or date prints whichever part it has ("Source: X." or "As of Dec. 11, 2026."), and nothing when it has neither. Saving is to be locked in the editor (open question 2's default), so this only shows for content saved some other way.
- The intro and tile details are cleaned by `InlineHtml` (strong, em and http, https, mailto, root-relative or fragment links) before the template's `wp_kses()`, so the Unit suite can check them without WordPress.
- Values format with at most two decimal places. A percent over 100 draws a full-width bar.
- The block's wrapper also carries the theme's `uams-module alignfull` classes, as Filtered List's does, and its heading the theme's `module-title` class, so it takes the theme's module spacing and title style.

## Phase 2: the editor

Passed. `tests/a11y/editor.mjs` drives the block editor with the keyboard alone (page.keyboard only, no mouse event) on a disposable WordPress 7.0.8 site with the Twenty Twenty-Five theme, PHP 8.3.6 and MariaDB 10.11, in Google Chrome for Testing 158 on Linux: 26 steps, 0 failures, 71 Tab presses.

- **Case 14, keyboard pass:** the slash command inserts the block; two tiles are added, the second moved up and the first removed; a chart is added with three rows, a fourth row added and removed, and a row moved up three times and removed. After each move, focus stays on the moved item's button; after each remove, focus goes to the previous item's first field, or to the add button when the first item was removed. Each move and remove button's name includes the item: "Move up: students enrolled", "Remove: To be removed (Programs by college)".
- **Case 12, editor half:** an empty block shows "Add a tile or a chart."
- **Case 13, save lock:** saving is locked while the source or the date is missing or not a real date, and a notice names the block by its heading ("An Infographic block with no heading" before one is set) and what it needs. Setting both unlocks saving and removes the notice. `lockPostSaving` and `unlockPostSaving` on the `core/editor` store behave as documented. The post then saves with Ctrl+S, and the server preview shows "Source: UAMS Office of the Registrar, as of Dec. 11, 2026."
- **axe-core on the editor:** no violations in the block's editing form or in its sidebar panels, with the WCAG 2.0, 2.1 and 2.2 A and AA rules.

The editor's choices (backgrounds, widths) and limits (8 tiles, 3 charts, 2 to 12 rows) come from PHP through `window.uamswpInfographic`, so they are defined once.

## Phase 3: integration

Passed.

- **WordPress test suite** (`tests/Integration/BlockTest.php`, PHPUnit 9.6.38, wp-phpunit 7.0.9, against WordPress 7.0.8 and MariaDB 10.11 on PHP 8.3.6, Linux): 9 tests, 51 assertions. They cover registration from `block.json` (defaults, supports, the editor script, the stylesheet versioned by file time), `do_blocks()` output for `basic.json`, the anchor and extra class on the wrapper, `hostile.json` through the real `esc_*` and `wp_kses()` functions, warnings hidden from visitors and shown to an editor through the block renderer REST endpoint, the editor data, the Marketing Landing Page allowlist and `uninstall.php`. Controls: printing the heading unescaped (with the Sanitizer's tag stripping also removed) fails the hostile test, and a preview check that always says no fails the editor-preview test; both restored green.
- **Case 15, Auto between theme Sections:** under the theme's `app.css`, an Auto block between two theme Section blocks (the markup of `blocks/section.php`) alternates with both neighbors after a White, a Gray and an Auto Section, at 1280 and 320 px. Control: the same page with the block set to White next to a White Section is reported as not alternating.
- The full axe-core run, now 33 pages and 66 checks under the theme stylesheet, still reports no violation and all 6 planted ones.

**Running the Integration suite here:** its Composer setup could not be installed the usual way (dist downloads are refused in this environment and full clones of every package filled the disk), so each locked package was fetched at its locked commit with a shallow fetch and installed from those copies. Installed versions match `tests/Integration/composer.lock` for all 30 packages. CI installs it normally.
