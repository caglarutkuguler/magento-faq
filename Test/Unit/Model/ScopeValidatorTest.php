<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Test\Unit\Model;

use Magento\Framework\Exception\LocalizedException;
use Megventure\Faq\Model\ScopeValidator;
use Megventure\Faq\Model\Source\Category;
use PHPUnit\Framework\TestCase;

/**
 * A product, or categories, not both.
 */
class ScopeValidatorTest extends TestCase
{
    /**
     * @var ScopeValidator
     */
    private ScopeValidator $validator;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $source = $this->createMock(Category::class);
        $source->method('getSelectableIds')->willReturn([3, 4, 41]);
        $this->validator = new ScopeValidator($source);
    }

    /**
     * No categories is always fine.
     *
     * @return void
     */
    public function testNoCategories(): void
    {
        $this->assertSame([], $this->validator->validate(98, []));
        $this->assertSame([], $this->validator->validate(0, ''));
    }

    /**
     * Categories on a shared entry are cleaned and kept.
     *
     * @return void
     */
    public function testCategoriesOnSharedEntry(): void
    {
        $this->assertSame([41, 3], $this->validator->validate(0, ['41', '3', '41']));
        $this->assertSame([3, 4], $this->validator->validate(0, '3|4'));
    }

    /**
     * A product and categories together are refused.
     *
     * @return void
     */
    public function testProductAndCategories(): void
    {
        $this->expectException(LocalizedException::class);
        $this->validator->validate(98, [41]);
    }

    /**
     * A root or unknown category is refused.
     *
     * @return void
     */
    public function testUnknownCategory(): void
    {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Category 2, 999 does not exist or is a root category.');
        $this->validator->validate(0, [2, 3, 999]);
    }
}
