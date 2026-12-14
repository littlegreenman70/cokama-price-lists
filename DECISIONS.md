# Decisions: Cokama Price Lists

- **Sections and items live in one post meta value.** A menu is a small ordered document. A custom table would add migrations without helping a typical café list. The house rule asks for a note: post meta is the simpler store.
- **CSV only, no PhpSpreadsheet.** The free plugin imports CSV through `cokama-import-core`. Leaving the spreadsheet engine out keeps the wordpress.org zip small. Excel import is left for a later add-on.
- **Price text is parsed, then stored as kind plus amount.** The editor accepts `4.50`, `POA` and `from 3.20`. CSV import uses the same parser, including `€1.234,50`.
- **Currency defaults follow the locale, then WooCommerce.** Plugin settings and a per-list override win after that, so a hall in Ireland and a site that already set WooCommerce both start from the format visitors expect.
- **The dotted leader is `aria-hidden`.** Screen readers hear the name and the price. On a narrow screen the leader hides and the price drops under the name.
- **Tags always include text.** The icon is decorative. Colour is never the only signal.
- **One Pro sentence in the readme and one dismissible link on our screens.** The free plugin has no licence code and no locked controls.
- **CI drops the Microsoft apt index before installing Subversion.** GitHub `ubuntu-latest` fails `apt-get update` on that 403 index.
- **Docker smoke is left for Claude.** Docker is not installed on this Mac. The local smoke runs on www.cokama.new.
- **Screen and action links add the nonce with `add_query_arg`.** This local WordPress returns `esc_html()` from `wp_nonce_url()`, so a redirect built from that helper arrived with `&amp;` and the editor never opened. The same raw URL is safe in an `href` because the template escapes it.
- **The tag legend and allergen key list each value once.** Repeating Milk on every drink made the key unreadable.
- **Elementor page setup clears the element cache.** Elementor keeps rendered HTML, so updating the widget settings without clearing that cache left the front page empty.
- 2026-12-14: Theme differences are expressed only through shared tokens and a few theme-scoped rules, so all six stay free and identical in name to the family.
- 2026-12-14: Allergen numbers have a visible muted label and numeric key; screen readers hear the same words as sighted visitors.
- 2026-12-14: Cards use a stacked name/prices block and `min-height` plus stretch grid rows for equal height; prices keep their middle dot separator.
- 2026-12-14: Screenshot 2 uses a 1280x900 viewport and screenshot 7 targets the Elementor editor with the widget selected, hiding Elementor's licence bar in capture CSS only.
