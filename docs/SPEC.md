# UAMSWP Infographic: build spec

Conventions shared with the other UAMS-Web plugins are in [CONVENTIONS.md](CONVENTIONS.md). Keep [STATUS.md](STATUS.md) current as work moves.

## 1. Answer first

UAMSWP Infographic is a WordPress plugin with one native block, **Infographic** (`uamswp/infographic`). It shows the numbers a UAMS page wants readers to remember: headline stat tiles, plus simple horizontal bar charts that compare a few categories. Editors type the numbers into the block. They are not read from TablePress or anything else. Everything renders as real HTML text, so the block replaces image infographics, which fail WCAG 2.1 success criterion 1.4.5 (Images of Text). Every block carries a source line and an "as of" date, rendered in AP style. It is built the way Filtered List is: a dynamic `block.json` block with no build step, the theme's background and width choices, Pest and integration tests, and an accessibility check that can fail.

**It should be a plugin, not a theme block.** The UAMS 2020 theme's blocks are ACF templates registered with `acf_register_block_type()`, and the theme ships to every install at once. A plugin brings several advantages:

- It is turned on per site.
- It releases on its own schedule.
- It carries its own tests and CI.
- It adds nothing to the theme's ACF dependency.
- Its core (sanitizing, number and date formatting, bar scaling) is plain PHP, which matters for the planned move to Statamic.

**Recommended v1:** the block itself, made of:

- 2 to 8 stat tiles, or none;
- up to 3 bar charts of 2 to 12 rows each;
- the source and date line;
- the theme's backgrounds and widths;
- no front-end JavaScript;
- no animation.

## 2. Users and jobs

**Users:**

- Content managers in the units, such as the Winthrop P. Rockefeller Cancer Institute, Regional Campuses and the College of Medicine.
- Web Services staff who build landing pages for them.
- Readers of those pages, including screen reader, keyboard, zoom and speech input users.

**Jobs:**

1. Show three to eight headline numbers on a landing or impact page ("1,652 courses", "62 programs", "1 in 5 Arkansans").
2. Compare a handful of categories at a glance (programs by college, patients by region, percentages by year).
3. Replace an existing image infographic with one that passes WCAG 2.1 AA and stays editable.
4. Let a reader see where a number came from and how old it is.

## 3. Scope

### v1

- **One block, `uamswp/infographic`**, which is dynamic: `save()` returns `null` and PHP renders the front end.
- **Block heading and intro:**
  - an optional heading, with a level from 2 to 5 (default 2) and an option to hide it visually while keeping it for screen readers;
  - an optional one-paragraph intro.
- **Stat tiles:** none, or 2 to 8, each with:
  - a `value` (text, shown as typed: "1,652", "#1", "1 in 5", "$2.7 million");
  - a `label` (required);
  - an optional `detail` line.
- **Tile rows**, in a block wide enough for them: 2, 3 or 4 tiles on one row; 5 as 3 and 2; 6 as 3 and 3; 7 as 4 and 3; 8 as 4 and 4. A shorter last row is centered. With less room, tiles go two to a row, then one.
- **Bar charts:** 0 to 3, each with:
  - a `title` (required);
  - a `unit`: `number` (default), `percent` or `dollars`;
  - a `sort`: `entered` (default) or `descending`;
  - 2 to 12 rows of `label`, `value` (a number of 0 or more) and an optional `display` text that overrides the formatted value.
- **Bar scaling:**
  - A `number` or `dollars` chart scales to its largest value: the largest row is 100% wide.
  - A `percent` chart scales to 100: a 56.2% row is 56.2% wide.
  - Bars always start at zero.
- **Value formatting, AP style:**
  - a thousands comma at 1,000 and up;
  - percentages with `%` and no space (`56.2%`, `0.6%`);
  - dollars with `$` (`$2,700,000`). Editors who want "$2.7 million" type it in `display`.
- **Source line, required:**
  - `sourceText` (for example, "UAMS Office of the Registrar");
  - an optional `sourceUrl`;
  - an `asOf` date with day or month precision, rendered AP style: "Sept. 3, 2026", "May 1, 2026", "December 2026".
- **A tile's or chart's own source and date, optional** (#54), printed under it. An item with only a date takes the block's source; an item with a source needs its own date. The block's line starts with "Unless noted, source:" when some items have their own, and is not printed when all do. The block's source and date are required only while an item uses them.
- **Optional link under the numbers**, after the source line: a button, with an optional line of text above it and optional extra words for screen readers. It matches the link under the theme's Stacked block.
- **Missing source or date, or a single tile:** the editor shows a notice inside the block and locks saving (see open question 2).
- **Background:** White, Gray or Auto, as the theme's `bg-white`, `bg-gray` and `bg-auto` classes. These match Filtered List and the theme blocks.
- **Content width:** Wide (1020px) or Content (630px), as in Filtered List.
- **Block supports:** `anchor` and `className`, as in Filtered List.
- **Editor:**
  - settings in the sidebar;
  - tiles and charts edited in the block's own panels, with add, remove, move up and move down buttons;
  - a server-side preview.
- **Wiki** in `docs/wiki/`: Using the block, Accessibility, Cutting a release, and a page on writing numbers in AP style.

### v1.1

- Tile icon from a short fixed set (decorative, `aria-hidden`).
- A second tile layout: number beside label, for narrow columns.
- A "copy as table" view of a chart for editors to paste elsewhere.

### v2

- An optional data source: one chart filled from a TablePress table column through the Filtered List plugin's reader, when both plugins are active. The block keeps its data separate from its display from v1 on, so this is an added source, not a rewrite.
- A count-up animation that respects `prefers-reduced-motion` and only runs once the tile is on screen.

### Out of scope

- Live rate counters ("X patients since Jan. 1"). The theme's Counter List block already does this.
- Pie, donut, line, stacked or 3D charts.
- Images, maps or illustrations inside the block.
- Reading data from spreadsheets, Google Sheets, REST APIs or the database.
- Exporting the infographic as an image or PDF.
- Network-wide settings or an options page.
- Any front-end JavaScript in v1.

## 4. Architecture

Started from `UAMS-Web/wordpress-plugin-template`, with Filtered List (`UAMS-Web/uamswp-filtered-list`) as the reference for layout and patterns.

```
uamswp-infographic.php          Plugin header and PHP floor guard; boots Plugin
includes/
  Plugin.php                    Registers the block from block.json with a render callback; editor settings
  Model/Tile.php                Readonly value object: value, label, detail, own source (?Source)
  Model/Chart.php               Readonly: title, unit, sort, rows, own source (?Source)
  Model/Row.php                 Readonly: label, value (float), display (?string)
  Model/Source.php              Readonly: text, url, asOf; read over the block's for an item's own
  Model/Infographic.php         Readonly: heading, level, hideHeading, intro, tiles, charts, source, background, width
  Sanitizer.php                 attributes array -> Infographic plus a list of warnings; pure, no WordPress calls
  NumberFormat.php              format(float, unit): string; pure
  ApDate.php                    format('2026-09-03'|'2026-09'): string; pure
  BarScale.php                  widths(rows, unit): list<float> percentages, rounded to 2 places; pure
  Module.php                    Background and width choices, copied from Filtered List with its fallback rules
  Renderer.php                  Infographic -> HTML through templates/infographic.php
templates/infographic.php       The markup, all output escaped
templates/source-line.php       One source line, for the block, a tile or a chart
blocks/infographic/
  block.json                    apiVersion 3, attributes below, supports anchor and className
  index.js                      Editor, wp globals and createElement, no JSX, no build step
  style.css                     Front end and editor preview
  editor.css                    Editor panels only
tests/
  Unit/                         Pest: Sanitizer, NumberFormat, ApDate, BarScale, Renderer, Module, PluginHeader
  Integration/                  WordPress test suite: block registration, do_blocks() output, escaping
  Fixtures/                     Attribute sets as JSON (below)
  a11y/                         Playwright + axe-core page check against rendered fixtures
docs/wiki/                      User-facing pages
```

**Data flow:** `block.json` attributes, then `Sanitizer`, then the `Infographic` model, then `Renderer`, then HTML. Formatting and scaling happen only in `NumberFormat`, `ApDate` and `BarScale`. The template prints what it is given and computes nothing.

**Attributes** (`block.json`):

| Attribute | Type | Default |
| --- | --- | --- |
| `anchor` | string | none |
| `heading` | string | `""` |
| `headingLevel` | integer | `2` |
| `hideHeading` | boolean | `false` |
| `intro` | string | `""` |
| `tiles` | array of `{value, label, detail, sourceText, sourceUrl, asOf}`; the last three are optional | `[]` |
| `charts` | array of `{title, unit, sort, labelHeading, valueHeading, rows: [{label, value, display}]}`; `labelHeading` and `valueHeading` default to "Item" and "Value"; also `sourceText`, `sourceUrl` and `asOf`, as for a tile | `[]` |
| `sourceText` | string | `""` |
| `sourceUrl` | string | `""` |
| `asOf` | string, `YYYY-MM-DD` or `YYYY-MM` | `""` |
| `moreText` | string | `""` |
| `moreButtonText` | string | `""` |
| `moreButtonUrl` | string | `""` |
| `moreButtonDescription` | string | `""` |
| `backgroundColor` | string | `"bg-auto"` |
| `contentWidth` | string | `"wide"` |

**Sanitizer rules:**

- Text is trimmed and stripped of tags. `intro` and `detail` allow `wp_kses` inline tags only (`a`, `strong`, `em`).
- Tiles beyond 8, charts beyond 3 and rows beyond 12 are dropped, and each drop adds a warning.
- A tile with no label, a chart with no title, and a row with no label or a value that is not a number of 0 or more are each dropped with a warning.
- A chart left with fewer than 2 rows is dropped with a warning.
- An unknown `unit` becomes `number`, an unknown `sort` becomes `entered`, and an unknown background or width falls back as in Filtered List.
- `headingLevel` outside 2 to 5 becomes 2.
- `sourceUrl` goes through `esc_url_raw` at render, and a non-http(s) URL is dropped.
- An `asOf` that does not parse is dropped with a warning.
- An item's own source and date follow the same rules, and their warnings name the item. A date of its own that does not parse leaves the item with no date, never the block's.
- A single tile is kept, with a warning; the editor holds the save until there are two, or none.
- The link under the numbers needs both `moreButtonText` and an http(s) `moreButtonUrl`; otherwise it is dropped with a warning.

**Warnings** appear in the editor preview, never on the front end.

**Front-end markup** (simplified):

```html
<section class="wp-block-uamswp-infographic uamswp-ig bg-gray uamswp-ig--wide" aria-labelledby="ig-ab12-h">
  <div class="uamswp-ig__inner">
    <h2 id="ig-ab12-h" class="uamswp-ig__heading">Graduate education at a glance</h2>
    <p class="uamswp-ig__intro module-description">...</p>
    <ul class="uamswp-ig__tiles uamswp-ig__tiles--4">
      <li class="uamswp-ig__tile"><p><span class="uamswp-ig__value">62</span> <span class="uamswp-ig__label">programs</span></p>
        <p class="uamswp-ig__detail">across six colleges</p>
        <p class="uamswp-ig__item-source">Source: Office of Research, as of June 2026.</p></li> <!-- only with its own -->
    </ul>
    <figure class="uamswp-ig__chart">
      <figcaption id="ig-ab12-c1">Programs by college</figcaption>
      <table aria-labelledby="ig-ab12-c1">
        <thead class="screen-reader-text"><tr><th scope="col">College</th><th scope="col">Programs</th></tr></thead>
        <tbody>
          <tr><th scope="row">College of Public Health</th>
              <td><span class="uamswp-ig__bar" style="--w:100%" aria-hidden="true"></span><span class="uamswp-ig__num">19</span></td></tr>
        </tbody>
      </table>
    </figure>
    <p class="uamswp-ig__source">Source: <a href="...">UAMS Office of the Registrar</a>, as of Dec. 11, 2026.</p>
    <div class="uamswp-ig__more more">
      <p class="uamswp-ig__more-text lead">Want to know more about our programs?</p>
      <div class="cta-container"><a class="uamswp-ig__more-link btn btn-outline-primary" href="...">See all programs</a></div>
    </div>
  </div>
</section>
```

Each chart's table headers come from its `labelHeading` and `valueHeading`, visually hidden because the figcaption already names the chart.

**No REST routes, no options, no database tables, no external APIs.** Uninstall removes nothing, because everything lives in post content.

## 5. Accessibility contract

The block must meet WCAG 2.1 AA in its own markup and styles on White, Gray and Auto, under the UAMS 2020 theme and under a default block theme.

| Criterion | Requirement |
| --- | --- |
| 1.1.1 Non-text content | No images of data. Bars are `aria-hidden` decoration; their value is always in text beside them. v1.1 icons are `aria-hidden`. |
| 1.3.1 Info and relationships | The block is a `<section>` labeled by its heading (a visually hidden heading still labels it). Tiles are a `<ul>`. Each chart is a `<figure>` with a `<figcaption>` and a `<table>` with a header cell per row (`scope="row"`) and column headers. The source is a paragraph. |
| 1.3.2 Meaningful sequence | DOM order is visual order: value, then label, then detail. Each tile reads as one phrase: "62 programs". |
| 1.4.1 Use of color | Bar length is never the only carrier: every row shows its value as text. No meaning is given by color. |
| 1.4.3 Contrast (text) | Text colors are Cardinal #9D2235 (7.7:1 on white, 7.3:1 on #FAF8F9), #212121 (16.1:1, 15.2:1) and #5D5B5C (6.7:1, 6.4:1); figures are from Filtered List's checked palette. Large tile numerals use Cardinal or #212121 only. |
| 1.4.4 Resize text | Works at 200% browser zoom with no loss. |
| 1.4.5 Images of text | All words and numbers are live text. This is the block's reason to exist. |
| 1.4.10 Reflow | At 320 CSS px: tiles stack in one column; each chart row puts its label above its bar and value; no horizontal scrolling. Chart layout keys on the block's width (container query), not the window's. |
| 1.4.11 Non-text contrast | Bars are Cardinal, 7.7:1 on white and 7.3:1 on the gray. In forced colors, bars render as `CanvasText` so they do not vanish. |
| 1.4.12 Text spacing | Nothing clips or overlaps with the WCAG text-spacing override. |
| 2.4.6 Headings and labels | Heading level is the editor's choice from 2 to 5; the wiki says to match the page outline. Chart titles are `figcaption` elements, not headings, so the outline stays clean. |
| 2.4.4 Link purpose | The source link's text is the source's name. The button's extra words are added after its visible text, never in place of it, so its name starts with what is on screen (2.5.3). |
| Editor: 2.1.1, 2.4.3, 3.3.2, 4.1.2 | Every control is a core `@wordpress/components` control with a visible label. Add, remove and move are real buttons with names that include the item ("Move 'Programs by college' up"). After a remove, focus goes to the previous item's first field, or the add button. |
| Motion | None in v1. |
| Without JavaScript | The front end needs none. |

**Check:** axe-core 4 with the WCAG 2.0, 2.1 and 2.2 A and AA rules, on every fixture, on all three backgrounds, at full width and at 320px. The run includes a planted low-contrast fixture that must be reported, so the check is shown able to fail. Manual checks before release: NVDA or JAWS, VoiceOver, 200% and 400% zoom, and forced colors.

## 6. Build order

Tests are written before the code in each phase.

**Phase 0: scaffold.** The repo was created from the plugin template on Dec. 11, 2026, so it starts with the template's PHP 8.2 floor, Pest 5 unit suite, PHPUnit 9.6 integration suite, keep-list and CI. Do the following:

- Rename the template's names per its wiki page `Renaming-the-template.md`: slug `uamswp-infographic`, namespace `UAMSWeb\Infographic`, prefix `uamswp_infographic`, name "UAMSWP Infographic", repository `UAMS-Web/uamswp-infographic`. Then delete that page and its links.
- Remove the template's example `Settings` screen.
- Set `Requires at least: 6.8`.
- Add `/blocks` to the `.gitattributes` keep-list.
- Register an empty block.
- Make `composer test` and `composer check:archive` green.

Two steps reach outside this repo and wait for Brent's yes: onboarding the plugin to the shared sync in `UAMS-Web/uams-claude-skills`, and applying the repository settings and `CI` ruleset with the `repository-settings` skill's script.

**Phase 1: the render core (hard gate).** This is the riskiest piece because it carries the product's premise: an infographic that is real text, reflows to 320px and passes an automated accessibility check. Phase 1 builds:

- `Sanitizer`, `NumberFormat`, `ApDate`, `BarScale`, `Renderer` and `templates/infographic.php`;
- `style.css`;
- the Pest suite against the fixtures;
- the axe-core and reflow check on rendered fixtures (a PHP script renders each fixture to a static HTML page with the theme stylesheet; Playwright opens it).

The phase passes when every must-pass case in section 7 marked **[gate]** passes. **If any fails, stop.** Write up in `docs/STATUS.md` what failed and why, with the output, and do not start Phase 2.

**Phase 2: the editor.** Write `index.js` with sidebar settings, the tile and chart panels, the server-side preview, warnings, and save locking. Its gate is a scripted keyboard-only pass: add a tile, add a chart with three rows, reorder, remove, and set the source and date, with no mouse. Then a check that saving is locked without a source.

**Phase 3: integration.** Cover block registration and `do_blocks()` output in the WordPress test suite, escaping tests with hostile input, and a check against the UAMS 2020 theme stylesheet that the Auto background alternates with the theme's Section blocks.

**Phase 4: documentation and release.** Write the wiki pages, the readme, the `.gitattributes` keep-list and download archive check, and a v0.1.0 release by Brent.

## 7. Acceptance criteria

**Fixtures** go in `tests/Fixtures/`:

- `basic.json`: 4 tiles, 1 number chart, source and day-precision date;
- `percent.json`: one percent chart of 3 rows;
- `dollars.json`: one dollars chart with one `display` override;
- `limits.json`: 10 tiles, 4 charts, one chart with 14 rows;
- `invalid.json`: negative value, text value, empty labels, bad unit, bad URL scheme, unparseable date;
- `month-date.json`: month-precision date;
- `empty.json`: no tiles, no charts;
- `long-text.json`: 80-character labels and a 200-character intro;
- `hostile.json`: script tags and attribute-breaking quotes in every text field;
- `item-sources.json`: some tiles and charts with their own source or date, one with a long name;
- `own-sources.json`: every tile and chart with its own, and the block's fields empty;
- `low-contrast.json`: a planted failure, used only to show the accessibility check fails.

**Must-pass cases:**

1. **[gate]** `BarScale` on number rows [19, 17, 15] returns [100, 89.47, 78.95]. On [3, 1] it returns [100, 33.33]. A hardcoded list fails the second.
2. **[gate]** `BarScale` on percent rows [56.2, 40] returns [56.2, 40], not [100, 71.17].
3. **[gate]** `BarScale` on [0, 0] returns [0, 0] without dividing by zero. On [5, 0] it returns [100, 0].
4. **[gate]** `NumberFormat`:
   - number 1652 gives "1,652";
   - number 999 gives "999";
   - number 1000 gives "1,000";
   - percent 0.6 gives "0.6%";
   - percent 56.2 gives "56.2%";
   - dollars 2700000 gives "$2,700,000";
   - number 12.50 gives "12.5" (no trailing zero).
5. **[gate]** `ApDate`:
   - `2026-09-03` gives "Sept. 3, 2026";
   - `2026-05-01` gives "May 1, 2026";
   - `2026-03-15` gives "March 15, 2026";
   - `2026-02-09` gives "Feb. 9, 2026";
   - `2026-12` gives "December 2026";
   - `2026-13-01` and `soon` are rejected.
6. **[gate]** `Sanitizer` on `limits.json` keeps 8 tiles, 3 charts and 12 rows in the long chart, and returns one warning per drop. On `invalid.json` it drops each invalid item with a warning, and none of the dropped values appear in the output.
7. **[gate]** Rendered `hostile.json` contains no unescaped `<script` and no broken attributes. A test parses the output as HTML and finds the planted strings only as text.
8. **[gate]** Rendered `basic.json` has a `<section>` labeled by an `<h2>`, a `<ul>` of 4 tiles, one `<table>` with 3 `th[scope=row]`, the bar `span` hidden with `aria-hidden="true"`, and a source line ending in "as of Dec. 11, 2026." (the fixture's date).
9. **[gate]** The axe-core run reports no violations on every fixture except `low-contrast.json`, on all three backgrounds, at full width and 320px. `low-contrast.json` reports at least one color-contrast violation.
10. **[gate]** At 320px every fixture's document width equals the viewport width: no horizontal scroll.
11. A `descending` chart renders its rows largest first. An `entered` chart keeps the editor's order.
12. `empty.json` renders the heading and source only, and the editor shows "Add a tile or a chart."
13. The editor locks saving while a number in any Infographic block on the post lacks a source or a date, its own or the block's, names the block in the notice, and unlocks as soon as nothing is missing.
14. The keyboard-only editor pass in Phase 2 completes with no mouse use, and focus is never lost after a remove.
15. Under the UAMS 2020 theme stylesheet, the block between two theme Section blocks gets the alternating background with Auto.
16. The download archive holds only the plugin's runtime files: the check exits 0 and lists no `docs/`, `tests/` or agent folders.

## 8. Risk register

| Risk | Likelihood | Impact | Mitigation |
| --- | --- | --- | --- |
| Editors publish stale numbers or numbers without a source | High | High | Source and date are required and locked at save; the date shows on the page; the wiki tells editors to update the date when they update a number. |
| Editor UI for nested lists (charts holding rows) is hard to use without a build step or a repeater library | Medium | High | Hard limits (8, 3, 12), plain move and remove buttons, Phase 2 keyboard gate, and a test with one unit content manager before v0.1.0. |
| Confused with the theme's Counter List block | Medium | Low | Description and wiki say when to use which. Live rate counters are out of scope. |
| Background and width code copied from Filtered List drifts from it or from the theme | Medium | Medium | A test asserts the class names; note both copies in each repo's wiki. A shared package is a later decision. |
| The WordPress federation moves to Statamic and the block has a short life | High | Medium | Keep the core pure PHP and the template plain, so a Statamic port reuses most of it. The block still earns its keep on 31 installs now. |
| Misleading charts (bars not from zero, percents of different bases mixed) | Low | Medium | Bars always start at zero. Percent charts scale to 100. Units are fixed per chart, not per row. |
| Overkill: few pages ever use it | Medium | Low | v1 is small. Release to test pages first, as Filtered List was. Measure use before v1.1. |
| Theme CSS overrides the block's styles (tables, lists, figure margins) | Medium | Medium | Phase 3 check under the real theme stylesheet; scope every rule under `.uamswp-ig`. |
| Save lock blocks an editor on an unrelated edit to an old page | Low | Medium | The lock names the block and the missing field. Open question 2 offers a warning-only default instead. |

## 9. Claim register

| Claim | Status | Source or check |
| --- | --- | --- |
| The UAMS 2020 theme registers its blocks with `acf_register_block_type()` on `acf/init`, as PHP templates | Verified | `UAMS-Web/uams-2020` `lib/blocks.php`, local clone at `58c6291`, Dec. 11, 2026 |
| The theme's Counter List block computes a live count as rate times seconds since a start date | Verified | `UAMS-Web/uams-2020` `blocks/counter.php`, same clone |
| Filtered List is a native `block.json` block, apiVersion 3, dynamic, with no build step, PHP floor 8.2, WordPress 6.8 | Verified | `UAMS-Web/uamswp-filtered-list` at `b603c59` (v0.5.0): `block.json`, `index.js` header, `composer.json`, plugin header |
| Filtered List's backgrounds are `bg-white`, `bg-gray`, `bg-auto` and widths are Wide (1020px) and Content (630px) | Verified | Same repo, `includes/Module.php` |
| The contrast figures in section 5 | Verified | Same repo, `docs/wiki/Accessibility.md` (measured there under axe-core); Cardinal on white re-computed here as 7.74:1 |
| AP style uses `%` with a numeral, no space (since 2019) | Verified | A Poynter Institute article of March 29, 2019, quoting the updated AP entry |
| AP abbreviates Jan., Feb., Aug., Sept., Oct., Nov., Dec. with a date, spells out March through July, and spells out every month with no day | Assumed | Check against the current AP Stylebook before Phase 1 locks the `ApDate` tests |
| AP uses a comma in numbers of 1,000 and up | Assumed | Check against the current AP Stylebook; years, addresses and room numbers are exceptions that tiles handle as typed text |
| WCAG 2.1 SC 1.4.5 fails text presented as an image when the same presentation is possible in text | Assumed | Well established; confirm on W3C's Understanding 1.4.5 page and quote it in the wiki |
| The block editor can lock saving with `lockPostSaving` from the `core/editor` store | Inferred | Confirm in the WordPress 6.8 block editor handbook before Phase 2 |
| New UAMS plugins start from `UAMS-Web/wordpress-plugin-template`, which ships a PHP 8.2 floor, Pest 5, PHPUnit 9.6 integration tests, a download keep-list and CI | Verified | The template's `README.md` at `bfdb30a`; this repo was created from it on Dec. 11, 2026 |

Check every **Assumed** and **Inferred** item before relying on it, and record the result in `docs/STATUS.md`.

## 10. Open questions

1. **Name.** Default: plugin **UAMSWP Infographic**, repo `UAMS-Web/uamswp-infographic`, block **Infographic**, namespace `UAMSWeb\Infographic`. Alternatives: "By the Numbers" or "Stats" as the block title, if editors know the idea by that name.
2. **Missing source or date: lock saving, or warn only?** Default: **lock saving**, because the source line is the guard against stale numbers. Fallback if editors find it heavy: warn in the editor, and on the front end render "Source not given" in place of the line, so the gap is visible.
3. **Per-site or network activation.** Default: **per site**, like Filtered List, turned on where a unit asks for it.
4. **Offer the theme's vivid backgrounds?** Default: **no**. Keep White, Gray and Auto, so dark text on a light panel holds everywhere; Filtered List made the same call after its contrast checks.
5. **Charts in a 630px Content width.** Default: allow them, since the layout keys on the block's width. Revisit if real labels wrap badly.

## 11. Handoff brief for Claude Code

**Start:** read this spec, then `CONVENTIONS.md`, then the repository's own `AGENTS.md` and rules. Create `docs/STATUS.md` (a short running record: phase, what passed, what is next, what is blocked) before writing code, and keep it current at the end of every working session: phase, what passed, what is next, and anything blocked.

**Stop and ask Brent before:**
- adding any Composer or npm dependency beyond those in the plugin template and Filtered List;
- changing an attribute name or shape in `block.json` once Phase 1 is merged;
- adding front-end JavaScript, an options page, a REST route or a database table;
- deciding any open question in section 10 against its default;
- tagging or publishing a release.

**Guardrails:**
- Never hardcode a fixture's expected answer in the code: `BarScale`, `NumberFormat` and `ApDate` compute every value.
- The template computes nothing. If a template needs a number, the model provides it.
- Escape everything the template prints: `esc_html`, `esc_attr`, `esc_url`, and `wp_kses` for `intro` and `detail`.
- Follow the repository's rules: branch from `origin/main` in a worktree slot; one issue per change; pull requests with `Closes #N`; no push to `main`; no em dashes (U+2014) or emoji; American English; AP style for all visitor-facing copy; impersonal voice in GitHub artifacts.
- Phase 1 is a hard gate. Do not build the editor on a core that fails a **[gate]** case.

**Definition of done for v1:**
- The Pest suite and the WordPress integration suite pass.
- The axe-core and reflow check passes on every fixture, and its planted failure is reported.
- The keyboard-only editor pass is recorded.
- The repository's full gate passes.
- A manual check on a UAMS 2020 theme test page passes, with real numbers from one unit at Wide and Content widths on all three backgrounds, plus NVDA or VoiceOver and 400% zoom. Results are recorded in `docs/STATUS.md` and the wiki's Accessibility page.
