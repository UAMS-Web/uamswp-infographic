# Decision log

The canonical record of why the template is the way it is: the reasoning and the rejected alternatives behind decisions that have closed. It guards against silently reopening a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question or picking an approach, check here first.

**When a decision closes, record the verdict in both places.** Here (the cross-ticket index) and in the GitHub issue's `## Decision` section (the per-ticket record).

## How to add an entry

Entries run oldest first, so a new entry is appended to the end of the file. Every heading is `## YYYY-MM-DD`, a space, and a short title, with exactly one blank line above it.

```markdown
## YYYY-MM-DD <short decision title> (<#issue or area>)

**Decision.** <what was decided>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the docs/ companion or the GitHub issue>
```

## 2026-10-30 First version of the template (#1)

**Decision.** A plugin made from the template is public by default, with checks in GitHub Actions; the README documents the switch to the shared local CI runner for a private plugin. Sites deploy a branch through WP Pusher, so runtime libraries are committed and nothing is built at deploy time; a script builds the upload ZIP and a workflow attaches it to a GitHub release, with no `dist/` directory committed. The release workflow, `release.yml`, builds it.

**Why.** Most new plugins are expected to be public, where Actions minutes are free. A branch install needs no build step, and a release ZIP serves a manual upload.

**Rejected.** Private by default with the local CI runner (kept as the documented switch). A committed `dist/` ZIP (every change to a packaged file conflicts on the binary). Branch only with no ZIP (no artifact for a manual upload). Deriving the template from `UAMS-Web/uamswp-search` (carries that plugin's code and history into every new plugin).

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/1

## 2026-10-31 Choices the build made (#1)

**Decision.**

- **Names.** Slug and text domain `uams-plugin-template`, namespace `UAMSWeb\PluginTemplate`, prefix `uams_plugin_template` (constants `UAMS_PLUGIN_TEMPLATE_`). The README lists every place to rename.
- **WordPress pin.** The integration suite pins `wp-phpunit` `~7.0.0` and CI downloads WordPress 7.0.8: two UAMS sites (`uamshealth.com`, `medicine.uams.edu`) served core asset version `7.0.8` on 2026-10-31. `uams.edu` hides its version and was not measured. The header's `Requires at least` was 6.9 here; the 2026-11-02 entry below lowers it to 6.8.
- **No Composer autoloader at runtime.** The plugin loads its classes with a small PSR-4 autoloader in `includes/autoload.php`, so the deployed branch needs no `vendor/` directory. Composer holds development tools only.
- **The archive check is a copy.** This repository is not a sync target, so `scripts/check-download-archive.mjs` is a verbatim copy of the shared download-archive check. A plugin that onboards to the sync takes the synced copy and may delete this one.
- **No shared sync files.** The template carries no `.claude/`, `.agents/` or `.cursor/` files: the sync delivers them when a plugin is onboarded.
- **Multisite.** The integration suite runs in Actions both as a single site and as a multisite (`WP_MULTISITE=1`).

**Why.** Each follows from the ticket's decision and the shared WordPress standard.

**Rejected.** Pinning WordPress 7.1, the latest, because the measured sites run 7.0.8. Committing Composer's `vendor/` for the autoloader, which would put development tooling beside runtime code.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/1

## 2026-10-31 WordPress.org directory guidelines the template leaves out (#1)

**Decision.** The directory guidelines bind only plugins published on WordPress.org, which these are not. The template follows the ones that are also good practice: no bundled libraries WordPress already ships, no remote code, local assets. It leaves out:

- **The `readme.txt` `Contributors` list naming WordPress.org accounts.** It names `uams`, a placeholder, because no plugin here is published there.
- **WordPress.org's rule against a plugin updating itself from outside the directory.** `Update URI: false` blocks updates from the directory, and updates arrive by WP Pusher or a manual ZIP upload.
- **The 64-character plugin-slug and trademark review.** A UAMS plugin's name is the institution's own.
- **A `languages/` folder left to WordPress.org's translation service.** The plugin loads its own translations with `load_plugin_textdomain()`, which WordPress.org plugins no longer need.

**Why.** Following them would add steps with no reader.

**Rejected.** Treating the directory guidelines as binding for every plugin.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/1

## 2026-11-02 WordPress floor 6.8 and stubs pinned to it (#6)

**Decision.**

- **The floor is WordPress 6.8.** The plugin header's and `readme.txt`'s `Requires at least` say 6.8.
- **The stubs match the floor.** `php-stubs/wordpress-stubs` is required as `~6.8.0`, so PHPStan checks the example code against the oldest supported WordPress and rejects a function 6.8 lacks. `.github/dependabot.yml` ignores stub updates of 6.9.0 and later, so they move only when the floor does.
- **The integration suite is unchanged.** It stays on `wp-phpunit` `~7.0.0` and WordPress 7.0.8, the version most sites run.
- **Site versions, read with `wp core version` on both hosting servers on 2026-11-02.** Most sites run WordPress 7.0.8 (`uamshealth.com`, `medicine.uams.edu` and 25 others), `web.uams.edu` runs 7.0.7, and `news.uams.edu` and `idhi.uams.edu` run 6.8.12.

**Why.** A 6.9 floor did not promise to work on the two sites still on 6.8.12, and a stubs range reaching past the floor let static analysis accept functions those sites lack. The lock held 6.9.4, and Dependabot's #4 would have moved it to 7.1.2, ahead of every production site.

**Rejected.** Leaving the floor at 6.9, which excludes two production sites. Following the latest stubs, which checks the code against a WordPress no site runs.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/6

## 2026-11-02 Required checks on the template come from atomic rulesets (#9)

**Decision.** The template belongs to no ruleset family and takes the `required_checks` property with both values, `ci-aggregate` and `pr-body`, so its default branch requires three status check contexts:

- **`CI`**, from organization ruleset `26449830` (`ci-aggregate`). It is the final job of `ci.yml`, which needs every other job, runs `if: always()` and fails unless each needed job succeeded.
- **`Attribution footer` and `Closing keywords`**, from organization ruleset `26449671` (`pr-body`).

`Aggregate needs` fails a pull request that leaves a job out of the `CI` needs list, so a job added or renamed later needs no ruleset edit. The per-job required-checks guard (`check-required-checks.mjs --strict`) is not delivered to the template and is retired for every repository that takes `ci-aggregate`.

**Why.** Naming each job in a ruleset makes a renamed job block every merge until the ruleset is edited, and a skipped job counts as passing. One aggregate context moves that check into `ci.yml`, where the change that adds a job also updates the list. The guard compared reported job names with the ruleset, which is the wrong comparison once only three names are required: it reports every job as not required. A required context that nothing reports blocks the next pull request loudly, and `Aggregate needs` covers a job left out of `CI`, so the guard checks nothing the aggregate does not.

**Rejected.** A `plugin` ruleset family. Naming each job in a ruleset. A ruleset on this repository alone. Keeping the per-job guard beside the aggregate.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/9

## 2026-11-08 The template's `ci.yml` calls the shared chain (#19)

**Decision.** `ci.yml` is the shared caller: one `checks` job calls `UAMS-Web/uams-ci-workflows` with `linux-only: true`, `mutate: false`, `mutate-ignore-paths: includes`, the `floor-lint`, `download-archive` and `phpcs` jobs on, and `pest-command: composer test:unit`. `integration` stays in `ci.yml` as a plain job, and `CI` needs `checks` and `integration`. The call is pinned to commit `200584d8864e515a8f4801851fdf0cf6ae72e523`, the first to carry the plugin inputs, because the newest tag, `v0.8.0`, predates them. The setup action's `integration` input now defaults to `'true'`, because the chain's PHPStan job calls the action without it and cannot run without the integration suite's dependencies.

**Why.** One CI definition serves every repository, so a plugin made from the template no longer starts on a copy that drifts. The integration matrix needs a MySQL service and a WordPress download that the chain does not carry, so it stays beside the call.

**Rejected.** Moving `integration` into the chain. Keeping the template's own copy of the checks. Passing `integration: 'true'` through the chain, which has no such input.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/19

## 2026-11-12 The template's `checks` call runs all three operating systems and mutation testing (#30)

**Decision.** The `checks` call drops `linux-only: true` and `mutate: false`, so the chain runs its Linux, Windows and macOS legs and its mutation job. The pin moves from commit `200584d8864e515a8f4801851fdf0cf6ae72e523` to the tag `v0.10.1`, which carries the plugin inputs. The other inputs are unchanged. This supersedes the `linux-only`, `mutate` and pin parts of the entry of 2026-11-08 (#19).

**Why.** The check in `UAMS-Web/uams-ci-workflows#39` reads the template's CI run at each new release and needs every job the chain defines to have run. A tag is also a pin that a newer-chain change can move deliberately, where a bare commit cannot be told from an arbitrary one.

**Rejected.** Keeping Linux only, which leaves the Windows and macOS legs unexercised by the one repository every plugin starts from. Keeping the bare commit, now that a tag carries the inputs.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/30

## 2026-11-14 The template checks each chain release's runner legs with `legs` (#32)

**Decision.** `ci.yml` gains a `legs` job that calls `UAMS-Web/uams-ci-workflows/.github/workflows/runner-legs.yml` with `needs: [checks]`, `if: always()` and read permissions on contents, actions and checks. Both pins, the `checks` call and `legs`, move to the tag `v0.11.1`, the first to carry a working `runner-legs.yml` (`v0.11.0` carries it but reads an empty `github.job_workflow_sha`, `UAMS-Web/uams-ci-workflows#49`), and must name the same commit. `CI` needs `checks`, `legs` and `integration`.

**Why.** Since #30 the `checks` call runs every job classified for three runners on all three, so its run on the bump to each new tag is the proof that the release runs each job where its classification says. That proof needs a job that reads the run and fails on a missing leg (`UAMS-Web/uams-ci-workflows#39`). `if: always()` makes it read a run whose chain failed, because a job skipped by a failed dependency is a missing leg.

**Rejected.** Pinning `legs` to a different tag than `checks`, which the check rejects because the classification it reads would not be the one that ran. Leaving `legs` out of the `needs:` of `CI`, which would let a failed leg check merge.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/32

## 2026-11-18 The spell check runs from a root `package.json` (#42)

**Decision.** The template checks its spelling with cspell through the shared `spell-check` skill's setup: `cspell.json` and `project-words.txt` at the root, `scripts/spell.mjs`, a root `package.json` whose only development dependency is `cspell` (pinned to `10.4.0`), a committed `package-lock.json`, and a `spell` job in `ci.yml` that runs `npm ci` and `npm run spell` and is in the `needs:` of `CI`. Dependabot watches the npm ecosystem. The project owner chose this route on 2026-11-18.

**Why.** The `american-english-prose` rule and the pull-request workflow assume a spell check, and the template had none. The skill's route makes the local run and the Actions job the same command. The download keep-list already leaves `package.json`, the lock file and `scripts/` out of the plugin download.

**Rejected.** Running a pinned `npx cspell` with no `package.json`, which adds nothing to the dependencies but departs from the shared skill and leaves Dependabot nothing to update. Leaving the template without a spell check.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/42

## 2026-12-02 The template defines `composer mutate`, and mutation testing stays on (#73)

**Decision.** `composer.json` gains a `mutate` script, `pest --mutate --path=includes`, which the chain's `mutate` job calls as `composer mutate -- --min=100` on a full pass and with `--path=<changed files>` on a pull request or push. A later `--path` replaces the script's own, so a changed-file run mutates only those files. The one mutant the Unit suite cannot reach, the file-scope `defined('ABSPATH') || exit;` guard in `includes/autoload.php`, which runs once in the Unit bootstrap before coverage starts, carries a `@pest-mutate-ignore` annotation with its reason. `mutate: false` is not restored.

**Why.** The entry of 2026-11-12 (#30) turned mutation testing on but the template had no `mutate` script, so the job failed with `Command "mutate" is not defined.` on any run that mutated a file, and a pull request that changed plugin PHP would have failed. A plugin made from the template inherits the script and the annotation convention instead of finding the gap on its first PHP change.

**Rejected.** Turning the job off with `mutate: false`, which removes mutation testing from the one repository every plugin starts from. Naming each Unit test file in the script: a run over `includes` already maps each mutant to the tests that cover it.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/73

## 2026-12-03 The template's `ci.yml` reads `RUN_REMOTE_CI` (#80)

**Decision.** In a private repository, `checks`, `legs`, `integration` and `spell` run only while the organization variable `RUN_REMOTE_CI` is `true`; otherwise they are skipped and `CI` succeeds after printing that no chain ran. A public repository, which does not receive the variable, runs them on every pull request. The condition is `!github.event.repository.private || vars.RUN_REMOTE_CI == 'true'`. A private repository does not require `CI` while the variable is off. This changes the switch the entry of 2026-10-30 (#1) records for a private plugin: the workflow stays, where the wiki page had said to delete it. It also adds the one exception to the rule in the entry of 2026-11-02 (#9) that `CI` fails unless every needed job succeeded.

**Why.** A private repository made from the template ran the whole chain on every push and pull request although the organization variable was off. The project owner chose to have the template read the variable (`UAMS-Web/uams-claude-skills#1016`).

**Rejected.** Testing `vars.RUN_REMOTE_CI == 'true'` alone, which skips the chain in a public repository, where the variable is absent. Testing `!= 'false'` as the pull-request-body workflow does, which runs the chain in a private repository the variable was never shared with. Deleting or disabling `ci.yml` by hand in each private repository.

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/80

## 2026-12-06 Two `arch()` rules over `includes/` (#90)

**Decision.** `tests/Unit/ArchTest.php` adds two Pest architecture rules over the shipped code: no `die`, `eval`, `var_dump`, `print_r`, `dd` or `dump` call, and `declare(strict_types=1)` in every class file under `UAMSWeb\PluginTemplate`. `composer.json` maps that namespace to `includes/` under `autoload-dev`, which the rules need. No rule on WordPress-free namespaces or on `final` classes is adopted.

**Why.** Both rules pass today and each fails on a planted violation in `includes/Plugin.php` (a `var_dump(1)`, an `eval("1;")`, a removed `declare(strict_types=1);`). `exit` is not banned: `defined('ABSPATH') || exit;` is the standard WordPress guard in shipped files. Without the `autoload-dev` line the rules pass over no code, which a first run showed: a planted `var_dump` and a non-final class both left the suite green until `includes/` was mapped. Pest 5.3.7 and `pest-plugin-arch` 5.0.0 (`composer.lock`) support every expectation used.

**Rejected.** A rule keeping a namespace free of WordPress functions: every class here (`Plugin`, `Settings`) is WordPress glue by design, so there is nothing to protect. `toBeFinal`: both classes are already final, but a template author may reasonably want an extendable class. The chained form `arch('name')->expect(...)`: PHPStan reports `method.notFound` on it; the closure form with a statement body passes PHPStan and counts its assertions (a returned arrow function reported the test as risky).

**Companion.** https://github.com/UAMS-Web/wordpress-plugin-template/issues/90

## 2026-12-11 The Infographic block, v1, built from the spec (#2)

**Decision.** The repository is the UAMSWP Infographic plugin, made from this template and built to `docs/SPEC.md`. Details the spec left open were settled this way: a tile with no value is dropped with a warning, like one with no label; a block with no heading renders no heading and leaves its `section` unlabeled; on the front end a block missing its source or date prints whichever part it has, and nothing when it has neither; the intro and tile details are cleaned by `InlineHtml` before the template's `wp_kses()`; values format with at most two decimal places; a percent over 100 draws a full-width bar. The editor's choices and limits come from PHP.

**Why.** Each keeps the model honest or the page readable: a label with no number reads as broken; `aria-labelledby` pointing at nothing is worse than no label; saving is locked without a source or date, so the front-end fallback only shows for content saved some other way; cleaning in pure PHP lets the Unit suite check the allowed markup without WordPress, and `wp_kses()` still guards the output; limits defined once cannot drift between PHP and the editor.

**Rejected.** A fallback heading such as "By the numbers" for a block with no heading: it would label the section with words the editor did not choose. Printing "Source not given" on the front end: open question 2's warn-only fallback, not its default. Keeping a separate list of limits in the editor script: two copies drift.

**Companion.** https://github.com/UAMS-Web/uamswp-infographic/issues/2

## 2026-12-11 `InlineHtml` reads markup with its own tokenizer, not libxml (#2)

**Decision.** `InlineHtml` splits the intro and tile details into comments, tags and text with one regular expression and keeps a stack of open elements: a closing tag closes the nearest open element of its name and everything opened inside it (taken off the stack first and visited once each, so no loop depends on the stack shrinking), a closing tag with nothing to close is ignored, and whatever is still open at the end is closed there. The output rules are unchanged: `strong`, `em` and `a` with an allowed `href` are kept, `script`, `style`, `template`, `noscript`, `iframe` and `object` are dropped with their content, everything else is unwrapped, and text is decoded and escaped again.

**Why.** The first CI run on #5 failed on macOS: under PHP 8.4 there, `DOMDocument::loadHTML()` dropped all text after a bare `<`, so "5 < 6" rendered as "5". The same input rendered correctly under PHP 8.3 on Linux, so the result depended on the libxml2 build. The 33 a11y fixture pages render byte for byte the same with the tokenizer as with the libxml version.

**Rejected.** Escaping a bare `<` before handing the fragment to libxml. That fixed the one input CI found, but kept the output tied to a parser that differs between builds in ways the suite cannot list. It also left about 20 mutants that could not be killed, in libxml's flags and error handling.

## 2026-12-11 The accessibility tools are development dependencies (#7)

**Decision.** `axe-core` 4.14.1 and `playwright-core` 1.66.1 (1.66.0 until 2026-12-27) are exact `devDependencies` in `package.json`, and npm scripts run the checks: `npm run test:a11y` renders the fixtures to `build/a11y` and checks them, `a11y:render` and `a11y:check` run the two steps on their own (so the theme stylesheet can be passed to the render), and `a11y:editor` runs the keyboard-only editor pass. Approved on 2026-12-11, and `playwright-core` 1.66.1 on 2026-12-27.

**Why.** Every run installed both tools with `npm install --no-save` at versions written only in comments and the README, so nothing tied a result to a version and every `npm ci` removed them again. With both in the lock, `npm ci` installs the same versions for every run.

**Rejected.** A CI job that installs the tools when it runs: it keeps `package.json` smaller, but it needs the UAMS 2020 theme stylesheet from outside this repository, and leaves local runs installing by hand. A CI job can still be added later on top of these dependencies. Leaving the scripts as manual runs with `--no-save` installs kept the problem this entry fixes.


## 2026-12-11 The wiki publishes on each release, after a check (#9)

**Decision.** `publish-wiki.yml` runs when a release is published, and by hand. Before it publishes, the `github-wiki` skill's `check-wiki-current.mjs` runs with `--require-release` and the release's tag, so a footer naming an older release, or one no release carries, fails the run and leaves the published wiki as it was. The wiki keeps the skill's groups (Getting started, Guides for editors, Guides for developers, Reference, Troubleshooting, Project), gains a Block settings reference page and editor entries in Troubleshooting, and the README gains Requirements and Installation sections.

**Why.** Publishing on a release keeps the wiki describing what sites install rather than unreleased work on `main`. A run by hand only, as the template shipped it, depends on someone remembering it after every release. The check catches a footer left on the previous release before it goes live, which the shared `cutting-releases` rule warns about. The reference page lists every block attribute in one place, which the walkthrough could not without becoming a reference itself.

**Rejected.** Publishing on every push to `main`: it would show editors settings that no site has yet. Keeping the template's manual-only trigger: it leaves the wiki behind the release whenever the step is forgotten. Putting the settings reference in the README: the skill keeps long-form reference in the wiki and the README to overview and getting started.

**Companion.** https://github.com/UAMS-Web/uamswp-infographic/issues/9

## 2026-12-16 The integration suite also runs at the floor, WordPress 6.8 on PHP 8.2 (#44)

**Decision.** `integration` gains a third leg, `Integration (floor)`: WordPress 6.8 on PHP 8.2, single site, as the template has it (`UAMS-Web/wordpress-plugin-template#116`). `tests/Integration/composer.json` resolves against PHP 8.2, which takes one of its packages back a version. The leg does not install the root Composer setup, whose tools need PHP 8.4. `block.json` now declares the `anchor` attribute.

**Why.** Static analysis against 6.8 stubs and a PHP 8.2 syntax check run no code. The suite's first run at the floor failed: WordPress adds the `anchor` attribute for a block's anchor support only since 7.0. On 6.8 the editor read the anchor from saved HTML, which a dynamic block has none of, so it was lost on save and the preview answered with an error. A declared attribute is saved with the block on every version.

**Rejected.** Raising the floor to 7.0, which would leave out a site still on 6.8. Skipping the anchor assertion at the floor, which would hide the defect.

**Companion.** https://github.com/UAMS-Web/uamswp-infographic/issues/44

## 2026-12-16 A value under 0.01 shows its first two digits (#34)

**Decision.** `NumberFormat` writes at most two decimal places, as before, except for a value above zero and under 0.01, which shows its first two digits: 0.004 is "0.004", 0.00456 is "0.0046". It applies to numbers, percentages and dollars, and stops at ten decimal places. This changes the two-decimal-place rule in the entry of 2026-12-11 (#2).

**Why.** At two decimal places 0.004% read as "0%", which states that there is none, and 0.005% read as "0.01%", twice the value.

**Rejected.** "Less than 0.01%", which hides a number the editor has and typed. One digit in place of two, which shows 0.0015 as "0.002". More decimal places for every value, which changes numbers that already read well.

**Companion.** https://github.com/UAMS-Web/uamswp-infographic/issues/34

## 2026-12-16 Tiles in set rows, never one alone, and a link under the numbers (#47)

**Decision.** In a block wide enough, 2, 3 or 4 tiles share one row, 5 go 3 and 2, 6 go 3 and 3, 7 go 4 and 3, and 8 go 4 and 4, with a shorter last row centered. One tile alone holds the save in the editor, as a missing source does; the page still shows it if it is saved another way. The intro is centered like the theme's module descriptions. An optional button, with a line of text above it, sits under the source line and looks like the link under the theme's Stacked block.

**Why.** The rows and the link come from a design review of the block. Letting the browser fit as many tiles as it could left 5 tiles as 4 and 1. The button's extra words for screen readers follow its visible text instead of replacing it, as Stacked's `aria-label` does, so a speech input user can say what is on the button (WCAG 2.5.3).

**Rejected.** Dropping a single tile from the page: it would hide a number an editor typed. Four tiles to a row at Content width (630px): each would be about 140px wide, too narrow for a value such as "$2.7 million". A button that opens a new tab: the block's source link does not.

**Companion.** https://github.com/UAMS-Web/uamswp-infographic/issues/47

## 2026-12-16 The accessibility checks run on every pull request (#45)

**Decision.** `ci.yml` gains two plain jobs that `CI` needs: `a11y-pages` runs `npm run test:a11y`, and `a11y-editor` runs `npm run a11y:editor` on a WordPress Playground site that `npm run a11y:site` starts. `tests/a11y/blueprint.json` pins that site to WordPress 7.0.8 on PHP 8.4, what most sites run, and it runs with one worker. This supersedes the part of the 2026-12-11 entry (#7) that left both checks as manual runs.

**Why.** The plugin exists to be accessible, and nothing failed when a change broke that. The 2026-12-11 entry declined a job because it needed the UAMS 2020 theme stylesheet; `test:a11y` renders with the block's own stylesheet, so it does not. The editor check joins it because it covers what the page check cannot: labels, focus, spoken messages and the save lock.

**Rejected.** Leaving `a11y:editor` manual. Pinning the version with the `--wp` flag: with a blueprint that names no version, Playground 3.1.64 prints the flag's version and serves the newest. Its default of six workers: the site answers before all of them are ready, and the editor check failed on 6 of 8 new sites, against 0 of 8 with one worker.

**Companion.** https://github.com/UAMS-Web/uamswp-infographic/issues/45

## 2026-12-16 The shared chain runs on Linux only (#43)

**Decision.** `ci.yml` drops `linux-only: false` and the `legs` job, so the chain runs every job on `ubuntu-latest`, its default. This is the template's rule for each plugin made from it (`UAMS-Web/wordpress-plugin-template#117`), and it ends what this repository copied from the template's #30 and #32 entries.

**Why.** The three runners prove each release of the shared chain, and the template does that for every repository. Here they only made a pull request wait: macOS jobs were the last to leave the queue on #39 and #41.

**Rejected.** Keeping the macOS Pest job for what it once found. On 2026-12-11 it caught `InlineHtml` dropping text after a bare `<`, because of the libxml2 build there. `InlineHtml` has had its own tokenizer since, so its result no longer depends on that library. What is given up: a fault that only another operating system shows now reaches `main` unseen.

**Companion.** https://github.com/UAMS-Web/uamswp-infographic/issues/43

## 2026-12-16 A tile or chart can carry its own source and date (#54)

**Decision.** Each tile and chart has optional `sourceText`, `sourceUrl` and `asOf` keys, the same names as the block's. An item with none uses the block's line. One with only a date prints the block's source with its date. One with a source prints its own, and the editor holds the save until it has a date. The item's line prints directly under it, and the block's line then starts "Unless noted, source:", or is left out when every item has its own. The block's source and date are required only while an item uses them.

**Why.** One block can hold numbers from several offices or years, and one line for all of them states a wrong source or date for some. The block's date is never paired with an item's own source, not even when a page is saved another way, because nothing says that date is true of those numbers. Printing under the item keeps a number and its source together on a phone and in reading order.

**Rejected.** Requiring a source on every item, which makes editors repeat one that covers them all. Numbered notes at the bottom, which readers would have to match to their numbers. A source for each chart row: rows drawn on one scale should come from one place.

**Companion.** https://github.com/UAMS-Web/uamswp-infographic/issues/54

## 2026-12-27 The unit tests run on Linux, Windows and macOS again (UAMS-Web/uams-claude-skills#1387)

**Decision.** `ci.yml` sets `linux-only: false`, so the shared chain runs the unit tests on Linux, Windows and macOS. The `legs` job does not come back. This supersedes the entry of 2026-12-16 (#43). Decided by Josh for every public plugin.

**Why.** Every public plugin follows one rule for each kind of job. The plugins are developed on Windows and macOS, and a fault that only one of them shows reached `main` unseen under the earlier entry.

**Rejected.** Linux only, which leaves that gap. A choice for each plugin, which has to be explained and checked in every repository.

**Companion.** https://github.com/UAMS-Web/uams-claude-skills/issues/1387
