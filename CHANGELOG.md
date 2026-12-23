# Changelog

All notable changes to Megventure_Faq are recorded here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[semantic versioning](https://semver.org/).

## [1.2.2] — 2026-12-23

### Added
- Search box on the FAQ page, as in PrestaShop Product FAQ: it searches the questions, the answers and the group titles (a matching shop, category or product title brings its whole group), case-insensitive, from 2 characters. Matches are highlighted; up to 10 matching answers open; groups with a match open and show how many matched, the others hide; "No results. Try a different word, or clear the search to see every question." when nothing matches. Clearing the box restores the page as it was. The search is kept in the address (`?q=`) and applied when the page is opened with it.
- The search runs in the browser only, on the page as the server sent it, in plain JavaScript (no RequireJS, jQuery or Alpine), so it works the same on Luma and Hyva. The page's HTML list and the FAQPage markup do not change. Without JavaScript the box is not shown and the full list stays.

### Notes
- New file `view/frontend/web/js/faq-search.js`, loaded by `faq-page.phtml` only when the page has entries. Run `setup:static-content:deploy` in production mode.
- New texts in 9 languages.

## [1.2.1] — 2026-12-23

### Changed
- The FAQ page groups its entries as PrestaShop Product FAQ does: "Questions about the shop" (shared entries) first, then one group per category set, named after the entry's first category and ordered by category ID, then one group per product, named after the product and ordered by product ID, with a "Go to the product page" link. With several groups each is a collapsible row with its number of entries and the first group open; with one group the page is a plain list as before. Groups without entries are not shown.
- Entries whose product is deleted, disabled or not in the store's website, and entries limited only to categories that no longer exist in the store, are left off the FAQ page (and so off its FAQPage markup in Megventure AI Visibility 1.4.6 and later).

### Notes
- New template `faq-page.phtml` for the FAQ page; the product block keeps `entries.phtml`. A theme that overrides `Megventure_Faq::entries.phtml` for the FAQ page needs the same override for `faq-page.phtml`.
- `Model/EntryList::faqPageGroups()` builds the groups; `forFaqPage()` returns their entries in page order, so the FAQPage markup lists the same questions in the same order. `EntryList` receives more dependencies: run `setup:di:compile` in production mode.
- New texts in 9 languages.

## [1.2.0] — 2026-12-23

### Added
- Entries can be limited to categories. An entry with Product ID 0 and one or more categories (new Categories field on the entry form) shows only on products in those categories. Membership is every category a product is assigned to, not only one; subcategories are not included by themselves.
- New setting Stores > Configuration > MEG Venture > Product FAQ > Where it shows > Hide shared answers in these categories (per store view). Products in the chosen categories show their own entries and the entries limited to their categories, without the shared entries. The FAQ page is not affected.
- Product page order: the product's own entries, then the entries limited to its categories, then the shared entries (each group by position, then ID). The FAQ page lists shared entries first, then the category entries grouped by their first category, then the product entries.
- A product and categories cannot be chosen together: the form shows the message under Categories before it is sent, and the server refuses the same combination. Categories that do not exist and root categories are refused.
- Grid: Categories column (category paths) with a category filter, and a Limited to categories column with a Yes/No filter.
- Import / Export (Content > Elements > Product FAQ Import / Export, also a button on the grid): CSV export of every entry, one row per entry and store view with text of its own (entry_id, store_id, question, answer, product_id, category_ids, position, is_active), a sample file, and import with a check-only mode, row-by-row report and a spreadsheet formula guard.
- Troubleshooting (Content > Elements > Product FAQ Troubleshooting, also a button on the grid): health checks (category table, settings per store view, entries pointing at deleted categories or products, entries without default text, AI Visibility version, theme) and a probe that lists what one product page shows and why.
- `Model/EntryList` builds the lists for the product block and the FAQ page. Megventure AI Visibility 1.4.6 and later read their FAQPage markup from it, so the markup names the same entries in the same order as the page.

### Fixed
- The Question filter of the grid (Content > Elements > Product FAQ) no longer fails with "Column 'question' in where clause is ambiguous"; it filters on the default text the grid shows.

### Notes
- New table `megventure_faq_category` (declarative schema) and data patch `EnableCategoryScope`, which switches category limits on after setup:upgrade. Until the patch has run, the storefront makes the same queries as 1.1.6, so copying the files before setup:upgrade changes nothing on product pages.
- Constructor changes (`Block\ProductFaq`, `Block\FaqPage`, `Controller\Adminhtml\Entry\Save`, `Model\Entry\DataProvider`): run `setup:di:compile` in production mode. `Collection::addProductFilter()` is kept for other callers.
- New texts in 9 languages.

## [1.1.6] — 2026-12-23

### Fixed
- Saving a new FAQ entry in Content > Elements > Product FAQ no longer fails with "The FAQ entry could not be saved: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'megventure_faq.MAX(position) + 1'". The query that finds the next free position now passes MAX(position) + 1 to the database as an expression, so new entries save on Magento 2.4.9.
- A Position typed for a new entry is kept. Before, a new entry was always placed at the end of its list; it still is when the Position field is left empty.

### Notes
- Adobe Commerce Marketplace technical review (Magento 2.4.9 Open Source and Adobe Commerce, PHP 8.5) reported that a valid new entry did not save. Reproduced on 2.4.9 / PHP 8.5 with 1.1.5; fixed and tested with 1.1.6.

## [1.1.5] — 2026-12-17

### Fixed
- Stores > Configuration no longer fails with an error page (HTTP 500) when Product FAQ is the only MEG Venture extension in the store. The Product FAQ settings were placed under the MEG Venture tab, but only the other MEG Venture extensions defined that tab, so a store without them could not open the Configuration page. Product FAQ now defines the tab itself, with the same name and position as the other MEG Venture extensions; the Configuration page and Stores > Configuration > MEG Venture > Product FAQ open with or without other MEG Venture extensions.

### Notes
- Adobe Commerce Marketplace technical review (Magento Open Source 2.4.9, PHP 8.5) reported `Warning: Undefined array key "id"` in `Magento\Config\Model\Config\Structure\Element\Iterator` line 63. Reproduced on 2.4.9 / PHP 8.5 with Product FAQ alone; after the fix the Configuration page and the Product FAQ section load (HTTP 200), alone and together with 13 other MEG Venture extensions.

## [1.1.4] — 2026-12-13

### Fixed
- "Fall back to the default text" (Stores > Configuration > MEG Venture > Product FAQ > Display) now works. It had no effect: every store view always showed the default text for entries without a translation. With it off, a store view shows only the entries that have a question of its own; an entry without its own text is left out (no empty row, no default-language text). Each website's default store view, and a shop with a single store view, always shows the default text, because there it is the store's own text. On by default, as before, so nothing changes unless the setting was switched off.
- The product page block and the FAQ page both follow the setting. `Config::useDefaultText()` is public, so Megventure AI Visibility (1.4.5 and later) marks up the same entries the page shows.

### Notes
- `Collection::addStoreText()` takes an optional second argument (`$fallbackToDefault`, default `true`); existing callers are unchanged. `Config` now also receives the store manager.
- The setting's comment in the admin mentions the default store view (9 languages).

## [1.1.3] — 2026-12-13

### Changed
- PHP 8.5 support: the PHP requirement is now 8.1–8.5 (code checked on PHP 8.5).

## [1.1.2] — 2026-12-06

### Changed
- PHP 8.1 support (Magento 2.4.6); compatibility statement: Magento Open Source / Adobe Commerce 2.4.6–2.4.8, PHP 8.1–8.4 (tested: 2.4.6-p15, 2.4.7-p10, 2.4.8-p5).

## [1.1.1] — 2026-11-24

### Fixed
- A store view added after installation (a second storefront on another theme) answered 404 on /faq. The address is now published for new store views as they are created.

## [1.1.0] — 2026-11-24

### Added
- Hyvä compatibility: FAQ page uses a one-column layout; heading, answer and link styles restated for Hyvä.

## [1.0.2] - 2026-11-23

### Fixed

- The New FAQ Entry admin page rendered blank: its layout handle file is now named after the real action (`megventure_faq_entry_new`).

## [1.0.1] — 2026-09-02

### Fixed

- **The /faq rewrite deleted other modules' rewrites.** It was stored under
  the entity type Magento shares between modules, and Magento's rewrite save
  removes every row matching the entity type, entity id and store it writes —
  so installing this module deleted any rewrite another module had put there.
  Our own AI Visibility Toolkit lost its /llms.txt this way, silently: the URL
  simply started answering 404. The rewrite now lives under a type only this
  module writes, and upgrading moves the existing row across.

## [1.0.0] — 2026-09-02

First release: the Magento port of our PrestaShop `megfaq` module.

### Added

- FAQ entries, each with a question and an answer, stored per store view with
  the default store's text as a fallback.
- Shared entries (product ID 0) on every product page, and entries attached to
  a single product, which sort above the shared ones.
- A FAQ page at `/faq`, published through a URL rewrite that steps aside if the
  shop already has a page on that path.
- Admin management under Content → Product FAQ: a grid, an entry form, and a
  store-view switcher.
- Configuration under Stores → Configuration → Megventure → Product FAQ: where
  the entries show, the heading, whether the first entry starts open, and
  whether to fall back to the default text.
- Storefront output in the browser's own expandable details element, rendered
  server-side with no JavaScript, and a small stylesheet so it reads as an
  openable list on a theme that leaves that element at the browser default.
- Translations for English, Turkish, German, French, Spanish, Italian, Dutch,
  Polish and Portuguese.
