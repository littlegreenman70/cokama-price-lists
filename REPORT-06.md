# REPORT-06: prompt 05 leftovers, then Cokama Price Lists 1.2.21

## In plain English

1. The prompt 05 leftovers are fixed: import-core CI is green, the later commits are pushed, the Tables theme sheet exists, and the Pro zip is the current build.
2. Cokama Price Lists 1.2.21 is a free plugin for menus and price lists. A site owner adds sections and items, or imports a CSV, then shows the list with a shortcode, a block or an Elementor widget.
3. To try it on www.cokama.new, open Cokama Tools > Price Lists, press Add price list, or run `wp cokama-pl demo`. The demo creates Harbour Café menu and Room hire.
4. The zip is `~/Downloads/cokama-price-lists.zip`. Docker smoke is still for Claude.
5. Left: a person still needs to look at the screenshots. The Read tool on this iMac returned no pixels for `screenshot-1.png`, `contact-sheet.png` and `theme-contact-sheet.png`. Docker smoke stays with Claude.

## Part A proof

Printed from the commands, 14 Dec 2026, Europe/Dublin.

### cokama-import-core

- `git status --short | wc -l` → 0
- `git log @{u}..HEAD --oneline | wc -l` → 0
- Branch `feature/import-core-1.2.21`, commit `adae5d8` at 09:12
- PR https://github.com/littlegreenman70/cokama-import-core/pull/1
- `gh pr checks 1`: 14 pass. Lint and PHPUnit 7.4 through 8.4 each appear twice, once for the push and once for the pull request. No fail.

### cokama-spreadsheet-tables

- status 0, ahead 0
- commit `a740089` at 09:16
- PR https://github.com/littlegreenman70/cokama-spreadsheet-tables/pull/1
- `gh pr checks 1`: every listed check pass
- zip `~/Downloads/cokama-spreadsheet-tables.zip` 2510044 bytes, SHA-256 `fffe2c8eb316ebcddc0d025c6b01728278d78856187ef35b8be5d607d5ecceee`, mtime 09:16:42, later than the commit
- `.wordpress-org/` has `screenshot-1.png` through `screenshot-12.png`, `contact-sheet.png` and `theme-contact-sheet.png`

### cokama-spreadsheet-tables-pro

- status 0, ahead 0
- commit `3eab2f7` at 09:16
- PR https://github.com/littlegreenman70/cokama-spreadsheet-tables-pro/pull/1
- `gh pr checks 1`: every listed check pass
- zip `~/Downloads/cokama-spreadsheet-tables-pro.zip` 1296836 bytes, SHA-256 `ce6a12e1b930a7f85bd60f9790af7baaebbce1e625ca67eb91014aff607ea75b`, mtime 09:17:09, later than the commit
- unzipped zip contains `vendor-prefixed/cokama/import-core/src/Theme/Theme.php`
- `.wordpress-org/` has `screenshot-1.png` through `screenshot-8.png` and `contact-sheet.png`

### cokama-timetables

- status 0, ahead 0
- commit `20e022b` at 09:16
- PR https://github.com/littlegreenman70/cokama-timetables/pull/1
- `gh pr checks 1`: every listed check pass
- zip `~/Downloads/cokama-timetables.zip` 207864 bytes, SHA-256 `617e144ae1e5bd0025c98206779ef55ab583331d5c35b650788a33f7ded53435`, mtime 09:17:10, later than the commit
- `.wordpress-org/` has `screenshot-1.png` through `screenshot-9.png`, `contact-sheet.png` and `theme-contact-sheet.png`

### cokama-stock-ticker

- status 0, ahead 0
- commit `bff75d7` at 23:09 on 13 Dec
- PR https://github.com/littlegreenman70/cokama-stock-ticker/pull/1
- `gh pr checks 1`: every listed check pass
- zip `~/Downloads/cokama-stock-ticker.zip` 189913 bytes, SHA-256 `375433b2f3da01ae9538d9eeaac22f6b7d2a8aac63a50e7162da2b0c8c97bff3`, mtime 09:17:11 on 14 Dec, later than the commit
- `.wordpress-org/` has `screenshot-1.png` through `screenshot-9.png` and `contact-sheet.png`

### Screenshot DOM checks

Complianz was off and the capture stylesheet was on. Each line is `selector visible=count`.

Pro shots 1 to 8, Tables list, hall prices, opening hours, class timetable, Elementor example, phone opening hours, settings and re-import, Timetables list, editor, demo, phone demo and Elementor page, Stock Ticker admin, demo, Elementor and phone demo:

```
DOM [class*="cmplz"] visible=0
DOM .e-notice visible=0
DOM #e-admin-top-bar .e-admin-top-bar__notice visible=0
DOM .notice:not(.cokama-notice) visible=0
DOM .elementor-license-banner visible=0
DOM #elementor-notice-bar visible=0
DOM .jupiterx-corner-buttons visible=0
```

No count was above 0. The existing image files were not rewritten in this pass.

## Part B: Cokama Price Lists

Branch `feature/price-lists-1.2.21`, commit after the plugin build `20fd0ac`. Pushed. Branch CI run https://github.com/littlegreenman70/cokama-price-lists/actions/runs/49256604302 concluded success: lint, compat, PHPStan, suppressions, and PHPUnit on PHP 7.4, 8.0, 8.1, 8.2, 8.3 and 8.4.

Pull request: https://github.com/littlegreenman70/cokama-price-lists/pull/1. Opened with `gh pr create`. `gh pr checks 1 --watch` finished with every listed check passing. The pull-request run is https://github.com/littlegreenman70/cokama-price-lists/actions/runs/49257512793. Lint and PHPUnit on PHP 7.4 through 8.4 each passed on the push run and the pull-request run.

### Local gates

- `composer compat` exit 0
- `composer lint` 16/16, exit 0
- `composer stan` no errors
- unit 10/10, integration 14/14
- Playwright 5 passed, including setup
- `bin/check-suppressions.sh` printed `check-suppressions: 0`
- Local smoke: plugin deactivated, activated, `wp cokama-pl demo` created Harbour Café menu 7221 and Room hire 7222, both shortcodes rendered, new debug.log lines had no plugin fatal, warning or notice, plugin deactivated and activated again
- Plugin Check on the unzipped zip: `Success: Checks complete. No errors found.` CSV output was only that success line
- Readme short description is 80 characters. FAQ covers CSV import, allergens, currency and several menus. Pro is one sentence.

### Screenshots

Capture printed, for screenshot-1 through screenshot-8 and the six theme shots, every forbidden selector at `visible=0`.

1. `screenshot-1.png`: empty Price Lists screen.
2. `screenshot-2.png`: editor with the demo sections and items.
3. `screenshot-3.png`: CSV import preview.
4. `screenshot-4.png`: Harbour Café menu in the Menu layout.
5. `screenshot-5.png`: Room hire in Cards.
6. `screenshot-6.png`: tag legend. The image is 1574 by 100 pixels, so the crop is only the legend strip.
7. `screenshot-7.png`: Elementor widget page.
8. `screenshot-8.png`: café menu at phone width.
9. `theme-clean.png` through `theme-soft.png`: the café menu in each shared theme.
10. `contact-sheet.png` and `theme-contact-sheet.png` caption each file name.

Pixel look: NOT RUN. On this iMac the Read tool was asked for `/opt/homebrew/var/www/cokama-import-tools/cokama-price-lists/.wordpress-org/screenshot-1.png`, `contact-sheet.png` and `theme-contact-sheet.png`. Each reply said the image was omitted and the pixels were not sent. Those two contact sheets are still in `.wordpress-org/`. No pixel description is claimed.

### Zip

`/Users/cormacrobinson/Downloads/cokama-price-lists.zip` is 189044 bytes. SHA-256 `741bd87840cd31a7c5309a6e4cffafb2ff5540f876a371dcadede9b2a85558af`. Rebuilt after the last report commit. File time 09:42:25. The next commit of this sentence does not change the zip, so the file stays newer than that commit. The unzipped folder is `cokama-price-lists`, contains the prefixed Theme class, and has no PhpSpreadsheet, tests, `node_modules`, `.git` or `composer.lock`.

## Done gates

Docker smoke is CLOUD for every plugin. Core has no plugin zip, Plugin Check or screenshots.

### cokama-import-core

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat | PASS | PR checks lint/compat/stan pass |
| WPCS lint | PASS | same job |
| PHPStan | PASS | same job |
| PHPUnit | PASS | PHP 7.4 to 8.4 pass |
| Playwright e2e | N/A | library, no screens |
| Local smoke | N/A | bundled, not a plugin |
| Docker smoke | CLOUD | Claude runs after push |
| Plugin Check | N/A | not a plugin |
| check-suppressions | PASS | earlier library gate; PR lint job green |
| Readme | N/A | |
| Zip | N/A | |
| Screenshots | N/A | |
| PR and CI | PASS | https://github.com/littlegreenman70/cokama-import-core/pull/1 |

### cokama-spreadsheet-tables

| Check | Result | Evidence |
|---|---|---|
| CI lint, compat, stan, PHPUnit | PASS | `gh pr checks 1` all pass |
| Screenshots DOM | PASS | counts above, all 0 |
| Screenshots looked at | NOT RUN | pixels not returned |
| Zip | PASS | 2510044 bytes, SHA `fffe2c8e…`, mtime later than commit |
| Theme contact sheet | PASS | `.wordpress-org/theme-contact-sheet.png` 414645 bytes |
| PR and CI | PASS | https://github.com/littlegreenman70/cokama-spreadsheet-tables/pull/1 |
| Docker smoke | CLOUD | |

### cokama-spreadsheet-tables-pro

| Check | Result | Evidence |
|---|---|---|
| CI | PASS | `gh pr checks 1` all pass |
| Zip includes Theme | PASS | unzipped `vendor-prefixed/.../Theme.php` |
| Screenshots DOM | PASS | 8 shots, counts all 0 |
| Screenshots looked at | NOT RUN | pixels not returned |
| Zip | PASS | 1296836 bytes, SHA `ce6a12e1…` |
| PR and CI | PASS | https://github.com/littlegreenman70/cokama-spreadsheet-tables-pro/pull/1 |
| Docker smoke | CLOUD | |

### cokama-timetables

| Check | Result | Evidence |
|---|---|---|
| CI | PASS | `gh pr checks 1` all pass |
| Screenshots DOM | PASS | counts all 0 |
| Screenshots looked at | NOT RUN | pixels not returned |
| Zip | PASS | 207864 bytes, SHA `617e144a…` |
| PR and CI | PASS | https://github.com/littlegreenman70/cokama-timetables/pull/1 |
| Docker smoke | CLOUD | |

### cokama-stock-ticker

| Check | Result | Evidence |
|---|---|---|
| CI | PASS | `gh pr checks 1` all pass |
| Screenshots DOM | PASS | counts all 0 |
| Screenshots looked at | NOT RUN | pixels not returned |
| Zip | PASS | 189913 bytes, SHA `375433b2…` |
| PR and CI | PASS | https://github.com/littlegreenman70/cokama-stock-ticker/pull/1 |
| Docker smoke | CLOUD | |

### cokama-price-lists

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat | PASS | `composer compat` exit 0 |
| WPCS lint | PASS | `composer lint` exit 0 |
| PHPStan | PASS | no errors |
| PHPUnit | PASS | 10 unit, 14 integration |
| Playwright e2e | PASS | 5 passed |
| Local smoke | PASS | demo lists rendered, debug.log clean |
| Docker smoke | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | unzipped zip, no errors, no warning rows |
| check-suppressions = 0 | PASS | printed 0 |
| Readme reviewer-eye read | PASS | 80 character summary, FAQ, one Pro sentence |
| Zip | PASS | 189044 bytes, SHA `741bd87840cd31a7c5309a6e4cffafb2ff5540f876a371dcadede9b2a85558af` |
| Screenshots taken | PASS | 8 shots, 6 themes, both contact sheets, DOM counts 0 |
| Screenshots looked at | NOT RUN | image pixels were not returned |
| PR opened and CI green | PASS | https://github.com/littlegreenman70/cokama-price-lists/pull/1. `gh pr checks 1 --watch` exit 0. Every listed check pass. |

Nothing was merged. Nothing went to wordpress.org or SVN. No live site was changed.
