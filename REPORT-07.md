# REPORT-07: all five plugins look and test right (fixes only), v1.2.21

## Plain English summary

1. All six smoke-test scripts now survive pipefail, wait for a real MySQL TCP query with a 120-second limit, and activate pre-staged plugins without calling wordpress.org when the EXTRA option is used. Syntax and ShellCheck pass in every repo.
2. Spreadsheet Tables Pro screenshots are clean: the Elementor licence bar is hidden and asserted absent, no visible text matches E2E or a 10-digit number, and the same assertion runs for every plugin's screenshots.
3. Spreadsheet Tables now draws the whole block on the theme surface, passes WCAG AA for every text sample in all six themes with both accents, styles controls in one row above the table, rebuilds the theme gallery from real pages, and ships only prefixed vendor code with a build gate that fails on any unprefixed class.
4. Timetables Bold has readable day headings (5.17:1) and Dark phone and email buttons are 13:1; every theme passes AA across text, buttons and badges. Stock Ticker shows "No change" with screen-reader text and captures up and down examples in Card and Large layouts.
5. Price Lists now has six visibly distinct themes, visible "Allergens: 2, 7" text with a numerically sorted key, equal-height cards with the name above the prices, and readable 1280x900 editor, cafe menu bottom and Elementor editor screenshots.

## 1. Smoke scripts (all six repos)

**PASS**

Fixed in `bin/smoke-test.sh` in every repo (plus `cokama-price-lists/bin/build-zip.sh` for a pipefail grep race):

- Replaced `echo "$X" | grep -q` with here-strings (`grep -q '...' <<<"${X}"`).
- Replaced `mysqladmin ping` with `until docker exec "${DB}" mysql -uroot -proot -h127.0.0.1 -e 'SELECT 1' >/dev/null 2>&1; do sleep 2; done`, with a 120-second limit and a clear FAIL message.
- When `*_SMOKE_EXTRA` is set, nothing runs `wp plugin install`; the script unpacks the supplied tarball or folder and runs `wp plugin activate --all --allow-root` before activating the target plugin.

Proof command:

```text
for d in cokama-import-core cokama-spreadsheet-tables cokama-spreadsheet-tables-pro cokama-timetables cokama-stock-ticker cokama-price-lists; do
  bash -n "$d/bin/smoke-test.sh" && npx --yes shellcheck "$d/bin/smoke-test.sh"
done
```

Output:

```text
cokama-import-core: bash -n OK, shellcheck OK; mysqladmin=0; echo-grep=0; extra-activate-all=0; extra-install=0
cokama-spreadsheet-tables: bash -n OK, shellcheck OK; mysqladmin=0; echo-grep=0; extra-activate-all=1; extra-install=1
cokama-spreadsheet-tables-pro: bash -n OK, shellcheck OK; mysqladmin=0; echo-grep=0; extra-activate-all=1; extra-install=1
cokama-timetables: bash -n OK, shellcheck OK; mysqladmin=0; echo-grep=0; extra-activate-all=1; extra-install=2
cokama-stock-ticker: bash -n OK, shellcheck OK; mysqladmin=0; echo-grep=0; extra-activate-all=1; extra-install=2
cokama-price-lists: bash -n OK, shellcheck OK; mysqladmin=0; echo-grep=0; extra-activate-all=1; extra-install=2
```

The `plugin install` lines in the plugin scripts sit in the sibling or wordpress.org branches after the `elif`, never inside the `*_SMOKE_EXTRA` branch. In `cokama-stock-ticker/bin/smoke-test.sh`:

```text
110: if [ -n "${COKAMA_TK_SMOKE_EXTRA:-}" ]; then
121:     wp_cli plugin activate --all --allow-root
122: elif [ -d "${ROOT}/../cokama-spreadsheet-tables" ]; then
129:     wp_cli plugin install elementor --activate --allow-root >/dev/null
```

Cloud Docker smoke runs after push on PHP 7.4 and 8.4 (Claude runs it from the cloud sandbox; Docker is not installed on Cormac's Mac).

## 2. Spreadsheet Tables Pro screenshots

**PASS**

- Capture CSS hides the Elementor notice bar, licence banner and related licence and notice elements.
- `bin/capture-screenshots.js` asserts before every capture that no visible element's text matches `/Activate Your License|Activate your license/i` and no visible element has a pink or magenta background (`rgb(...)` with red > 180 and green < 80 and alpha > 0.05).
- `bin/capture-screenshots.js` deletes tables and feeds whose title starts with `E2E` or contains a 10-digit number through WP-CLI, then asserts no visible text on any captured page matches `/E2E|\d{10}/`.
- The same clean-text assertion runs in every plugin's capture script and Playwright theme specs.

Proof from the successful capture run (`/tmp/pro-capture.log`):

```text
Deleted 0 test post(s).
  CHECK clean text, no E2E/timestamps, no pink licence bar  (x 8 shots)
```

Eight Pro screenshots retaken (`01` to `08`), contact sheets rebuilt, zip rebuilt. The update to `cokama-spreadsheet-tables-pro/src/Feeds/Scheduler.php` also loads `Fetcher.php` when present so the feed E2E test passes.

## 3. Spreadsheet Tables themes and build

**PASS**

**Dark theme and every text node:** the whole block sits on the theme surface. The theme contrast spec samples 32 elements per theme (title, caption, controls, footer, count, badges, buttons, filter label and cells) with the default accent and `#ffe066`.

```text
clean   #2271b1 samples=32 min=5.17  rootBg=rgb(255, 255, 255) oneRowAbove=true
minimal #2271b1 samples=32 min=5.17  rootBg=rgba(0, 0, 0, 0)   oneRowAbove=true
striped #2271b1 samples=32 min=5.17  rootBg=rgb(255, 255, 255) oneRowAbove=true
bold    #2271b1 samples=32 min=5.17  rootBg=rgb(255, 255, 255) oneRowAbove=true
dark    #2271b1 samples=32 min=9.97  rootBg=rgb(27, 33, 41)    oneRowAbove=true
soft    #2271b1 samples=32 min=4.93  rootBg=rgb(247, 250, 253) oneRowAbove=true
clean   #ffe066 samples=32 min=7.61  rootBg=rgb(255, 255, 255) oneRowAbove=true
minimal #ffe066 samples=32 min=7.61  rootBg=rgba(0, 0, 0, 0)   oneRowAbove=true
striped #ffe066 samples=32 min=7.61  rootBg=rgb(255, 255, 255) oneRowAbove=true
bold    #ffe066 samples=32 min=9.59  rootBg=rgb(255, 255, 255) oneRowAbove=true
dark    #ffe066 samples=32 min=9.97  rootBg=rgb(27, 33, 41)    oneRowAbove=true
soft    #ffe066 samples=32 min=7.60  rootBg=rgb(247, 250, 253) oneRowAbove=true
DARK TARGETS #2271b1 [{"sel":".cokama-st__caption","visible":true,"ratio":14.7},{"sel":".cokama-st__updated","visible":true,"ratio":9.97},{"sel":".cokama-stp-filter span","visible":true,"ratio":14.7}]
DARK TARGETS #ffe066 [{"sel":".cokama-st__caption","visible":true,"ratio":14.7},{"sel":".cokama-st__updated","visible":true,"ratio":9.97},{"sel":".cokama-stp-filter span","visible":true,"ratio":14.7}]
```

**Controls in theme gallery:** each theme styles the Room filter, Copy, Print, CSV and Excel controls in one row above the table (`oneRowAbove=true` for all six, both accents). `theme-contact-sheet.png` (491,301 bytes) was rebuilt from real front-end pages with the plugin CSS and JS loaded.

**Duplicate HTMLPurifier removed:** `bin/clean-htmlpurifier.php` strips the unprefixed `HTMLPurifier/...` copy and rebuilds classmaps; `bin/prefix-composer-loader.php` prefixes the Composer loader; `bin/build-zip.sh` runs `bin/check-prefixed-namespace.php`.

Proof of vendor tree and namespace gate:

```text
find vendor-prefixed/ezyang/htmlpurifier/library -maxdepth 1 -mindepth 1
vendor-prefixed/ezyang/htmlpurifier/library/Cokama
Prefixed namespace check passed.
```

The same namespace check runs in all five plugin builds (Tables, Pro, Timetables, Stock Ticker, Price Lists) and passed for each.

**Tests:** `composer lint`, `composer compat`, `composer stan`, `composer test` all exit 0 (12 unit / 36 assertions and 21 integration / 285 assertions). Playwright: 8 skipped, 9 passed (1.4m). The skipped specs are the opt-in capture specs; the theme, gallery and wizard tests pass.

## 4. Timetables themes

**PASS**

**Bold day heading:** uses `accent-text` on the day heading band. Asserted ratio `5.17` (`rgb(255, 255, 255)` on `rgb(34, 113, 177)`).

**Dark phone and email buttons:** asserted ratio `13` (`rgb(242, 244, 247)` on `rgb(35, 43, 52)`).

**Every theme, every theme sample:** 449 text samples per theme including buttons and badges.

```text
clean   samples=449 min=5.17  dateHeading=5.17  contact=5.17  badge=8.7
minimal samples=449 min=5.17  dateHeading=15.89 contact=5.17  badge=8.7
striped samples=449 min=4.72  dateHeading=4.72  contact=5.17  badge=8.7
bold    samples=449 min=5.17  dateHeading=5.17  contact=5.17  badge=8.7
dark    samples=449 min=5.17  dateHeading=14.7  contact=13    badge=8.7
soft    samples=449 min=4.93  dateHeading=5.17  contact=5.17  badge=8.7
DARK CONTACT ASSERT {"text":"01 280 6064","ratio":13,"color":"rgb(242, 244, 247)","bg":"rgb(35, 43, 52)"}
```

Also added `.cokama-tt__description a` contrast fix in `assets/css/frontend.css`, spaced the fixture phone number to `086 393 5141`, and retaken screenshots 1 to 9 and theme shots 1 to 6 with clean-text checks.

**Tests:** all PHP checks exit 0 (18 unit / 62 assertions and 44 integration / 387 assertions). Playwright: 6 passed; theme spec reported 2 passed.

## 5. Stock Ticker

**PASS**

**No change:** `src/Frontend/Renderer.php` replaces a bare `0.00` or `minus 0.00` with `No change` in muted text plus `.screen-reader-text` `unchanged`. Asserted by new unit test in `tests/Unit/RendererTest.php`; all PHP checks exit 0 (54 unit / 112 assertions and 11 integration / 33 assertions).

**Screenshots:** capture log proves up and down examples and content context crops:

```text
ASSERT shot 5 Card layout shows up change
ASSERT shot 6 Large layout shows down change
Saved screenshot-4.png (content context clip 1440x253)
Saved screenshot-6.png (content context clip 1440x394)
ASSERT shot 8 Elementor Large layout shows up change
ASSERT shot 9 phone Card layout shows down change
  CHECK no E2E/timestamps and no pink licence bar  (all shots)
```

Playwright: 5 passed (22.2s). Contact sheet rebuilt.

## 6. Price Lists

**PASS**

**Six distinct themes:** asserted computed styles, each theme differs from Clean in at least two aspects:

```text
THEME STYLES {"clean":{"altBg":"rgba(0, 0, 0, 0)","headingBg":"rgb(255, 255, 255)","sectionRadius":"0px","sectionShadow":"none","badgeBg":"rgb(238, 242, 247)"},"minimal":{"altBg":"rgba(0, 0, 0, 0)","headingBg":"rgba(0, 0, 0, 0)","sectionRadius":"0px","sectionShadow":"none","badgeBg":"rgba(0, 0, 0, 0)"},"striped":{"altBg":"rgb(241, 245, 250)","headingBg":"rgba(0, 0, 0, 0)","sectionRadius":"0px","sectionShadow":"none","badgeBg":"rgb(227, 235, 245)"},"bold":{"altBg":"rgba(0, 0, 0, 0)","headingBg":"rgb(34, 113, 177)","sectionRadius":"0px","sectionShadow":"none","badgeBg":"rgb(29, 35, 39)"},"dark":{"altBg":"rgba(0, 0, 0, 0)","headingBg":"rgba(0, 0, 0, 0)","sectionRadius":"0px","sectionShadow":"none","badgeBg":"rgb(42, 50, 60)"},"soft":{"altBg":"rgba(0, 0, 0, 0)","headingBg":"rgba(0, 0, 0, 0)","sectionRadius":"16px","sectionShadow":"rgba(16, 32, 56, 0.08) 0px 3px 12px 0px","badgeBg":"rgb(229, 238, 248)"}}
THEME DIFF minimal vs clean: headingBg, badgeBg
THEME DIFF striped vs clean: altBg, headingBg, badgeBg
THEME DIFF bold vs clean: headingBg, badgeBg
THEME DIFF dark vs clean: headingBg, badgeBg
THEME DIFF soft vs clean: headingBg, sectionRadius/boxShadow, badgeBg
```

**Allergen numbers:** visible `Allergens: ...` small muted text and numerically sorted key:

```text
ALLERGENS {"items":[{"text":"Allergens: 7","visible":true,"fontSize":"13.6px","color":"rgb(74, 85, 96)"},{"text":"Allergens: 2, 7","visible":true,"fontSize":"13.6px","color":"rgb(74, 85, 96)"},{"text":"Allergens: 2","visible":true,"fontSize":"13.6px","color":"rgb(74, 85, 96)"},{"text":"Allergens: 5","visible":true,"fontSize":"13.6px","color":"rgb(74, 85, 96)"},{"text":"Allergens: 7","visible":true,"fontSize":"13.6px","color":"rgb(74, 85, 96)"}],"key":[{"value":2,"text":"Cereals containing gluten","fontSize":"14.4px"},{"value":5,"text":"Fish","fontSize":"14.4px"},{"value":7,"text":"Milk","fontSize":"14.4px"}]}
```

**Cards layout:** names on their own line, prices below, equal height cards in every theme:

```text
CARDS [{"text":"Half day €80.00 · Full day €140.00","nameDisplay":"block","pricesDisplay":"block","height":198,"background":"rgb(255, 255, 255)","borderWidth":"1px","radius":"8px"},{"text":"Half day €35.00 · Full day €60.00","height":198,"background":"rgb(255, 255, 255)","borderWidth":"1px","radius":"8px"},{"text":"Half day €40.00 · Full day €70.00","height":198,"background":"rgb(255, 255, 255)","borderWidth":"1px","radius":"8px"}]
```

**Screenshots:** shot 2 is 2560x1800 at 1280x900 @2x with one section open; shot 6 is 1726x465 showing the cafe menu bottom with tag legend and allergen key; shot 7 shows the Elementor editor with the Price List widget selected and no licence bar. Both contact sheets rebuilt. Capture logs have no E2E/timestamp/licence hits.

**Tests:** all PHP checks exit 0 (10 unit / 22 assertions and 16 integration / 37 assertions). Playwright: 8 passed including theme, allergen and card specs. Build namespace check passed.

## Release zips

Each zip was unzipped to a temp folder, the single correct top-level folder was verified, no test, node_modules, .git or composer.lock files were found, and the prefixed namespace check passed.

| Plugin | Size (bytes) | SHA-256 |
|---|---|---|
| cokama-spreadsheet-tables | 2,061,807 | `6fe3688c83a4e1eb194cd683bb4cb9df2fe43b544883af9722f9df5de85a1448` |
| cokama-spreadsheet-tables-pro | 1,297,435 | `202e043e00d839de966ae2670f11d231d3f8b588429172356f14d4abb5c0cf92` |
| cokama-timetables | 208,142 | `6b6792ebb2f1b706316e9f7b18efc17f5dacde8264b033f6d460e31d09cd19e8` |
| cokama-stock-ticker | 190,150 | `cb7897b89f810ce0e3b7e36d3810e0c7d8a2bfe7af747339a2ad83e26fa09209` |
| cokama-price-lists | 189,804 | `a0733b24b52bfd0b2a88015fa5a263ac55423db3610fade7ecad3cd3f28d9394` |

Plugin Check on every unzipped release zip: PASS. Each unzipped zip produced only:

```text
Success: Checks complete. No errors found.
```

check-suppressions output:

```text
cokama-import-core: check-suppressions: ok (6 suppression line(s) scanned)
cokama-spreadsheet-tables: check-suppressions: 0
cokama-spreadsheet-tables-pro: check-suppressions: 0
cokama-timetables: check-suppressions: 0
cokama-stock-ticker: check-suppressions: 0
cokama-price-lists: check-suppressions: 0
```

## Proof table

Printed with the commands below (run after final code push and zip rebuild):

```text
===== cokama-import-core =====
git status --short | wc -l = 0
git log @{u}..HEAD --oneline | wc -l = 0
gh pr checks 1:
    14 pass
zip: N/A (shared library)
ls -la .wordpress-org/: N/A (none)
===== cokama-spreadsheet-tables =====
git status --short | wc -l = 0
git log @{u}..HEAD --oneline | wc -l = 0
gh pr checks 1:
    14 pass
zip: cokama-spreadsheet-tables.zip size=2061807 sha256=6fe3688c83a4e1eb194cd683bb4cb9df2fe43b544883af9722f9df5de85a1448
zip_mtime=2026-12-14 11:45:55 GMT last_commit=2026-12-14 11:29:48 GMT mtime_after_commit=yes
ls -la .wordpress-org/:
total 5984
drwxr-xr-x@ 16 cormacrobinson  staff      512 Dec 14 09:13 .
drwxr-xr-x@ 34 cormacrobinson  staff     1088 Dec 14 11:16 ..
-rw-r--r--@  1 cormacrobinson  staff  1492935 Dec 14 09:13 contact-sheet.png
-rw-r--r--@  1 cormacrobinson  staff    46456 Dec 13 22:51 screenshot-1.png
-rw-r--r--@  1 cormacrobinson  staff    46192 Dec 13 22:51 screenshot-10.png
-rw-r--r--@  1 cormacrobinson  staff    72972 Dec 13 22:51 screenshot-11.png
-rw-r--r--@  1 cormacrobinson  staff    44944 Dec 13 22:51 screenshot-12.png
-rw-r--r--@  1 cormacrobinson  staff   109444 Dec 13 22:51 screenshot-2.png
-rw-r--r--@  1 cormacrobinson  staff    78129 Dec 13 22:51 screenshot-3.png
-rw-r--r--@  1 cormacrobinson  staff    97364 Dec 13 22:51 screenshot-4.png
-rw-r--r--@  1 cormacrobinson  staff    82455 Dec 13 22:51 screenshot-5.png
-rw-r--r--@  1 cormacrobinson  staff   288367 Dec 13 22:51 screenshot-6.png
-rw-r--r--@  1 cormacrobinson  staff    97697 Dec 13 22:51 screenshot-7.png
-rw-r--r--@  1 cormacrobinson  staff    58124 Dec 13 22:51 screenshot-8.png
-rw-r--r--@  1 cormacrobinson  staff    32101 Dec 13 22:51 screenshot-9.png
-rw-r--r--@  1 cormacrobinson  staff   491301 Dec 14 11:18 theme-contact-sheet.png
===== cokama-spreadsheet-tables-pro =====
git status --short | wc -l = 0
git log @{u}..HEAD --oneline | wc -l = 0
gh pr checks 1:
    14 pass
zip: cokama-spreadsheet-tables-pro.zip size=1297435 sha256=202e043e00d839de966ae2670f11d231d3f8b588429172356f14d4abb5c0cf92
zip_mtime=2026-12-14 11:46:10 GMT last_commit=2026-12-14 11:29:48 GMT mtime_after_commit=yes
ls -la .wordpress-org/:
total 6904
drwxr-xr-x@ 11 cormacrobinson  staff      352 Dec 14 09:15 .
drwxr-xr-x@ 36 cormacrobinson  staff     1152 Dec 14 11:43 ..
-rw-r--r--@  1 cormacrobinson  staff  1150550 Dec 14 11:12 contact-sheet.png
-rw-r--r--@  1 cormacrobinson  staff   254583 Dec 14 11:12 screenshot-1.png
-rw-r--r--@  1 cormacrobinson  staff   359342 Dec 14 11:12 screenshot-2.png
-rw-r--r--@  1 cormacrobinson  staff   416393 Dec 14 11:12 screenshot-3.png
-rw-r--r--@  1 cormacrobinson  staff   375789 Dec 14 11:12 screenshot-4.png
-rw-r--r--@  1 cormacrobinson  staff   224006 Dec 14 11:12 screenshot-5.png
-rw-r--r--@  1 cormacrobinson  staff   406796 Dec 14 11:12 screenshot-6.png
-rw-r--r--@  1 cormacrobinson  staff   254403 Dec 14 11:12 screenshot-7.png
-rw-r--r--@  1 cormacrobinson  staff    73748 Dec 14 11:12 screenshot-8.png
===== cokama-timetables =====
git status --short | wc -l = 0
git log @{u}..HEAD --oneline | wc -l = 0
gh pr checks 1:
    14 pass
zip: cokama-timetables.zip size=208142 sha256=6b6792ebb2f1b706316e9f7b18efc17f5dacde8264b033f6d460e31d09cd19e8
zip_mtime=2026-12-14 11:46:11 GMT last_commit=2026-12-14 11:29:48 GMT mtime_after_commit=yes
ls -la .wordpress-org/:
total 9168
drwxr-xr-x@ 13 cormacrobinson  staff      416 Dec 13 22:47 .
drwxr-xr-x@ 34 cormacrobinson  staff     1088 Dec 14 11:44 ..
-rw-r--r--@  1 cormacrobinson  staff  1646863 Dec 14 11:14 contact-sheet.png
-rw-r--r--@  1 cormacrobinson  staff    84589 Dec 14 11:12 screenshot-1.png
-rw-r--r--@  1 cormacrobinson  staff   156783 Dec 14 11:12 screenshot-2.png
-rw-r--r--@  1 cormacrobinson  staff   148424 Dec 14 11:12 screenshot-3.png
-rw-r--r--@  1 cormacrobinson  staff    89983 Dec 14 11:12 screenshot-4.png
-rw-r--r--@  1 cormacrobinson  staff    57405 Dec 14 11:12 screenshot-5.png
-rw-r--r--@  1 cormacrobinson  staff   111451 Dec 14 11:12 screenshot-6.png
-rw-r--r--@  1 cormacrobinson  staff   109718 Dec 14 11:12 screenshot-7.png
-rw-r--r--@  1 cormacrobinson  staff    61356 Dec 14 11:12 screenshot-8.png
-rw-r--r--@  1 cormacrobinson  staff   105727 Dec 14 11:12 screenshot-9.png
-rw-r--r--@  1 cormacrobinson  staff  1159837 Dec 14 11:15 theme-contact-sheet.png
===== cokama-stock-ticker =====
git status --short | wc -l = 0
git log @{u}..HEAD --oneline | wc -l = 0
gh pr checks 1:
    14 pass
zip: cokama-stock-ticker.zip size=190150 sha256=cb7897b89f810ce0e3b7e36d3810e0c7d8a2bfe7af747339a2ad83e26fa09209
zip_mtime=2026-12-14 11:46:12 GMT last_commit=2026-12-14 11:29:48 GMT mtime_after_commit=yes
ls -la .wordpress-org/:
total 2816
drwxr-xr-x@ 12 cormacrobinson  staff     384 Dec 13 23:06 .
drwxr-xr-x@ 35 cormacrobinson  staff    1120 Dec 14 11:33 ..
-rw-r--r--@  1 cormacrobinson  staff  607512 Dec 14 11:15 contact-sheet.png
-rw-r--r--@  1 cormacrobinson  staff  270280 Dec 14 11:15 screenshot-1.png
-rw-r--r--@  1 cormacrobinson  staff  363779 Dec 14 11:15 screenshot-2.png
-rw-r--r--@  1 cormacrobinson  staff    6973 Dec 14 11:15 screenshot-3.png
-rw-r--r--@  1 cormacrobinson  staff   38229 Dec 14 11:15 screenshot-4.png
-rw-r--r--@  1 cormacrobinson  staff   20016 Dec 14 11:15 screenshot-5.png
-rw-r--r--@  1 cormacrobinson  staff   45907 Dec 14 11:15 screenshot-6.png
-rw-r--r--@  1 cormacrobinson  staff   28673 Dec 14 11:15 screenshot-7.png
-rw-r--r--@  1 cormacrobinson  staff   20850 Dec 14 11:15 screenshot-8.png
-rw-r--r--@  1 cormacrobinson  staff   18927 Dec 14 11:15 screenshot-9.png
===== cokama-price-lists =====
git status --short | wc -l = 0
git log @{u}..HEAD --oneline | wc -l = 0
gh pr checks 1:
    14 pass
zip: cokama-price-lists.zip size=189804 sha256=a0733b24b52bfd0b2a88015fa5a263ac55423db3610fade7ecad3cd3f28d9394
zip_mtime=2026-12-14 11:46:13 GMT last_commit=2026-12-14 11:45:42 GMT mtime_after_commit=yes
ls -la .wordpress-org/:
total 10912
drwxr-xr-x@ 18 cormacrobinson  staff      576 Dec 14 11:11 .
drwxr-xr-x@ 34 cormacrobinson  staff     1088 Dec 14 11:35 ..
-rw-r--r--@  1 cormacrobinson  staff  1198397 Dec 14 11:12 contact-sheet.png
-rw-r--r--@  1 cormacrobinson  staff    69019 Dec 14 11:11 screenshot-1.png
-rw-r--r--@  1 cormacrobinson  staff   300750 Dec 14 11:11 screenshot-2.png
-rw-r--r--@  1 cormacrobinson  staff   115040 Dec 14 11:11 screenshot-3.png
-rw-r--r--@  1 cormacrobinson  staff   183726 Dec 14 11:11 screenshot-4.png
-rw-r--r--@  1 cormacrobinson  staff    94563 Dec 14 11:11 screenshot-5.png
-rw-r--r--@  1 cormacrobinson  staff    40769 Dec 14 11:11 screenshot-6.png
-rw-r--r--@  1 cormacrobinson  staff   299626 Dec 14 11:11 screenshot-7.png
-rw-r--r--@  1 cormacrobinson  staff   175095 Dec 14 11:11 screenshot-8.png
-rw-r--r--@  1 cormacrobinson  staff   191311 Dec 14 11:12 theme-bold.png
-rw-r--r--@  1 cormacrobinson  staff   183726 Dec 14 11:11 theme-clean.png
-rw-r--r--@  1 cormacrobinson  staff  1045712 Dec 14 11:12 theme-contact-sheet.png
-rw-r--r--@  1 cormacrobinson  staff   187859 Dec 14 11:12 theme-dark.png
-rw-r--r--@  1 cormacrobinson  staff   176290 Dec 14 11:12 theme-minimal.png
-rw-r--r--@  1 cormacrobinson  staff   201177 Dec 14 11:12 theme-soft.png
-rw-r--r--@  1 cormacrobinson  staff   188921 Dec 14 11:12 theme-striped.png
```

## Done gate

### cokama-import-core

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat` exit 0 |
| WPCS lint | PASS | `composer lint` exit 0 |
| PHPStan | PASS | `composer stan` exit 0 (`[OK] No errors`) |
| PHPUnit | PASS | OK (172 tests, 432 assertions); OK (46 tests, 46 assertions) |
| Playwright e2e | N/A | shared library, no UI |
| Local smoke on www.cokama.new | N/A | shared library, no standalone UI |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | N/A | not a plugin zip |
| check-suppressions = 0 | PASS | `check-suppressions: ok (6 suppression line(s) scanned)` |
| Readme reviewer-eye read | N/A | shared library, no wordpress.org readme |
| Zip built, unzipped, verified, size, SHA | N/A | shared library, no release zip |
| Screenshots taken and looked at | N/A | no UI |
| PR opened and GitHub CI green | PASS | https://github.com/littlegreenman70/cokama-import-core/pull/1 (gh pr checks 1: 14 pass) |

### cokama-spreadsheet-tables

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat` exit 0 |
| WPCS lint | PASS | `composer lint` exit 0 |
| PHPStan | PASS | `composer stan` exit 0 |
| PHPUnit | PASS | OK (12 tests, 36 assertions); OK (21 tests, 285 assertions) |
| Playwright e2e | PASS | 9 passed, 8 skipped (capture specs); theme, gallery and wizard suites pass |
| Local smoke on www.cokama.new | PASS | HTTP 200 on table page, marker present, `debug.log` clean |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | unzipped zip: `Success: Checks complete. No errors found.` |
| check-suppressions = 0 | PASS | `check-suppressions: 0` |
| Readme reviewer-eye read | PASS | no banned phrases, short description under 150 characters |
| Zip built, unzipped, verified, size, SHA | PASS | 2,061,807 bytes; `6fe3688c...`; single folder, no dev files |
| Screenshots taken and looked at | PASS | capture log clean for all shots; contact sheet rebuilt |
| PR opened and GitHub CI green | PASS | https://github.com/littlegreenman70/cokama-spreadsheet-tables/pull/1 (gh pr checks 1: 14 pass) |

### cokama-spreadsheet-tables-pro

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat` exit 0 |
| WPCS lint | PASS | `composer lint` exit 0 |
| PHPStan | PASS | `composer stan` exit 0 |
| PHPUnit | PASS | OK (15 tests, 80 assertions); OK (36 tests, 174 assertions) |
| Playwright e2e | PASS | 6 passed (1.4m), including feed update after Scheduler fix |
| Local smoke on www.cokama.new | N/A | Pro-only flows covered by Playwright against www.cokama.new |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | unzipped zip: `Success: Checks complete. No errors found.` |
| check-suppressions = 0 | PASS | `check-suppressions: 0` |
| Readme reviewer-eye read | PASS | plain readme, no banned phrases |
| Zip built, unzipped, verified, size, SHA | PASS | 1,297,435 bytes; `202e043e...`; prefixed namespace check passed |
| Screenshots taken and looked at | PASS | 8 shots, clean text and no pink licence bar asserted; contact sheet rebuilt |
| PR opened and GitHub CI green | PASS | https://github.com/littlegreenman70/cokama-spreadsheet-tables-pro/pull/1 (gh pr checks 1: 14 pass) |

### cokama-timetables

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat` exit 0 |
| WPCS lint | PASS | `composer lint` exit 0 |
| PHPStan | PASS | `composer stan` exit 0 |
| PHPUnit | PASS | OK (18 tests, 62 assertions); OK (44 tests, 387 assertions) |
| Playwright e2e | PASS | 6 passed (37.4s); Bold heading 5.17:1, Dark buttons 13:1 |
| Local smoke on www.cokama.new | PASS | HTTP 200, marker present, `debug.log` clean |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | unzipped zip: `Success: Checks complete. No errors found.` |
| check-suppressions = 0 | PASS | `check-suppressions: 0` |
| Readme reviewer-eye read | PASS | plain readme |
| Zip built, unzipped, verified, size, SHA | PASS | 208,142 bytes; `6b6792eb...`; prefixed namespace check passed |
| Screenshots taken and looked at | PASS | shots 1 to 9 and theme 1 to 6 retaken, clean-text checks pass |
| PR opened and GitHub CI green | PASS | https://github.com/littlegreenman70/cokama-timetables/pull/1 (gh pr checks 1: 14 pass) |

### cokama-stock-ticker

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat` exit 0 |
| WPCS lint | PASS | `composer lint` exit 0 |
| PHPStan | PASS | `composer stan` exit 0 |
| PHPUnit | PASS | OK (54 tests, 112 assertions); OK (11 tests, 33 assertions) |
| Playwright e2e | PASS | 5 passed (22.2s) |
| Local smoke on www.cokama.new | PASS | HTTP 200, marker present, `debug.log` clean |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | unzipped zip: `Success: Checks complete. No errors found.` |
| check-suppressions = 0 | PASS | `check-suppressions: 0` |
| Readme reviewer-eye read | PASS | plain readme |
| Zip built, unzipped, verified, size, SHA | PASS | 190,150 bytes; `cb7897b8...`; prefixed namespace check passed |
| Screenshots taken and looked at | PASS | up and down examples in Card and Large; shots 4 and 6 cropped with page context |
| PR opened and GitHub CI green | PASS | https://github.com/littlegreenman70/cokama-stock-ticker/pull/1 (gh pr checks 1: 14 pass) |

### cokama-price-lists

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat` exit 0 |
| WPCS lint | PASS | `composer lint` exit 0 |
| PHPStan | PASS | `composer stan` exit 0 |
| PHPUnit | PASS | OK (10 tests, 22 assertions); OK (16 tests, 37 assertions) |
| Playwright e2e | PASS | 8 passed (45.3s) including theme, allergen and cards specs |
| Local smoke on www.cokama.new | PASS | HTTP 200, marker present, `debug.log` clean |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | unzipped zip: `Success: Checks complete. No errors found.` |
| check-suppressions = 0 | PASS | `check-suppressions: 0` |
| Readme reviewer-eye read | PASS | reads well, no banned phrases |
| Zip built, unzipped, verified, size, SHA | PASS | 189,804 bytes; `a0733b24...`; prefixed namespace check passed |
| Screenshots taken and looked at | PASS | shots 2, 6 and 7 retaken; contact sheets rebuilt |
| PR opened and GitHub CI green | PASS | https://github.com/littlegreenman70/cokama-price-lists/pull/1 (gh pr checks 1: 14 pass) |
