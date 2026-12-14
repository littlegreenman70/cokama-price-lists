# Cokama Import plugins: launch checklist

This is the list of things Cormac does himself. Nothing here has been submitted, deployed or announced.

## In order

1. **Create the Freemius product and membership plan.**
   - Product: **Cokama Spreadsheet Tables Pro** (slug `cokama-spreadsheet-tables-pro`, required free plugin `cokama-spreadsheet-tables`).
   - Pricing: one **Membership** plan called **Cokama All Access**, **$10 per year**, billed immediately, with a **30-day money-back** refund window.
   - No free plan and no trial.
   - Copy the Product ID and Public Key (starts with `pk_`) from the Freemius dashboard and paste them into `cokama-spreadsheet-tables-pro/config/freemius.php`, replacing `0000000` and `pk_0000000000000000000000000000000`.
   - Keep the Secret Key out of every plugin and repo. Freemius holds it on its servers.
   - Follow `cokama-spreadsheet-tables-pro/docs/freemius-setup.md` for the upload and test steps.

2. **Check the names.**
   - Proposed plugin slugs:
     - `cokama-spreadsheet-tables`
     - `cokama-timetables`
     - `cokama-stock-ticker`
     - `cokama-price-lists`
   - wordpress.org API returned 404 for all four slugs on 14 December 2026, so they are free.
   - wordpress.org search returned no exact display-name matches for **Cokama Spreadsheet Tables**, **Cokama Timetables**, **Cokama Stock Ticker** or **Cokama Price Lists**.
   - Existing Cokama plugins found: **Cokama Health Check** (`cokama-health-check`) and **Cokama Search & Replace** (`cokama-search-replace`), and the new names follow the same pattern.
   - Confirm you are happy with the four display names before submission.

3. **Read the four readmes.**
   - `cokama-spreadsheet-tables/readme.txt`
   - `cokama-timetables/readme.txt`
   - `cokama-stock-ticker/readme.txt`
   - `cokama-price-lists/readme.txt`

4. **Say go to deploy the cokama.com pages.**
   - Local branch: `cokama-import-tools-pages-1.2.21` in `www-cokama-new` (pushed only, not deployed).
   - It adds `/tools/cokama-spreadsheet-tables/`, `/tools/cokama-timetables/`, `/tools/cokama-stock-ticker/`, `/tools/cokama-price-lists/` and `/tools/all-access/`, plus four cards on `/tools/` and a DRAFT All Access terms page.
   - The four current zips were copied to `/wp-content/uploads/cokama-tools/<slug>.zip` on the local site. The live site will need the same zip copies as part of the deploy.
   - Review the desktop and phone screenshots in `launch/screens/` and `launch/cokama-pages-contact-sheet.png` before saying go.
   - The All Access buttons say **Coming soon** until the Freemius Product ID and Public Key exist. They are disabled on purpose.

5. **Submit to wordpress.org one at a time, in this order.**
   - Spreadsheet Tables
   - Timetables
   - Stock Ticker
   - Price Lists
   - Submit only after the current **Security Audit** review is finished.
   - Use the four zips in `~/Downloads/` (and rebuilt copies in the report below); do not submit the Pro plugin.

## Open blockers and decisions for Cormac

- **Freemius IDs are placeholders.** Until the Product ID and Public Key are pasted into `cokama-spreadsheet-tables-pro/config/freemius.php`, Pro runs in the "none" licence state and never contacts Freemius. The All Access buttons stay **Coming soon**.
- **Only Spreadsheet Tables Pro exists today.** Timetables Pro, Stock Ticker Pro and Price Lists Pro are future add-ons; All Access is described as including them when they arrive.
- **All Access terms page is a DRAFT placeholder.** It needs the solicitor's final wording before launch. The local page is `/tools/all-access/terms/`.
- **The cokama.com pages are local only.** They are committed and pushed on a branch, not deployed. No live site, SVN, wordpress.org or email has been touched.
- **Docker smoke is the cloud step.** Claude runs `bin/smoke-test.sh 7.4` and `8.4` after each push. It is not run on Cormac's Mac because Docker is not installed.
- **Screenshots were verified by DOM and computed-style assertions.** The contact sheets are ready for Cormac's visual review: `launch/cokama-pages-contact-sheet.png`, and each repo's `.wordpress-org/assets-contact-sheet.png` plus theme contact sheets.
