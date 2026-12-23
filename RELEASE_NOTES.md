# Product FAQ for Magento 2 — Release notes

_Only customer-relevant changes are listed. Internal refactoring, tests and housekeeping are omitted._

## 1.1.6 — 2026-12-23

### Fixed
- Saving a new FAQ entry in Content > Elements > Product FAQ no longer fails with "The FAQ entry could not be saved: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'megventure_faq.MAX(position) + 1'". The query that finds the next free position now passes MAX(position) + 1 to the database as an expression, so new entries save on Magento 2.4.9
- A Position typed for a new entry is kept. Before, a new entry was always placed at the end of its list; it still is when the Position field is left empty

## 1.1.5 — 2026-12-17

### Fixed
- Stores > Configuration no longer fails with an error page (HTTP 500) when Product FAQ is the only MEG Venture extension in the store. The Product FAQ settings were placed under the MEG Venture tab, but only the other MEG Venture extensions defined that tab, so a store without them could not open the Configuration page. Product FAQ now defines the tab itself, with the same name and position as the other MEG Venture extensions; the Configuration page and Stores > Configuration > MEG Venture > Product FAQ open with or without other MEG Venture extensions

## 1.1.4 — 2026-12-13

### Fixed
- "Fall back to the default text" (Stores > Configuration > MEG Venture > Product FAQ > Display) now works. It had no effect: every store view always showed the default text for entries without a translation. With it off, a store view shows only the entries that have a question of its own; an entry without its own text is left out (no empty row, no default-language text). Each website's default store view, and a shop with a single store view, always shows the default text, because there it is the store's own text. On by default, as before, so nothing changes unless the setting was switched off

## 1.1.3 — 2026-12-13

### Improved
- PHP 8.5 support: the PHP requirement is now 8.1–8.5 (code checked on PHP 8.5)
