Add a unit's key numbers to a page as tiles and bar charts, with the source and the date they were true.

**Use this block** for numbers that change once a term or once a year: enrollment, program counts, research funding, rankings, outcomes. **Use the theme's Counter List block instead** for a live running count ("patients seen since Jan. 1"), which this block does not do.

## Before you start

The plugin is activated per site; [Installation (README)](https://github.com/UAMS-Web/uamswp-infographic#installation) says how a site gets it. If the block is not in the inserter, ask Web Services to activate **UAMSWP Infographic** on the site, or see [Troubleshooting](Troubleshooting.md#the-block-is-not-in-the-inserter).

Have three things ready: the numbers, where they come from (an office or a report), and the date they were true.

## Steps

1. In the editor, type `/infographic` on a new line and press Enter, or choose **Infographic** from the inserter.
2. In the block settings sidebar, under **Heading and intro**, type a heading. Choose the heading level that fits the page outline: H2 directly under the page title, H3 inside an H2 section. Add a one-paragraph intro if the numbers need context.
3. Under **Source and date**, type the **Source** (for example, "UAMS Office of the Registrar"), an optional **Source link** starting with `https://`, and the **As of** date as `2026-12-11`, or `2026-12` for a whole month.
4. In the block itself, choose **Add a tile** for each big number. Type the **Value** exactly as it should appear ("1,652", "No. 1", "1 in 5", "$2.7 million") and a **Label** that reads after it ("students enrolled"). The **Detail** line is optional. Use two or more tiles: one alone blocks the save.
5. Choose **Add a chart** for a comparison. Give it a **Title**, choose what the **Values are** (Number, Percent or Dollars), and fill in each row's **Label** and **Value**. Choose **Add a row** for more rows.
6. If one tile or chart has another source or another date, open **Different source or date** in it and fill in what differs. See [Numbers from more than one source](#numbers-from-more-than-one-source).
7. Use **Move up**, **Move down** and **Remove** on any tile, chart or row to arrange them.
8. To point readers to more, open **Link under the numbers (optional)** and fill in **Button text** and **Button link**. A line of text above the button is optional. If the button says only "Learn more", use **Extra words for screen readers** to say what about.
9. Under **Width and background**, choose **Wide** or **Content** width, and **Auto**, **White** or **Gray**. Auto alternates with the UAMS blocks next to it.
10. Save or update the page.

**Note:** the page cannot be saved while any number is missing its source or a valid "as of" date, or while there is only one tile. A notice at the top of the editor names the block and what it needs.

## Numbers from more than one source

The **Source** and **As of** in the sidebar cover every tile and chart. When one of them is different, set it there and leave the rest alone.

- **Another date, same source:** open **Different source or date** in that tile or chart and fill in **As of** only.
- **Another source:** fill in **Source** and **As of**. Both are needed, because the block's date may not be true of another source's numbers.
- **Every one is different:** fill in all of them, and leave the sidebar's **Source** and **As of** empty.

The tile's or chart's own source and date are shown right under it. The line at the bottom then begins "Unless noted, source:" and covers the rest. A long source name makes a narrow tile taller, so use the shortest name readers will know.

## Limits

| Item | Limit |
| --- | --- |
| Tiles | None, or 2 to 8 |
| Charts | Up to 3 |
| Rows in a chart | 2 to 12 |

The preview in the editor lists anything the block left out and why: a tile with no label or value, a row whose value is not a number of 0 or more, a chart with fewer than 2 usable rows, or more items than the limit. Visitors never see that list.

## How tiles line up

| Tiles | Rows on a wide screen |
| --- | --- |
| 2, 3 or 4 | One row |
| 5 | 3, then 2 |
| 6 | 3, then 3 |
| 7 | 4, then 3 |
| 8 | 4, then 4 |

A shorter second row is centered. At **Content** width, and on smaller screens, tiles that would sit four to a row sit two to a row. On a phone, each tile has its own row.

## Charts

- **Bars start at zero**, and each row shows its value as text beside the bar.
- A **Number** or **Dollars** chart draws its largest value full width and the others in proportion.
- A **Percent** chart draws against 100%: a 56.2% row fills 56.2% of the space. A value over 100 fills the whole width.
- **Order** keeps the rows as you entered them, or shows the largest first.
- **Show instead** replaces a row's formatted value with your own text, such as "$2.7 million", while the bar still comes from the number.
- **Name of the label column** and **Name of the value column** are read by screen readers as the table's column headers ("College", "Programs"). Left empty, they are "Item" and "Value".

## Keeping the numbers current

Update the **As of** date every time you update a number, in the tile or chart itself when it has its own. The date is printed on the page, so a visitor can tell how old the numbers are.

## Reference

- [Block settings](Block-settings.md): every setting, its values and default, and the limits.
- [Troubleshooting](Troubleshooting.md#check-this-block-messages-in-the-editor): what each message in the editor means.
- [Writing numbers in AP style](Writing-numbers-in-AP-style.md): how the block formats what you enter.
- [Accessibility](Accessibility.md): how the block presents the numbers to every visitor.
