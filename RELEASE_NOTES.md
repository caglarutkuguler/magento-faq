# Product FAQ for Magento 2 — Release notes

_Only customer-relevant changes are listed. Internal refactoring, tests and housekeeping are omitted._

## 1.2.1 — 2026-12-23

### Improved
- The FAQ page groups its entries as PrestaShop Product FAQ does: "Questions about the shop" (shared entries) first, then one group per category set, named after the entry's first category and ordered by category ID, then one group per product, named after the product and ordered by product ID, with a "Go to the product page" link. With several groups each is a collapsible row with its number of entries and the first group open; with one group the page is a plain list as before. Groups without entries are not shown
- Entries whose product is deleted, disabled or not in the store's website, and entries limited only to categories that no longer exist in the store, are left off the FAQ page (and so off its FAQPage markup in Megventure AI Visibility 1.4.6 and later)

## 1.2.0 — 2026-12-23

### New
- Entries can be limited to categories. An entry with Product ID 0 and one or more categories (new Categories field on the entry form) shows only on products in those categories. Membership is every category a product is assigned to, not only one; subcategories are not included by themselves
- New setting Stores > Configuration > MEG Venture > Product FAQ > Where it shows > Hide shared answers in these categories (per store view). Products in the chosen categories show their own entries and the entries limited to their categories, without the shared entries. The FAQ page is not affected
- Product page order: the product's own entries, then the entries limited to its categories, then the shared entries (each group by position, then ID). The FAQ page lists shared entries first, then the category entries grouped by their first category, then the product entries
- A product and categories cannot be chosen together: the form shows the message under Categories before it is sent, and the server refuses the same combination. Categories that do not exist and root categories are refused
- Grid: Categories column (category paths) with a category filter, and a Limited to categories column with a Yes/No filter
- Import / Export (Content > Elements > Product FAQ Import / Export, also a button on the grid): CSV export of every entry, one row per entry and store view with text of its own (entry_id, store_id, question, answer, product_id, category_ids, position, is_active), a sample file, and import with a check-only mode, row-by-row report and a spreadsheet formula guard
- Troubleshooting (Content > Elements > Product FAQ Troubleshooting, also a button on the grid): health checks (category table, settings per store view, entries pointing at deleted categories or products, entries without default text, AI Visibility version, theme) and a probe that lists what one product page shows and why
- `Model/EntryList` builds the lists for the product block and the FAQ page. Megventure AI Visibility 1.4.6 and later read their FAQPage markup from it, so the markup names the same entries in the same order as the page

## 1.1.6 — 2026-12-23

### Fixed
- Saving a new FAQ entry in Content > Elements > Product FAQ no longer fails with "The FAQ entry could not be saved: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'megventure_faq.MAX(position) + 1'". The query that finds the next free position now passes MAX(position) + 1 to the database as an expression, so new entries save on Magento 2.4.9
- A Position typed for a new entry is kept. Before, a new entry was always placed at the end of its list; it still is when the Position field is left empty
