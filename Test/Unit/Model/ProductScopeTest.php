<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Test\Unit\Model;

use Megventure\Faq\Model\ProductScope;
use PHPUnit\Framework\TestCase;

/**
 * The SQL that decides which entries a product page lists.
 */
class ProductScopeTest extends TestCase
{
    private const CAT = 'megventure_faq_category';
    private const CCP = 'catalog_category_product';

    /**
     * Own entries and category entries always; shared entries only when allowed.
     *
     * @return void
     */
    public function testGroupsWithSharedOn(): void
    {
        $sql = (new ProductScope())->where(self::CAT, self::CCP, 98, true, []);

        $this->assertStringStartsWith('(main_table.product_id = 98 OR ', $sql);
        $this->assertStringContainsString(
            'INNER JOIN `catalog_category_product` AS mcp ON mcp.category_id = mfc.category_id',
            $sql
        );
        $this->assertStringContainsString('mcp.product_id = 98', $sql);
        $this->assertStringContainsString(
            '(main_table.product_id = 0 AND NOT EXISTS (SELECT 1 FROM `megventure_faq_category` AS mfn',
            $sql
        );
        $this->assertStringNotContainsString('mch.category_id IN', $sql);
    }

    /**
     * Shared entries off: the category entries stay, the shared group goes.
     *
     * @return void
     */
    public function testSharedOffKeepsCategoryEntries(): void
    {
        $sql = (new ProductScope())->where(self::CAT, self::CCP, 98, false, [38]);

        $this->assertStringContainsString('mcp.product_id = 98', $sql);
        $this->assertStringNotContainsString('NOT EXISTS', $sql);
        $this->assertSame(1, substr_count($sql, ' OR '));
    }

    /**
     * Hidden categories exclude the shared group for products in them.
     *
     * @return void
     */
    public function testHiddenCategories(): void
    {
        $sql = (new ProductScope())->where(self::CAT, self::CCP, 7, true, ['41', 38, 38, 0, 'x', -3]);

        $this->assertStringContainsString(
            'AND NOT EXISTS (SELECT 1 FROM `catalog_category_product` AS mch'
            . ' WHERE mch.product_id = 7 AND mch.category_id IN (41,38)))',
            $sql
        );
    }

    /**
     * Product page order: own entries, category entries, shared entries, then position and id.
     *
     * @return void
     */
    public function testOrder(): void
    {
        $order = (new ProductScope())->order(self::CAT);

        $this->assertSame('main_table.product_id = 0 ASC', $order[0]);
        $this->assertStringStartsWith('NOT EXISTS (SELECT 1 FROM `megventure_faq_category` AS mfn', $order[1]);
        $this->assertStringEndsWith(' ASC', $order[1]);
        $this->assertSame(['main_table.position ASC', 'main_table.entity_id ASC'], array_slice($order, 2));
    }

    /**
     * FAQ page order: shared, then category entries by their first category, then product entries.
     *
     * @return void
     */
    public function testPageOrder(): void
    {
        $order = (new ProductScope())->pageOrder(self::CAT);

        $this->assertSame('main_table.product_id != 0 ASC', $order[0]);
        $this->assertStringContainsString('MIN(mfo.category_id)', $order[1]);
        $this->assertSame('main_table.product_id ASC', $order[2]);
        $this->assertCount(5, $order);
    }

    /**
     * Ids from a form, a setting or a CSV cell.
     *
     * @return void
     */
    public function testCleanIds(): void
    {
        $this->assertSame([12, 15], (new ProductScope())->cleanIds('12|15'));
        $this->assertSame([12, 15], (new ProductScope())->cleanIds('12, 15,12'));
        $this->assertSame([3, 4], (new ProductScope())->cleanIds(['3', 4, '', '0', 'a', '4']));
        $this->assertSame([], (new ProductScope())->cleanIds(''));
        $this->assertSame([], (new ProductScope())->cleanIds(null));
        $this->assertSame([9], (new ProductScope())->cleanIds(9));
    }

    /**
     * A table prefix with a backtick cannot break out of the quoted name.
     *
     * @return void
     */
    public function testTableNameIsQuoted(): void
    {
        $this->assertStringContainsString('`a``b`', (new ProductScope())->noCategory('a`b'));
    }
}
