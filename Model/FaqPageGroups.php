<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Model;

/**
 * Sorts the FAQ page's entries into the groups the page shows, as PrestaShop Product FAQ 1.5.0 does.
 *
 * 1. Shared entries (product ID 0, no categories), under "Questions about the shop".
 * 2. One group per category set, named after the entry's first category
 *    (lowest category ID that still exists in this store), groups ordered by
 *    that category ID. An entry whose categories are all gone is left out.
 * 3. One group per product, named after the product and ordered by product
 *    ID. An entry whose product is deleted, disabled or not in this website
 *    is left out.
 *
 * Within a group entries keep position, then ID. Groups without entries are
 * not made, so an empty category or product never gets a heading.
 *
 * No dependencies: EntryList reads the names and hands them in, which keeps
 * this testable and keeps the page and its FAQPage markup on one list.
 */
class FaqPageGroups
{
    public const SHARED_KEY = '0';

    /**
     * Build the groups.
     *
     * @param Entry[] $entries Published entries with text, in any order
     * @param array $categoryMap Entry ID => category IDs it is limited to
     * @param array $categoryNames Category ID => name, only categories that exist in this store
     * @param array $products Product ID => ['name' => string, 'url' => string], only products shown in this store
     * @param string $sharedTitle Title of the shared group
     * @return array List of ['key' => string, 'title' => string, 'url' => string, 'entries' => Entry[]]
     */
    public function build(
        array $entries,
        array $categoryMap,
        array $categoryNames,
        array $products,
        string $sharedTitle
    ): array {
        $shared = [];
        $byCategory = [];
        $byProduct = [];

        foreach ($entries as $entry) {
            $productId = $entry->getProductId();
            if ($productId > 0) {
                if (isset($products[$productId])) {
                    $byProduct[$productId][] = $entry;
                }
                continue;
            }

            $categories = $categoryMap[(int) $entry->getId()] ?? [];
            if ($categories === []) {
                $shared[] = $entry;
                continue;
            }

            $first = $this->firstExisting($categories, $categoryNames);
            if ($first !== null) {
                $byCategory[$first][] = $entry;
            }
        }

        ksort($byCategory);
        ksort($byProduct);

        $groups = [];
        if ($shared !== []) {
            $groups[] = $this->group(self::SHARED_KEY, $sharedTitle, '', $shared);
        }
        foreach ($byCategory as $categoryId => $list) {
            $groups[] = $this->group('c' . $categoryId, (string) $categoryNames[$categoryId], '', $list);
        }
        foreach ($byProduct as $productId => $list) {
            $groups[] = $this->group(
                (string) $productId,
                (string) $products[$productId]['name'],
                (string) ($products[$productId]['url'] ?? ''),
                $list
            );
        }

        return $groups;
    }

    /**
     * Every entry of the groups, in page order.
     *
     * @param array $groups
     * @return Entry[]
     */
    public function flatten(array $groups): array
    {
        $out = [];
        foreach ($groups as $group) {
            foreach ($group['entries'] as $entry) {
                $out[] = $entry;
            }
        }

        return $out;
    }

    /**
     * The lowest category ID of the entry that still exists in this store.
     *
     * @param int[] $categories
     * @param array $categoryNames
     * @return int|null
     */
    private function firstExisting(array $categories, array $categoryNames): ?int
    {
        $ids = array_map('intval', $categories);
        sort($ids);
        foreach ($ids as $id) {
            if (isset($categoryNames[$id])) {
                return $id;
            }
        }

        return null;
    }

    /**
     * One group, its entries by position, then ID.
     *
     * @param string $key
     * @param string $title
     * @param string $url
     * @param Entry[] $entries
     * @return array
     */
    private function group(string $key, string $title, string $url, array $entries): array
    {
        usort(
            $entries,
            static fn (Entry $a, Entry $b): int => [$a->getPosition(), (int) $a->getId()]
                <=> [$b->getPosition(), (int) $b->getId()]
        );

        return ['key' => $key, 'title' => $title, 'url' => $url, 'entries' => $entries];
    }
}
