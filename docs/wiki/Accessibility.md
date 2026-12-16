The block exists so that a unit's numbers reach every visitor. An infographic posted as an image fails WCAG 2.1 success criterion 1.4.5, which asks that "if the technologies being used can achieve the visual presentation, text is used to convey information rather than images of text." This block presents the same numbers as live text and tables.

## What the block does

| WCAG 2.1 | What the block does |
| --- | --- |
| 1.1.1 Non-text content | No images of data. The bars are decoration hidden from screen readers; each row's value is text beside its bar. |
| 1.3.1 Info and relationships | The block is a `section` named by its heading, even when the heading is hidden visually. Tiles are a list. Each chart is a `figure` with a caption and a table: a row header per row and column headers named in the editor. |
| 1.3.2 Meaningful sequence | Each tile reads value, then label, then detail: "62 programs". A tile's or chart's own source is read right after it, so no note has to be matched to its number. |
| 1.4.1 Use of color | Bar length is never the only carrier of a value, and no meaning is given by color. |
| 1.4.3 Contrast | Text is Cardinal #9D2235, #212121 or #5D5B5C, each above 4.5:1 on white and on the theme gray #FAF8F9. |
| 1.4.10 Reflow | At 320 CSS pixels, tiles stack in one column and each chart row puts its label above its bar. The chart layout follows the block's own width, so it also reflows in the 630px Content width. |
| 1.4.11 Non-text contrast | Bars are Cardinal on white or gray. In forced colors, bars draw in the system text color so they stay visible. |
| 2.4.6 Headings and labels | The editor chooses the heading level (H2 to H5) to match the page outline. Chart titles are captions, not headings. |
| 2.4.4 Link purpose | The source link's text is the source's name. The button under the numbers can carry extra words for screen readers, read after its visible text. |
| Editor | Every control is a core WordPress control with a visible label. The button that opens a tile's or chart's own source and date says which item it belongs to, whether it is open and whether it is filled in. Add, move and remove are buttons whose names include the item ("Move up: students enrolled"). After a move, the editor tells a screen reader where the item landed ("students enrolled moved to position 1 of 2"). After a remove, focus goes to the previous item, or to the add button. A date that is not real is reported on leaving the field, and the editor says when the page can be saved. |

The block uses no JavaScript on the front end and no animation.

## How it was checked

For v0.3.0, the axe-core, reflow and keyboard checks ran again on Dec. 16, 2026, in Google Chrome on macOS, on sample blocks that cover every tile count from 2 to 8 and tiles and charts with their own source and date. The sample blocks passed under the UAMS 2020 theme's stylesheet and under the block's own. No violations, no sideways scroll, and no keyboard step failed.

The checks below ran on Dec. 11, 2026, for v0.1.0, in Google Chrome for Testing 158 on Linux. Safari, Firefox and Windows browsers are not yet checked.

- **axe-core 4.14.1** with the WCAG 2.0, 2.1 and 2.2 A and AA rules, on 10 sample blocks (basic, percent, dollars, limits, invalid input, month date, empty, long text, hostile input and a planted failure) on White, Gray and Auto, at 1280 and 320 pixels. Under the UAMS 2020 theme's stylesheet (theme 1.10.3) and under the block's own stylesheet alone: no violations. The planted low-contrast label was reported every time, which shows the check can fail.
- **Reflow:** no page scrolls sideways at 320 pixels.
- **Auto background:** between two theme Section blocks, an Auto block alternates with both, after a White, a Gray or an Auto Section.
- **Keyboard:** the editor was driven with the keyboard alone through adding, moving and removing tiles, charts and rows, and setting the source and date. Focus was never lost.
- **axe-core in the editor:** no violations in the block's editing form or its sidebar.
- **Sample pages on a local copy of uamshealth.com:** five pages of sample blocks (tiles, bar charts, both together, between theme Section blocks, and limits with edge cases), built in the editor and saved through WordPress, were checked with the same axe-core version and the WCAG 2.0 and 2.1 A and AA rules, at 1280 and 320 pixels, with the site's own stylesheets. Each block's markup matched the live page byte for byte. No violations, and no page scrolled sideways. axe-core left two contrast results for a person to decide; measured by hand, the intro text is 15.2:1, the source line 6.4:1 and the underlined links 7.3:1, all above the 4.5:1 AA minimum. The theme's header and footer were not part of this check.

The page checks (axe-core, reflow and tile rows on the sample blocks) and the keyboard check of the editor run on every pull request, and a failure blocks the merge. They use the block's own stylesheet, not the UAMS 2020 theme's. The scripts are in the repository's `tests/a11y/` folder, and the repository's README says how to run them by hand.

## Still to check by hand before wide use

- NVDA or JAWS on Windows, and VoiceOver on macOS and iOS, reading a page with the block.
- 200% and 400% browser zoom.
- Windows forced colors (High Contrast).
- A real unit's numbers on a UAMS 2020 theme page, at Wide and Content widths, on all three backgrounds. The sample pages above used made-up numbers.

Record the results here when they are done.
