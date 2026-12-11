# Build status

The running record the spec's handoff brief asks for: the phase, what passed, what is next and what is blocked. Newest phase last.

## Where things stand

- **Issue:** #2, on the branch `2-infographic-block`.
- **Phase:** 4, documentation and release preparation, done. The pull request for #2 is next; tagging `v0.1.0` waits for Brent.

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
- PHPStan 2.3.7 (the locked version, from its own phar) and Rector 2.9.2 run here with `szepeviktor/phpstan-wordpress` and `rector/rector` fetched at their locked commits, outside `composer.json`. Rector ran without its parallel workers.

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

## Phase 4: documentation and release preparation

Done.

- **Wiki** (`docs/wiki/`): the template's pages are rewritten for this plugin, with three new pages for editors (Using the block, Writing numbers in AP style, Accessibility) and the per-page "Written against" lines replaced by one in `_Footer.md`, set to `v0.1.0`. The template's "Making a plugin private" page is removed.
- **README, `readme.txt`, `AGENTS.md`:** rewritten for the plugin; `readme.txt` carries the `0.1.0` changelog.
- **Translation template** (`languages/uamswp-infographic.pot`): 92 strings, each with its file and line. Every reference was checked to point at a line holding its string (98 references, 0 misses; control: shifting the `Renderer.php` references by 40 lines reports 17 misses), and every `php-format` string has a translators comment.
- **Decision log:** one entry for this build in `docs/DECISIONS.md`.

**Static analysis, run here for the first time:**

- **PHPStan, level 8:** clean. It first reported 89 errors, all in tests: XPath query results read without handling a `false` return, a docblock shape narrower than its argument, a dataset typed as `array`, and the a11y harness's WordPress shims. The tests now read markup through `tests/Support/Html.php`, which returns typed lists, and the a11y harness is left out of the analysis because it redeclares functions the WordPress stubs already declare. Control: a function returning a string where it declares `int`, added to `includes/`, is reported.
- **Rector:** two changes in `includes/` (a first-class callable in `ApDate`, a typed closure parameter) and four in tests, applied. **Rector had been ending early with exit status 0:** a rule loaded `Model\Chart` through the autoloader, the file's `defined('ABSPATH') || exit;` guard ended the whole process, and the run stopped after reading 8 files, with no report. `rector.php` now defines `ABSPATH` before configuring, and the run reads all 40 files. The template's `rector.php` has the same exposure; at the template's own commit every file is read, because no rule there loads a guarded class.


**Review of the whole branch** (one reviewer, reading the diff against `main`; no multi-agent review ran): one finding, fixed. A link in the intro or a tile detail written `/\host/` passed as root-relative, and browsers read a backslash as a slash, so it would point at another host. `InlineHtml` now refuses any link target holding a backslash; two rows added to the unsafe-link test fail with the old check and pass with the new one. Also checked and left as they are: the anchor reaches the wrapper once (`do_blocks()` output has one `id`), the save lock is released when the block is removed, and a protocol-relative `//host` link was already refused.

**First CI run on #5:** two failures, both fixed.

- **Pest on macOS (PHP 8.4):** `InlineHtml` dropped all text after a bare `<` ("5 < 6" became "5"). The Linux leg passed the same test. `InlineHtml` now uses its own tokenizer instead of libxml (see `docs/DECISIONS.md`). New tests cover unclosed tags, tags closed out of order, stray closing tags, comments, quoting styles and entities in link targets. The 33 a11y fixture pages render identically before and after.
- **Mutation score on changed files:** 77.87% (110 untested, 50 uncovered, 563 tested) against a required 100%. Now 100% locally over `includes/`: 708 mutants tested, none timed out, none survived, with PCOV 1.0.11 (this machine's installed Pest mutate plugin is older than the lock's). How the survivors were handled:
  - Tests were added for behavior nothing checked: warning arguments and positions, the stylesheet versioning, the legacy filter hook, empty table headings, invalid UTF-8, and every month spelled out.
  - Code that hid equivalent mutants was simplified. Constant arrays became private methods, a regex now uses named groups, and redundant rounding, trimming and fallbacks were removed. The autoloader's class-to-file mapping became a function the Unit suite can call.
  - The second CI run scored 100% and still failed: CI counts a timed-out mutant as unverified, not killed, and 5 timed out. All 5 were in `InlineHtml`'s two loops that closed elements until the stack shrank, where a mutant that stopped it shrinking looped forever. Both loops became one `close_from()`, which takes the elements off the stack first and visits each once, so no mutant can loop. New tests close two nested unclosed elements and close the nearest of two open elements with the same name.
  - `AutoloadTest` failed on Windows: PHP reports `__DIR__` with backslashes there. The expected path now uses `DIRECTORY_SEPARATOR` for the part PHP produces and compares the part the mapping appends exactly; dropping the mapping's slash conversion still fails the test (checked on Linux).
  - Ten `@pest-mutate-ignore` annotations remain, each with its reason on the line above. They cover the file-scope `ABSPATH` guard, four compile-time constants, one unobservable `int` to `float` cast, one `(string)` on `ob_get_clean()`, two fallbacks that cannot change the output, and one strict search over tag names, which never compare as numbers. `check-mutate-ignore-breadth` reports that each one removes exactly one mutant per mutator it names.

**Final gate, at the commit that adds this line:** Pest 208 tests and 371 assertions, Pint, PHPCS, cspell (79 files), PHPStan level 8, Rector (42 files, no change), the Integration suite (9 tests, 51 assertions) and the axe-core run (66 checks, 0 failures, 6 of 6 planted) all pass.
