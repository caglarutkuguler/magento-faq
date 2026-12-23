<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Test\Unit\Model;

use Megventure\Faq\Model\Entry;
use Megventure\Faq\Model\FaqPageGroups;
use PHPUnit\Framework\TestCase;

/**
 * FAQ page groups: shared, category sets, products, as PrestaShop Product FAQ 1.5.0.
 */
class FaqPageGroupsTest extends TestCase
{
    /**
     * An entry stand-in.
     *
     * @param int $id
     * @param int $productId
     * @param int $position
     * @return Entry
     */
    private function entry(int $id, int $productId, int $position): Entry
    {
        $entry = $this->createMock(Entry::class);
        $entry->method('getId')->willReturn($id);
        $entry->method('getProductId')->willReturn($productId);
        $entry->method('getPosition')->willReturn($position);

        return $entry;
    }

    /**
     * Ids per group.
     *
     * @param array $groups
     * @return array
     */
    private function ids(array $groups): array
    {
        $out = [];
        foreach ($groups as $group) {
            $out[$group['key']] = array_map(static fn ($e): int => (int) $e->getId(), $group['entries']);
        }

        return $out;
    }

    /**
     * Group order, titles, links and the order inside a group.
     *
     * @return void
     */
    public function testGroups(): void
    {
        $entries = [
            $this->entry(1, 0, 20), $this->entry(2, 0, 10),
            $this->entry(3, 0, 5), $this->entry(4, 0, 1), $this->entry(5, 0, 7),
            $this->entry(6, 9, 1), $this->entry(7, 4, 2), $this->entry(8, 4, 1),
        ];
        $map = [3 => [41], 4 => [52, 41], 5 => [38]];
        $groups = (new FaqPageGroups())->build(
            $entries,
            $map,
            [38 => 'Magento 2 extensions', 41 => 'Shipping', 52 => 'Payment'],
            [4 => ['name' => 'Product four', 'url' => 'https://x/p4'], 9 => ['name' => 'Product nine', 'url' => '']],
            'Questions about the shop'
        );

        $this->assertSame(
            ['0' => [2, 1], 'c38' => [5], 'c41' => [4, 3], '4' => [8, 7], '9' => [6]],
            $this->ids($groups)
        );
        $this->assertSame(
            ['Questions about the shop', 'Magento 2 extensions', 'Shipping', 'Product four', 'Product nine'],
            array_column($groups, 'title')
        );
        $this->assertSame(['', '', '', 'https://x/p4', ''], array_column($groups, 'url'));
        $this->assertSame([2, 1, 5, 4, 3, 8, 7, 6], array_map(
            static fn ($e): int => (int) $e->getId(),
            (new FaqPageGroups())->flatten($groups)
        ));
    }

    /**
     * Gone categories and products: the first category that exists names the group; nothing left, no entry.
     *
     * @return void
     */
    public function testMissingCategoriesAndProducts(): void
    {
        $entries = [$this->entry(1, 0, 1), $this->entry(2, 0, 1), $this->entry(3, 77, 1)];
        $groups = (new FaqPageGroups())->build(
            $entries,
            [1 => [5, 12], 2 => [6]],
            [12 => 'Twelve'],
            [],
            'Shared'
        );

        $this->assertSame(['c12' => [1]], $this->ids($groups));
    }

    /**
     * No entries, no groups; no shared entries, no shared heading.
     *
     * @return void
     */
    public function testEmpty(): void
    {
        $this->assertSame([], (new FaqPageGroups())->build([], [], [], [], 'Shared'));
        $products = [3 => ['name' => 'P', 'url' => '']];
        $groups = (new FaqPageGroups())->build([$this->entry(1, 3, 1)], [], [], $products, 'S');
        $this->assertSame(['3'], array_column($groups, 'key'));
    }
}
