# Product FAQ for Magento 2 — Release notes

_Only customer-relevant changes are listed. Internal refactoring, tests and housekeeping are omitted._

## 1.1.4 — 2026-12-13

### Fixed
- "Fall back to the default text" (Stores > Configuration > MEG Venture > Product FAQ > Display) now works. It had no effect: every store view always showed the default text for entries without a translation. With it off, a store view shows only the entries that have a question of its own; an entry without its own text is left out (no empty row, no default-language text). Each website's default store view, and a shop with a single store view, always shows the default text, because there it is the store's own text. On by default, as before, so nothing changes unless the setting was switched off

## 1.1.3 — 2026-12-13

### Improved
- PHP 8.5 support: the PHP requirement is now 8.1–8.5 (code checked on PHP 8.5)

## 1.1.2 — 2026-12-06

### Improved
- PHP 8.1 support (Magento 2.4.6); compatibility statement: Magento Open Source / Adobe Commerce 2.4.6–2.4.8, PHP 8.1–8.4 (tested: 2.4.6-p15, 2.4.7-p10, 2.4.8-p5)
