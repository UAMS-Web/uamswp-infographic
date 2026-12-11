# Build status

The running record the spec's handoff brief asks for: the phase, what passed, what is next and what is blocked. Newest phase last.

## Where things stand

- **Issue:** #2, on the branch `2-infographic-block`.
- **Phase:** 0, scaffold.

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
