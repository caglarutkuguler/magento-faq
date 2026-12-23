<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Model;

use Magento\Framework\Exception\LocalizedException;
use Megventure\Faq\Model\Source\Category as CategorySource;

/**
 * The one rule about where an entry shows: a product, or categories, not both.
 *
 * Used by the entry form and by CSV import, so both refuse the same things.
 */
class ScopeValidator
{
    /**
     * @param CategorySource $categorySource
     */
    public function __construct(
        private readonly CategorySource $categorySource
    ) {
    }

    /**
     * Check the categories chosen for an entry and return them cleaned.
     *
     * @param int $productId
     * @param mixed $categoryIds Array, or a string separated by commas or vertical bars
     * @return int[]
     * @throws LocalizedException
     */
    public function validate(int $productId, $categoryIds): array
    {
        $ids = (new ProductScope())->cleanIds($categoryIds);
        if ($ids === []) {
            return [];
        }

        if ($productId > 0) {
            throw new LocalizedException(__(
                'Choose either a product or categories, not both. Set Product ID to 0 to limit the entry to categories.'
            ));
        }

        $unknown = array_diff($ids, $this->categorySource->getSelectableIds());
        if ($unknown !== []) {
            throw new LocalizedException(__(
                'Category %1 does not exist or is a root category.',
                implode(', ', $unknown)
            ));
        }

        return $ids;
    }
}
