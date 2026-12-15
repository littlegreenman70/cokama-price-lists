# Progress: Cokama Price Lists

## 1.2.21

- Done: repository, branch `feature/price-lists-1.2.21`, house rules copied.
- Done: lists, editor, CSV import, shortcode, block, Elementor widget, demo command.
- Done: lint, PHP 7.4 compat, PHPStan, unit and integration tests, Playwright, local smoke, screenshots and contact sheets.
- Done: zip, Plugin Check, REPORT-06.md, branch push and green branch CI.
- Done: pull request https://github.com/littlegreenman70/cokama-price-lists/pull/1, and `gh pr checks 1 --watch` all pass.
- Left: screenshot pixels were not seen. Docker smoke is CLOUD.
## Prompt 07

- Done: all six themes have distinct computed styles (Minimal, Striped, Bold, Dark, Soft cards each differ from Clean in at least two aspects).
- Done: allergens show visible `Allergens: 2, 7`, numeric sorted key in columns; cards layout puts name above prices with `·` separator and equal heights.
- Done: screenshots 2 (1280x900 editor), 6 (menu bottom with legend and allergen key), 7 (Elementor editor with selected widget) retaken clean; contact sheets rebuilt.
- Done: smoke script fixes, Composer loader prefix and build namespace check; REPORT-07.md written.

## Prompt 08

- Done: Elementor editor preview loads front-end CSS and passes computed-style check; shot 7 retaken.
- Done: allergen key reads 2, 5, 7 top-to-bottom with the full key in shot 6; cards layout is 2-column with no price wrapping; all theme shots and Elementor/screenshot captures retaken clean.
- Done: `.wordpress-org/` assets built by `bin/build-assets.sh` with assertions; assets contact sheet built; readme review and wordpress.org name check complete.
- Done: local `/tools/` product pages, overview cards and `/tools/all-access/` added on www.cokama.new; Accessibility Checker 0 problems on all pages; desktop and phone screenshots plus launch contact sheet saved.
- Done: `launch/LAUNCH-CHECKLIST.md` and `REPORT-08.md` written; zip rebuilt and verified. Docker smoke remains the cloud step.

## Prompt 11

- Done: added generic extension hooks for the Pro add-on (item editor fields, item data filter, import accept/size/preview, shortcode defaults, rendered HTML data argument) and documented them in `docs/hooks.md`.
- Done: free plugin keeps no offers, supplier feed or print code. WPCS, PHP 7.4 compat, PHPStan and PHPUnit pass; zip rebuilt and freshness check PASS.

## Prompt 14

- Done: translatable PHP/JS strings, POT with bundled core strings, five draft locales `.po`/`.mo`/`.json`, `bin/check-i18n.sh`, `bin/build-i18n.sh`, PHPUnit `TranslationTest`, Playwright `german.spec.js`, German capture steps `screenshot-9`/`screenshot-10`.
- Next for nightly review: run full checks and retake screenshots including German shots.
