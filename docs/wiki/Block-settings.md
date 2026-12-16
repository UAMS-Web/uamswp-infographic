Every setting of the Infographic block (`uamswp/infographic`): what the editor shows, the attribute it is saved as, the values it takes, and what the block does with a value it cannot use. [Using the block](Using-the-block.md) walks through the same settings in order.

The block keeps nothing in the database beyond the post. Its settings are attributes in the block comment, and the page is rendered from them on every view.

## Heading and intro

| Setting | Attribute | Values | Default | Effect |
| --- | --- | --- | --- | --- |
| **Heading** | `heading` | Text | Empty | The block's heading. It also names the block for screen readers. Without one, the editor asks for one. |
| **Heading level** | `headingLevel` | 2, 3, 4 or 5 | 2 | The heading's level, shown in the editor as H2 to H5. Any other value is read as 2. |
| **Hide the heading visually** | `hideHeading` | On or off | Off | Takes the heading off the screen. Screen readers still read it, and it still names the block. |
| **Intro (optional)** | `intro` | One paragraph | Empty | Shown under the heading. Links (`<a>`), bold (`<strong>`) and italic (`<em>`) are kept. Any other tag is removed and its text kept; `script`, `style` and similar tags are removed with their contents. A link keeps an `http`, `https` or `mailto` address, or one that starts with `/` or `#`. |

## Source and date

| Setting | Attribute | Values | Default | Effect |
| --- | --- | --- | --- | --- |
| **Source** | `sourceText` | Text | Empty | Required, unless every tile and chart has its own. Who the numbers come from, shown as "Source: *name*". |
| **Source link (optional)** | `sourceUrl` | A web address | Empty | Makes the source name a link. An address that does not start with `http://` or `https://` is dropped. |
| **As of** | `asOf` | `YYYY-MM-DD`, or `YYYY-MM` for a whole month | Empty | Required, unless every tile and chart has its own source or date. Shown after the source in AP style: "as of Dec. 11, 2026" or "as of November 2026". A date that is not a real date is not shown. |

**Note:** the page cannot be saved while a tile or chart has no source or no real "as of" date, its own or the block's, or while there is only one tile. A notice at the top of the editor names the block and what it needs.

### A tile's or chart's own source and date

Each tile and each chart has a section named **Different source or date**. It starts closed, and it is optional. Its fields are saved with the tile or chart, under the same keys as the block's: `sourceText`, `sourceUrl` and `asOf`.

| Filled in | What the page shows under the tile or chart |
| --- | --- |
| Nothing | Nothing. The block's source and date cover it. |
| **As of** only | The block's source with this date. |
| **Source** and **As of** | This source and this date. |
| **Source** without **As of** | The page cannot be saved. The block's date is never shown with another source. |

**Source link (optional)** makes the tile's or chart's own source name a link. It needs a name in **Source**.

The line under all the numbers changes to match:

| Tiles and charts with their own source or date | The block's line |
| --- | --- |
| None | "Source: *name*, as of Dec. 11, 2026." |
| Some | "Unless noted, source: *name*, as of Dec. 11, 2026." |
| All | Not shown, even when the block's fields are filled in. |

A chart has one source for all its rows.

## Tiles

Each tile is one big number. `tiles` is a list of 2 to **8** tiles, or none; tiles after the eighth are not shown. One tile alone is shown, but the editor holds the save until there is a second.

| Field | Key | Required | Effect |
| --- | --- | --- | --- |
| **Value** | `value` | Yes | Shown exactly as typed: "1,652", "No. 1", "1 in 5", "$2.7 million". See [Writing numbers in AP style](Writing-numbers-in-AP-style.md). |
| **Label** | `label` | Yes | What the value counts. It reads after the value: "62 programs". |
| **Detail (optional)** | `detail` | No | A second line under the label. Markup is cleaned as in **Intro**. |
| **Different source or date** | `sourceText`, `sourceUrl`, `asOf` | No | See [A tile's or chart's own source and date](#a-tiles-or-charts-own-source-and-date). |

A tile with no value or no label is not shown.

## Bar charts

`charts` is a list of up to **3** charts. Each chart is a table of 2 to 12 rows, with a bar drawn beside each value.

| Field | Key | Values | Default | Effect |
| --- | --- | --- | --- | --- |
| **Title** | `title` | Text | None | Required. The chart's caption. A chart with no title is not shown. |
| **Values are** | `unit` | `number`, `percent` or `dollars` (shown as Number, Percent and Dollars) | `number` | How the values are written, and what the bars are measured against: Number and Dollars draw the largest value full width and the others in proportion; Percent draws against 100, so a value over 100 fills the whole width. |
| **Order** | `sort` | `entered` or `descending` (shown as As entered and Largest first) | `entered` | Keeps the rows as entered, or shows the largest first. |
| **Name of the label column, for screen readers** | `labelHeading` | Text | "Item" | The table's first column header, such as "College". |
| **Name of the value column, for screen readers** | `valueHeading` | Text | "Value" | The table's second column header, such as "Programs". |
| **Different source or date** | `sourceText`, `sourceUrl`, `asOf` | As for the block | Empty | See [A tile's or chart's own source and date](#a-tiles-or-charts-own-source-and-date). |

Each row in `rows`:

| Field | Key | Required | Effect |
| --- | --- | --- | --- |
| **Label** | `label` | Yes | The row's name. |
| **Value** | `value` | Yes | A number of 0 or more. Commas are allowed. The bar is drawn from it, and it is formatted by **Values are**. |
| **Show instead (optional)** | `display` | No | Text shown in place of the formatted value, such as "$142.5 million". The bar still comes from **Value**. |

A row with no label, or with a value that is not a number of 0 or more, is not shown. A chart left with fewer than 2 rows is not shown, and rows after the twelfth are not shown. Bars start at zero, and every row shows its value as text.

## Link under the numbers

An optional button under the source line, like the one under the theme's Stacked block.

| Setting | Attribute | Values | Default | Effect |
| --- | --- | --- | --- | --- |
| **Text above the button (optional)** | `moreText` | Text | Empty | One line above the button. |
| **Button text** | `moreButtonText` | Text | Empty | What the button says. |
| **Button link** | `moreButtonUrl` | A web address | Empty | Where the button goes. It must start with `http://` or `https://`. |
| **Extra words for screen readers (optional)** | `moreButtonDescription` | Text | Empty | Read right after the button text: "Learn more" with "about graduate programs" is read as "Learn more about graduate programs". |

The button needs both its text and its link. Without one of them, nothing in this group is shown.

## Width and background

| Setting | Attribute | Values | Default | Effect |
| --- | --- | --- | --- | --- |
| **Content width** | `contentWidth` | `wide` or `content` (shown as Wide (1020px) and Content (630px)) | `wide` | How far the tiles and charts reach. The background always runs the full width of the page. |
| **Background color** | `backgroundColor` | `bg-auto`, `bg-white` or `bg-gray` (shown as Auto, White and Gray) | `bg-auto` | Auto alternates white and gray with the UAMS blocks next to it. The colors come from the UAMS 2020 theme. |

Any other value is read as the default.

## Advanced

The block takes the editor's **HTML anchor** and **Additional CSS class(es)** from the Advanced panel. An anchor becomes the block's `id`.

## What the editor reports

Anything the block cannot show is left out of the page, and the preview in the editor lists it under **Check this block**. Visitors never see that list. Each message is listed with its cause and fix in [Troubleshooting](Troubleshooting.md#check-this-block-messages-in-the-editor).

## For developers: templates that restrict blocks

The UAMS 2020 theme's Marketing Landing Page template (`templates/marketing.php`) allows a fixed list of blocks. The plugin adds the Infographic block to that list. To add it on other templates that restrict blocks, filter the list of template files:

```php
add_filter('uamswp_infographic_allowed_templates', function (array $templates): array {
    $templates[] = 'templates/my-template.php';

    return $templates;
});
```

The filter changes nothing on a template that allows every block.
