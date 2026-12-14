# REPORT-08: last screenshot fixes and launch prep (local only), v1.2.21

1. Part A is fixed and verified with DOM, computed-style and bounding-box assertions.
2. All four free plugins have wordpress.org banners, icons, SVGs and contact sheets, built reproducibly with `bin/build-assets.sh`.
3. The four slugs are free on wordpress.org, and no exact display-name matches were found.
4. The four local product pages, the All Access page and the overview cards are live on www.cokama.new only, on branch `cokama-import-tools-pages-1.2.21`, with Accessibility Checker 0 problems on all seven pages.
5. `launch/LAUNCH-CHECKLIST.md` lists what Cormac does next. Freemius IDs are still placeholders and the All Access terms page is DRAFT. Nothing was deployed, submitted, sent to SVN or merged.

## Part A: fixes

### 1. Cookie overlay suppression and assertions: PASS

- The phrase "To provide the best experience" belongs to Complianz (`complianz-gdpr`) on the local site. A fresh page load showed it inside `#cmplz-cookiebanner-1-optin` with classes `cmplz-cookiebanner banner-1 ...`. The earlier note said it was not Complianz, so the old selector-based assertion missed it.
- The capture scripts now fail if any visible element outside the plugin root has `position: fixed` or `sticky` and overlaps the plugin box, or if "Accept" or "cookie" text appears outside the plugin over the plugin area. This guard is in:
  - `cokama-timetables/tests/e2e/capture-screenshots.js`
  - `cokama-timetables/tests/e2e/themes.spec.js`
  - `cokama-spreadsheet-tables/tests/e2e/capture.spec.js`
  - `cokama-spreadsheet-tables/tests/e2e/theme-gallery.spec.js`
  - `cokama-spreadsheet-tables/tests/e2e/themes.spec.js`
  - `cokama-stock-ticker/tests/e2e/capture-screenshots.js`
  - `cokama-price-lists/tests/e2e/capture-screenshots.js`
- Complianz is deactivated during captures, and capture-only CSS still hides `.cmplz-*` elements.
- Proof: `npx playwright test tests/e2e/themes.spec.js tests/e2e/theme-gallery.spec.js` passed for Tables; `npx playwright test` passed for Timetables; the Ticker capture script printed `CHECK no E2E/timestamps and no pink licence bar` before every shot and saved shots 1 to 9. The guard ran at `themes.spec.js:266` and `theme-gallery.spec.js:172` without error.
- Timetables and Tables theme sheets were retaken.

### 2. Timetables "HAPPENING NOW" badge: PASS

Measured on `www.cokama.new/?page_id=...` with a live session:

```text
BADGE {"display":"inline-flex","alignItems":"center","height":20.11,"badgeCenter":641.12,"textCenter":640.56}
```

Height is 20.11 px (under 28 px) and the text centre is 0.56 px from the badge centre (under 2 px). The Playwright test `shows the Happening now badge as a compact, vertically centred pill` also passed.

### 3. Stock Ticker shots 4 and 6: PASS

Each shot is an element capture of its layout with 24 px of page context, not a fixed page slice. The capture script asserts the ticker box is fully inside the image and that the change direction matches the caption.

```text
ASSERT screenshot-4.png Inline (up) ticker box 48,50 to 1678,115 inside 1726x164
ASSERT screenshot-5.png Card (down) ticker box 48,50 to 1678,350 inside 1726x398
ASSERT screenshot-6.png Large (up) ticker box 48,49 to 469,396 inside 518x444
ASSERT shot 8 Elementor Large layout shows up change
ASSERT shot 9 phone Card layout shows down change
```

Captions in `cokama-stock-ticker/readme.txt` now read `4. Inline layout (up).`, `5. Card layout (down).`, `6. Large figure layout (up).`.

### 4. Price Lists Elementor editor preview: PASS

The widget registers its style dependency in `get_style_depends()` and enqueues the front-end stylesheet on `elementor/preview/enqueue_styles`. Computed styles inside the Elementor editor iframe:

```text
EDITOR {"rootPadding":14.4,"rootBackground":"rgb(255, 255, 255)","headingBorderWidth":3,"headingBorderStyle":"solid","listStyle":"none","rowDisplay":"flex","nameWeight":700}
```

The heading has a 3 px solid accent border, list items have `list-style: none`, rows are flex and names are weight 700. The Playwright test `the Elementor widget renders a price list` passed, and screenshot 7 was retaken.

### 5. Price Lists allergen key: PASS

The key reads top to bottom in one column: 2, 5, 7.

```text
KEY [{"value":2,"text":"Cereals containing gluten","top":1254.9},{"value":5,"text":"Fish","top":1279.7},{"value":7,"text":"Milk","top":1304.5}]
```

Shot 6 asserts that the last two items, the tag legend, the allergens line and every allergen key item fit inside the image, and that the key values are `2,5,7`. The whole-list capture also asserts the list bounding box is inside every screenshot. Screenshot 6 was retaken as the bottom of the cafe menu, the tag legend and the full key.

### 6. Price Lists Cards layout: PASS

Computed layout on the Room hire cards page:

```text
CARDS [{"text":"Main hallHalf day €80.00 · Full day €140.00Seats 120. Tables","width":786,"top":387,"gridColumns":"385.906px 385.906px","optionWhiteSpace":["nowrap","nowrap","normal","nowrap","nowrap"]},{"text":"Meeting roomHalf day €35.00 · Full day €60.00Seats 12. Scree","width":786,"top":638,"gridColumns":"385.906px 385.906px","optionWhiteSpace":["nowrap","nowrap","normal","nowrap","nowrap"]},{"text":"KitchenHalf day €40.00 · Full day €70.00Prep kitchen for cat","width":786,"top":888,"gridColumns":"385.906px 385.906px","optionWhiteSpace":["nowrap","nowrap","normal","nowrap","nowrap"]}]
```

The row uses two columns of 385.9 px, cards fill the row width (786 px each) and each price option is `white-space: nowrap`. The Playwright test `cards layout puts the name on its own line, prices below and equal height cards` passed with all three cards 198 px tall.

## Part B: launch prep (local only)

### B.1 wordpress.org assets: PASS

Built in each free plugin's `.wordpress-org/` by `bin/build-assets.sh`:

- `banner-772x250.png`
- `banner-1544x500.png`
- `icon-128x128.png`
- `icon-256x256.png`
- `icon.svg`
- `assets-contact-sheet.png`

Family look: Cokama footer green `#2D6A4F` (read from the local site footer computed background `rgb(45, 106, 79)`), white name, mint tagline `#E6F2EC`, flat glyphs (grid for Tables, clock and calendar for Timetables, up arrow and chart for Ticker, menu card and price tag for Price Lists).

Assertions printed for every plugin:

```text
banner-1544x500.png | 1544x500 | name=75.6px | nameContrast=6.39 | tagContrast=5.56
banner-772x250.png  | 772x250  | name=36.7px | nameContrast=6.39 | tagContrast=5.56
icon-128x128.png    | 128x128
icon-256x256.png    | 256x256
icon.svg            | vector | contrast=6.39
assets-contact-sheet.png | built
```

Name height is 75.6 px on the 1544 banner (minimum 40 px), and text contrast is 6.39:1 for the name and 5.56:1 for the tagline (minimum 4.5:1). No "best", "#1", wordpress.org or other brand logos were used.

### B.2 Name check (read only): PASS

`https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]=<slug>` returned HTTP 404 for all four:

| Slug | API result | Status |
|---|---|---|
| `cokama-spreadsheet-tables` | 404 | free |
| `cokama-timetables` | 404 | free |
| `cokama-stock-ticker` | 404 | free |
| `cokama-price-lists` | 404 | free |

Exact display-name searches returned 0 results for all four names. Generic search returned no close Cokama name match; the only existing Cokama plugins are `Cokama Health Check` (`cokama-health-check`) and `Cokama Search & Replace` (`cokama-search-replace`). Generic terms do have many unrelated plugins (for example `stock-ticker`, `mp-timetable`, `stylish-price-list`), which is expected for common words.

### B.3 Readme final pass: PASS

| Plugin | Tags (5 max) | Tested up to | Pro mentions | Short description length |
|---|---|---|---|---|
| Cokama Spreadsheet Tables | table, spreadsheet, csv, excel, responsive (5) | 7.2 | 1 | 121 |
| Cokama Timetables | timetable, classes, schedule, activities, events (5) | 7.2 | 1 | 88 |
| Cokama Stock Ticker | stock ticker, share price, exchange rate, live value, csv (5) | 7.2 | 0 | 126 |
| Cokama Price Lists | menu, price list, restaurant, cafe, allergens (5) | 7.2 | 0 | 80 |

Short descriptions:

- Tables (121): `Turn Excel, ODS or CSV spreadsheets into responsive, searchable tables that keep your sheet's colours, fonts and borders.`
- Timetables (88): `Show your classes and activities grouped by day, with real days, times and repeat rules.`
- Ticker (126): `Show one live value, such as a share price or an exchange rate, on your site. Refreshed hourly from a CSV or JSON web address.`
- Price Lists (80): `Menus and price lists for cafés, restaurants, trades, halls and small suppliers.`

All short descriptions are under 150 characters. Local WordPress reports 7.2, matching "Tested up to: 7.2". Screenshot captions match the image files in order. Timetables captions now list nine images (8 is the phone day filter and 9 is the Elementor widget). Ticker captions name the layout and direction. No banned comparative words (better, best, alternative, unlike, most plugins, actually, done properly, "#1") were found. FAQ sections cover the obvious first questions.

### B.4 Local cokama.com product pages on www.cokama.new: PASS (local only)

Local branch `cokama-import-tools-pages-1.2.21` in `www-cokama-new`, pushed to origin. Not deployed.

Pages scanned with Cokama Tools > Accessibility Checker, engine 4.14.1:

| URL | Status | Problems | Passes |
|---|---|---|---|
| `https://www.cokama.new/tools/` | ok | 0 | 43 |
| `https://www.cokama.new/tools/cokama-spreadsheet-tables/` | ok | 0 | 43 |
| `https://www.cokama.new/tools/cokama-timetables/` | ok | 0 | 43 |
| `https://www.cokama.new/tools/cokama-stock-ticker/` | ok | 0 | 43 |
| `https://www.cokama.new/tools/cokama-price-lists/` | ok | 0 | 43 |
| `https://www.cokama.new/tools/all-access/` | ok | 0 | 43 |
| `https://www.cokama.new/tools/all-access/terms/` (DRAFT) | ok | 0 | 43 |

Each plugin page has what it does, main free features, screenshots from `.wordpress-org/`, a "Download free" button to `/wp-content/uploads/cokama-tools/<slug>.zip` (current zip copied locally), and a Cokama All Access box with $10/year + VAT, 30-day money-back and a disabled "Coming soon" button. The overview `/tools/` lists all four plugins.

Desktop (1440 px) and phone (390 px) screenshots of all pages are in `cokama-price-lists/launch/screens/`, and the labelled contact sheet is `cokama-price-lists/launch/cokama-pages-contact-sheet.png`.

### B.5 LAUNCH-CHECKLIST.md: PASS

Written at `cokama-price-lists/launch/LAUNCH-CHECKLIST.md` with Freemius setup, name check, readme review, deploy go-ahead, wordpress.org submission order (Tables, Timetables, Stock Ticker, Price Lists after the Security Audit review) and open blockers (Freemius placeholders, only Tables Pro exists, DRAFT terms page, local-only pages, cloud Docker smoke).

## Release zips

Rebuilt after the final code changes. Each zip was unzipped, checked for the correct single top-level folder, prefixed namespace check passed, and Plugin Check on the clean unzipped plugin reported `Success: Checks complete. No errors found.`

| Plugin | Size (bytes) | SHA-256 |
|---|---|---|
| cokama-spreadsheet-tables | 2,061,786 | `2732bda2d164b58108f21a2fad7f1bf14ffe844eafec7014b3f4aa27f78f9e88` |
| cokama-timetables | 208,209 | `bc0b30aa52fdbd05bbd800fa4b2fbdb93a47cd97326a1b225149bbb03223b176` |
| cokama-stock-ticker | 190,167 | `fdd820f983c94b2bb14f4d6fd32406800f7299a583d03a5392630d001824bc5c` |
| cokama-price-lists | 189,967 | `3abcf8fe24ff20ff7d92cbc42597c543bbba4190bcfc12332958ba7f27099800` |

The Timetables zip is rebuilt after the final `DECISIONS.md` note commit so its modified time is later than the last commit. Zips are deterministic, so the SHA-256 does not change.

Plugin Check output for all four:

```text
cokama-spreadsheet-tables: Success: Checks complete. No errors found.
cokama-timetables: Success: Checks complete. No errors found.
cokama-stock-ticker: Success: Checks complete. No errors found.
cokama-price-lists: Success: Checks complete. No errors found.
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

Printed after the final commits and zip rebuilds:

- `cokama-import-core`: clean tree, 0 unpushed, branch `feature/import-core-1.2.21`, `gh pr checks 1`: 14 pass, no zip and no `.wordpress-org/`.
- `cokama-spreadsheet-tables`: clean tree, 0 unpushed, branch `feature/spreadsheet-tables-1.2.21`, `gh pr checks 1`: 14 pass, zip 2,061,786 bytes, SHA `2732bda2d164b58108f21a2fad7f1bf14ffe844eafec7014b3f4aa27f78f9e88`, modified time later than last commit.
- `cokama-spreadsheet-tables-pro`: clean tree, 0 unpushed, branch `feature/spreadsheet-tables-pro-1.2.21`, `gh pr checks 1`: 14 pass, Pro zip is built separately from its own repo and not part of this free-plugin submission pass.
- `cokama-timetables`: clean tree, 0 unpushed, branch `feature/timetables-1.2.21`, `gh pr checks 1`: 14 pass (final CI run after the `DECISIONS.md` note commit), zip 208,209 bytes, SHA `bc0b30aa52fdbd05bbd800fa4b2fbdb93a47cd97326a1b225149bbb03223b176`, modified time later than last commit.
- `cokama-stock-ticker`: clean tree, 0 unpushed, branch `feature/stock-ticker-1.2.21`, `gh pr checks 1`: 14 pass, zip 190,167 bytes, SHA `fdd820f983c94b2bb14f4d6fd32406800f7299a583d03a5392630d001824bc5c`, modified time later than last commit.
- `cokama-price-lists`: clean tree after committing this report and the launch checklist, 0 unpushed, branch `feature/price-lists-1.2.21`, `gh pr checks 1`: 14 pass, zip 189,967 bytes, SHA `3abcf8fe24ff20ff7d92cbc42597c543bbba4190bcfc12332958ba7f27099800`, modified time later than last commit.
- `.wordpress-org/` in all four repos contains `banner-772x250.png`, `banner-1544x500.png`, `icon-128x128.png`, `icon-256x256.png`, `icon.svg` and `assets-contact-sheet.png`.
- `www-cokama-new`: branch `cokama-import-tools-pages-1.2.21`, pushed to `origin/cokama-import-tools-pages-1.2.21`, no PR, no deploy. The tracked `wp-content/mu-plugins/cokama-tools-pages/` files are clean.

## Done gates

### cokama-spreadsheet-tables

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat`: 24/24 files, no errors |
| WPCS lint | PASS | `composer lint`: 24/24 files, no errors |
| PHPStan | PASS | `composer stan`: `[OK] No errors` |
| PHPUnit | PASS | unit 12 tests / 36 assertions; integration 21 tests / 285 assertions |
| Playwright e2e | PASS | 9 passed, 8 skipped (capture-only tests gated by `COKAMA_CAPTURE=1`); theme and gallery tests passed with overlay guard |
| Local smoke on www.cokama.new | PASS | symlinked plugin active, pages return 200, plugin lines in `debug.log`: 0 |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | `Success: Checks complete. No errors found.` |
| check-suppressions = 0 | PASS | `check-suppressions: 0` |
| Readme reviewer-eye read | PASS | 5 tags, 7.2, 121-char short description, 1 Pro mention, no banned words, captions match |
| Zip built, unzipped, verified, size, SHA | PASS | 2,061,786 bytes; `2732bda2d164b58108f21a2fad7f1bf14ffe844eafec7014b3f4aa27f78f9e88` |
| Screenshots taken and looked at | PASS | theme shots and contact sheet rebuilt; DOM and computed-style assertions passed; contact sheet ready for Cormac |
| PR opened (link) and GitHub CI green (`gh pr checks`) | PASS | https://github.com/littlegreenman70/cokama-spreadsheet-tables/pull/1, `gh pr checks 1`: 14 pass |

### cokama-timetables

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat`: 15/15 files, no errors |
| WPCS lint | PASS | `composer lint`: 15/15 files, no errors |
| PHPStan | PASS | `composer stan`: `[OK] No errors` |
| PHPUnit | PASS | unit 18 tests / 62 assertions; integration 44 tests / 387 assertions |
| Playwright e2e | PASS | 7 passed including badge pill, theme and Elementor tests |
| Local smoke on www.cokama.new | PASS | symlinked plugin active, page returns 200, plugin lines in `debug.log`: 0 |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | `Success: Checks complete. No errors found.` |
| check-suppressions = 0 | PASS | `check-suppressions: 0` |
| Readme reviewer-eye read | PASS | 5 tags, 7.2, 88-char short description, 1 Pro mention, no banned words, 9 captions match |
| Zip built, unzipped, verified, size, SHA | PASS | 208,209 bytes; `bc0b30aa52fdbd05bbd800fa4b2fbdb93a47cd97326a1b225149bbb03223b176` |
| Screenshots taken and looked at | PASS | timetables and theme shots retaken with overlay guard; badge assertion 20.11 px / 0.56 px; contact sheets ready |
| PR opened (link) and GitHub CI green (`gh pr checks`) | PASS | https://github.com/littlegreenman70/cokama-timetables/pull/1, `gh pr checks 1`: 14 pass |

### cokama-stock-ticker

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat`: 19/19 files, no errors |
| WPCS lint | PASS | `composer lint`: 19/19 files, no errors |
| PHPStan | PASS | `composer stan`: `[OK] No errors` |
| PHPUnit | PASS | unit 54 tests / 112 assertions; integration 11 tests / 33 assertions (after explicit `str_getcsv` escape argument for PHP 8.4) |
| Playwright e2e | PASS | 5 passed |
| Local smoke on www.cokama.new | PASS | symlinked plugin active, demo page returns 200, plugin lines in `debug.log`: 0 |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | `Success: Checks complete. No errors found.` |
| check-suppressions = 0 | PASS | `check-suppressions: 0` |
| Readme reviewer-eye read | PASS | 5 tags, 7.2, 126-char short description, 0 Pro mentions, no banned words, captions name layout and direction |
| Zip built, unzipped, verified, size, SHA | PASS | 190,167 bytes; `fdd820f983c94b2bb14f4d6fd32406800f7299a583d03a5392630d001824bc5c` |
| Screenshots taken and looked at | PASS | shots 4, 5, 6 element captures with bounding-box assertions: 1726x164, 1726x398, 518x444; contact sheets ready |
| PR opened (link) and GitHub CI green (`gh pr checks`) | PASS | https://github.com/littlegreenman70/cokama-stock-ticker/pull/1, `gh pr checks 1`: 14 pass |

### cokama-price-lists

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat`: 16/16 files, no errors |
| WPCS lint | PASS | `composer lint`: 16/16 files, no errors |
| PHPStan | PASS | `composer stan`: `[OK] No errors` |
| PHPUnit | PASS | unit 10 tests / 22 assertions; integration 16 tests / 37 assertions |
| Playwright e2e | PASS | 8 passed including Elementor, themes, allergens and cards tests |
| Local smoke on www.cokama.new | PASS | symlinked plugin active, product page returns 200, plugin lines in `debug.log`: 0 |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | `Success: Checks complete. No errors found.` |
| check-suppressions = 0 | PASS | `check-suppressions: 0` |
| Readme reviewer-eye read | PASS | 5 tags, 7.2, 80-char short description, 0 Pro mentions, no banned words, 8 captions match |
| Zip built, unzipped, verified, size, SHA | PASS | 189,967 bytes; `3abcf8fe24ff20ff7d92cbc42597c543bbba4190bcfc12332958ba7f27099800` |
| Screenshots taken and looked at | PASS | Elementor preview, allergen key, cards and all theme shots retaken with assertions; page screenshots and contact sheet ready |
| PR opened (link) and GitHub CI green (`gh pr checks`) | PASS | https://github.com/littlegreenman70/cokama-price-lists/pull/1, `gh pr checks 1`: 14 pass |

### www-cokama-new

| Check | Result | Evidence |
|---|---|---|
| Local pages on www.cokama.new | PASS | 7 pages return 200 |
| Accessibility Checker | PASS | 0 problems on all 7 pages (engine 4.14.1) |
| Desktop and phone screenshots | PASS | 14 screenshots in `cokama-price-lists/launch/screens/`, contact sheet `launch/cokama-pages-contact-sheet.png` |
| Branch pushed, no deploy | PASS | `cokama-import-tools-pages-1.2.21` pushed to origin; no PR and no deploy |
