# Conventions

Shared conventions for the UAMSWP Infographic plugin. Where the repository's own `AGENTS.md` or its synced rules say more, they win.

## Repository

- **Location:** `UAMS-Web/uamswp-infographic`, created from `UAMS-Web/wordpress-plugin-template`.
- **Reference implementation:** `UAMS-Web/uamswp-filtered-list`. Match its layout, test setup, CI, wiki structure and release flow unless this spec says otherwise.
- **Separation:** UAMS work only. No Had A Farm code, names or tickets.
- **Issues:** one per change, written with the `writing-issues` skill. Pull requests are written with `writing-pull-requests` and carry `Closes #N`.
- **Branches:** work in worktree slots, branch from `origin/main`, and never push to `main`.
- **Releases:** cut on the repository's cadence rule, and only when Brent authorizes them.

## Code

- **PHP:** floor 8.2 (plugin header `Requires PHP: 8.2`, `composer.json` `"php": ">=8.2"`). Every construct must parse on 8.2. Strict types, full type hints, readonly value objects for the model.
- **WordPress:** `Requires at least: 6.8`.
- **Namespace:** `UAMSWeb\Infographic`. Text domain: `uamswp-infographic`.
- **Blocks:** `block.json` with apiVersion 3, rendered dynamically in PHP. The editor script uses the `wp` globals and `createElement`, with no JSX and no build step, because the plugin deploys from a branch.
- **Logic:** pure services hold the logic (sanitizing, formatting, scaling) with no WordPress calls, so Pest unit tests cover them without WordPress loaded. WordPress calls stay in `Plugin.php`, `Renderer.php` and the template.
- **Tooling:** Pest for unit tests, plus the WordPress PHPUnit suite for integration. Pint with the `laravel` preset, PHPStan with the WordPress extension, Rector, PHPCS and cspell, all as the template sets them up.
- **Download:** `.gitattributes` uses a keep-list, so a GitHub download holds only what the plugin runs. The download archive check runs in CI.

## Writing

- **Punctuation:** no em dashes (U+2014) anywhere: code, comments, docs, UI copy, issues, pull requests or commits. Use a colon, a comma, parentheses or a second sentence.
- **Emoji:** none in any durable record.
- **Spelling:** American English, with Merriam-Webster's first-listed spelling.
- **Visitor-facing copy** follows AP style: dates ("Dec. 11, 2026"), numbers, and `%` with numerals.
- **Voice:** issues, pull requests, comments and commits use an impersonal voice, with no "I" or "you". Docs and the wiki may address the reader as "you".

## Accessibility

- **Standard:** WCAG 2.1 AA for every front-end output and every editor control. The spec's accessibility contract is part of the acceptance criteria, not a later pass.
- **Automated checks** must be shown able to fail (a planted violation) before a clean result counts.
- **Release:** before a release, test by hand with NVDA or JAWS and VoiceOver, and at 200% and 400% zoom, on the UAMS 2020 theme.
