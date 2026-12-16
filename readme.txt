=== UAMSWP Infographic ===
Contributors: uams
Tags: block, infographic, accessibility
Requires at least: 6.8
Tested up to: 7.0
Requires PHP: 8.2
Stable tag: 0.3.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

An accessible infographic block: statistic tiles and bar charts, drawn as real text and tables.

== Description ==

Adds the Infographic block (`uamswp/infographic`). An editor enters numbers, labels and a source; the block renders statistic tiles, horizontal bar charts backed by data tables, and a source line with an AP-style date. Every number is real text, so screen readers, zoom and search engines read what sighted visitors see.

== Installation ==

1. Deploy the plugin folder to `/wp-content/plugins/`, or upload the release ZIP on the Plugins screen.
2. Activate the plugin on the Plugins screen. On a multisite network, activate it on the sites that use it.
3. Insert the Infographic block, and set its source and "as of" date in the block settings.

== Changelog ==

= 0.3.0 =
* New: a tile or chart can have its own source and date, shown under it. The line for the whole block then starts with "Unless noted, source:", or is left out when every tile and chart has its own.
* The source and date for the whole block are required only while a tile or chart uses them.

= 0.2.0 =
* Tiles sit in set rows for each count, and a shorter second row is centered.
* A block needs at least two tiles, or none: one alone blocks the save.
* New: an optional line of text and button under the source line.
* The editor tells a screen reader where a moved item landed, that a date is not real, and when the page can be saved.
* Fixed: the editor preview ignored the White and Gray backgrounds, and failed on very full blocks.
* Fixed: dollar values lost the last zero of their cents, and very small values showed as zero.
* Fixed: on WordPress 6.8, an HTML anchor was lost on save.

= 0.1.0 =
* First version: the Infographic block, with statistic tiles, bar charts as tables, an AP-style source line and a save lock while the source or date is missing.
