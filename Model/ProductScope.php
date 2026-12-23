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
 * Which entries a product page lists, and in which order, as SQL.
 *
 * Three groups, in this order:
 * 1. the product's own entries;
 * 2. entries with product ID 0 limited to a category the product is in;
 * 3. shared entries (product ID 0, no categories), unless shared entries are
 *    switched off or the product is in a category where they are hidden.
 *
 * Membership is read from catalog_category_product, so every category a
 * product is assigned to counts, not only one of them. Subcategories are not
 * included by themselves. Within a group, entries sort by position, then id.
 *
 * No state and no dependencies: the product block and the AI Visibility
 * markup reach this through EntryList, so the page and its structured data
 * list the same entries in the same order.
 */
class ProductScope
{
    /**
     * The WHERE clause for one product page.
     *
     * @param string $categoryTable megventure_faq_category, with any table prefix
     * @param string $categoryProductTable catalog_category_product, with any table prefix
     * @param int $productId
     * @param bool $includeShared Include shared entries on product pages
     * @param int[] $hiddenCategoryIds Hide shared answers in these categories
     * @return string
     */
    public function where(
        string $categoryTable,
        string $categoryProductTable,
        int $productId,
        bool $includeShared,
        array $hiddenCategoryIds
    ): string {
        $parts = [
            'main_table.product_id = ' . $productId,
            '(main_table.product_id = 0 AND EXISTS (SELECT 1 FROM ' . $this->quote($categoryTable) . ' AS mfc'
                . ' INNER JOIN ' . $this->quote($categoryProductTable) . ' AS mcp ON mcp.category_id = mfc.category_id'
                . ' WHERE mfc.entity_id = main_table.entity_id AND mcp.product_id = ' . $productId . '))',
        ];

        if ($includeShared) {
            $shared = 'main_table.product_id = 0 AND ' . $this->noCategory($categoryTable);
            $hidden = $this->cleanIds($hiddenCategoryIds);
            if ($hidden !== []) {
                $shared .= ' AND NOT EXISTS (SELECT 1 FROM ' . $this->quote($categoryProductTable) . ' AS mch'
                    . ' WHERE mch.product_id = ' . $productId
                    . ' AND mch.category_id IN (' . implode(',', $hidden) . '))';
            }
            $parts[] = '(' . $shared . ')';
        }

        return '(' . implode(' OR ', $parts) . ')';
    }

    /**
     * ORDER BY terms for a product page: own entries, category entries, shared entries.
     *
     * @param string $categoryTable
     * @return string[]
     */
    public function order(string $categoryTable): array
    {
        return [
            'main_table.product_id = 0 ASC',
            $this->noCategory($categoryTable) . ' ASC',
            'main_table.position ASC',
            'main_table.entity_id ASC',
        ];
    }

    /**
     * ORDER BY terms for the FAQ page: shared entries, then each category's entries, then product entries.
     *
     * MySQL sorts NULL first, so an entry without categories (NULL) comes
     * before the category entries, which follow grouped by their first category.
     *
     * @param string $categoryTable
     * @return string[]
     */
    public function pageOrder(string $categoryTable): array
    {
        return [
            'main_table.product_id != 0 ASC',
            '(SELECT MIN(mfo.category_id) FROM ' . $this->quote($categoryTable) . ' AS mfo'
                . ' WHERE mfo.entity_id = main_table.entity_id) ASC',
            'main_table.product_id ASC',
            'main_table.position ASC',
            'main_table.entity_id ASC',
        ];
    }

    /**
     * True for an entry that is not limited to any category.
     *
     * @param string $categoryTable
     * @return string
     */
    public function noCategory(string $categoryTable): string
    {
        return 'NOT EXISTS (SELECT 1 FROM ' . $this->quote($categoryTable) . ' AS mfn'
            . ' WHERE mfn.entity_id = main_table.entity_id)';
    }

    /**
     * Positive, unique integer ids, in the order given.
     *
     * @param mixed $ids An array, or a string separated by commas, vertical bars or spaces
     * @return int[]
     */
    public function cleanIds($ids): array
    {
        if (is_string($ids) || is_int($ids)) {
            $ids = preg_split('/[\s,|;]+/', trim((string) $ids)) ?: [];
        }
        if (!is_array($ids)) {
            return [];
        }

        $out = [];
        foreach ($ids as $id) {
            if (is_scalar($id) && preg_match('/^\d+$/', trim((string) $id)) && (int) $id > 0) {
                $out[(int) $id] = (int) $id;
            }
        }

        return array_values($out);
    }

    /**
     * Quote a table name.
     *
     * @param string $table
     * @return string
     */
    private function quote(string $table): string
    {
        return '`' . str_replace('`', '``', $table) . '`';
    }
}
