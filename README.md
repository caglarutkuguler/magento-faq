# Megventure_Faq — Product FAQ for Magento 2

Questions and answers on your product pages, and on one page of their own at
`/faq`. Written for shops that would rather answer a question on the page than
in an email.

Free and open source (MIT), by [megventure.com](https://megventure.com).

## What it does

- **Shared entries** (product ID 0) appear on every product page — delivery,
  returns, payment: the questions that are the same whatever the customer is
  looking at.
- **Product entries** appear on that one product page only, above the shared
  ones.
- **Category entries** (product ID 0 with one or more categories) appear only on
  products in those categories, between the product's own entries and the
  shared ones. *Hide shared answers in these categories* leaves the shared
  entries out for products in the chosen categories — useful when one part of
  the catalogue needs its own set of answers. Subcategories are not included by
  themselves.
- **A FAQ page** at `/faq` lists everything you have published, grouped: questions
  about the shop, then each category set, then each product (with a link to
  its page). With a single group the page is a plain list. A search box
  filters the page in the browser (questions, answers and group titles).
- **Per store view text.** Each entry carries one question and answer per store
  view, with the default store's text as a fallback, so a shop in eight
  languages does not need eight sets of entries. Switch *Fall back to the
  default text* off to show, in each store view, only the entries translated
  for it (the website's default store view always shows the default text).

Everything is rendered server-side, in plain `<details>` elements with no
JavaScript. That matters twice over: a crawler that does not run scripts still
reads the answers, and so does an assistant summarising your page.

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6–2.4.9, PHP 8.1–8.5 (tested: 2.4.6-p15, 2.4.7-p10, 2.4.8-p5, 2.4.9 on PHP 8.5)

## Installing

From the zip:

```bash
cd <magento root>
unzip megventure-faq-<version>.zip -d app/code
bin/magento module:enable Megventure_Faq
bin/magento setup:upgrade
bin/magento cache:flush
```

In production mode, also run `bin/magento setup:di:compile` and
`bin/magento setup:static-content:deploy`.

## Using it

**Content → Product FAQ** lists your entries. Add one, write the question and
the answer, and leave Product ID at 0 unless the entry belongs to a single
product. To show an entry only in part of the catalogue, leave Product ID at 0
and choose its categories; an entry cannot have both a product and categories.

**Import / Export** (button on the grid) downloads every entry as CSV — one row
per entry and store view, with columns `entry_id, store_id, question, answer,
product_id, category_ids, position, is_active` — and imports the file back,
with a check-only mode and a row-by-row report. **Troubleshooting** checks the
installation and the settings, and shows what one product page lists and why.

**Stores → Configuration → MEG Venture → Product FAQ** controls where the
entries appear (including *Hide shared answers in these categories*), the
heading above them, whether the first one starts open, and whether a store view
without its own text falls back to the default.

The `/faq` page is created as a URL rewrite at install. If your shop already
has a CMS page on `/faq`, the rewrite is skipped and your page is left alone —
turn the FAQ page off in the configuration, or free the URL, if you want ours.

## Structured data

This module deliberately emits no `FAQPage` markup. Our
[AI Visibility Toolkit](https://megventure.com/en/magento-modules/) reads these
entries and publishes the schema alongside the rest of a shop's structured
data, which keeps one module in charge of what search engines and assistants
are told. Install both and it happens on its own; install this one alone and
you still get the content, just without the markup. AI Visibility 1.4.6 and
later take the list from this module (`Model/EntryList`), so the markup follows
category entries and hidden shared answers exactly as the page does.

Note that Google retired FAQ rich results in May 2026. The markup is still
valid schema and is still read by other consumers — it just no longer wins you
stars in Google's results.

## Uninstalling

```bash
bin/magento module:disable Megventure_Faq
bin/magento setup:upgrade
```

Your entries stay in the database. To remove them as well, run
`bin/magento module:uninstall Megventure_Faq --remove-data`.

## Support

info@megventure.com — or open an issue on the repository.

Hyvä-only layout files give the FAQ page a one-column layout and a small stylesheet for the answer typography. No hard dependency on Hyvä; Luma is unchanged.

## Licence

MIT. See LICENSE.txt.
