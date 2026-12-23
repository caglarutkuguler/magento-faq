<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Model;

use Magento\Framework\Model\AbstractModel;
use Megventure\Faq\Api\Data\EntryInterface;
use Megventure\Faq\Model\ResourceModel\Entry as EntryResource;

/**
 * One FAQ entry.
 *
 * The question and answer are not columns on this row: they live per store
 * view in megventure_faq_value and are attached by the resource model when an
 * entry is loaded for a particular store.
 */
class Entry extends AbstractModel implements EntryInterface
{
    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init(EntryResource::class);
    }

    /**
     * @inheritDoc
     */
    public function getProductId(): int
    {
        return (int) $this->getData(self::PRODUCT_ID);
    }

    /**
     * @inheritDoc
     */
    public function setProductId(int $productId): self
    {
        return $this->setData(self::PRODUCT_ID, $productId);
    }

    /**
     * @inheritDoc
     */
    public function getPosition(): int
    {
        return (int) $this->getData(self::POSITION);
    }

    /**
     * @inheritDoc
     */
    public function setPosition(int $position): self
    {
        return $this->setData(self::POSITION, $position);
    }

    /**
     * @inheritDoc
     */
    public function isActive(): bool
    {
        return (bool) $this->getData(self::IS_ACTIVE);
    }

    /**
     * @inheritDoc
     */
    public function setIsActive(bool $isActive): self
    {
        return $this->setData(self::IS_ACTIVE, $isActive);
    }

    /**
     * @inheritDoc
     */
    public function getQuestion(): string
    {
        return trim((string) $this->getData(self::QUESTION));
    }

    /**
     * @inheritDoc
     */
    public function setQuestion(string $question): self
    {
        return $this->setData(self::QUESTION, $question);
    }

    /**
     * @inheritDoc
     */
    public function getAnswer(): string
    {
        return trim((string) $this->getData(self::ANSWER));
    }

    /**
     * @inheritDoc
     */
    public function setAnswer(string $answer): self
    {
        return $this->setData(self::ANSWER, $answer);
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): ?string
    {
        $value = $this->getData(self::CREATED_AT);

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function getUpdatedAt(): ?string
    {
        $value = $this->getData(self::UPDATED_AT);

        return $value === null ? null : (string) $value;
    }

    /**
     * Whether this entry is not attached to one product (product ID 0).
     *
     * Such an entry shows on every product page, or, when it is limited to
     * categories, on the products in those categories.
     *
     * @return bool
     */
    public function isShared(): bool
    {
        return $this->getProductId() === 0;
    }

    /**
     * Categories the entry is limited to; empty when it is not limited.
     *
     * @return int[]
     */
    public function getCategoryIds(): array
    {
        return (new ProductScope())->cleanIds($this->getData(self::CATEGORY_IDS) ?? []);
    }

    /**
     * Limit the entry to these categories; an empty list removes the limit.
     *
     * Only an entry with product ID 0 can be limited; the resource model
     * clears the list for an entry attached to a product.
     *
     * @param int[] $categoryIds
     * @return $this
     */
    public function setCategoryIds(array $categoryIds): self
    {
        return $this->setData(self::CATEGORY_IDS, (new ProductScope())->cleanIds($categoryIds));
    }

    /**
     * Whether the entry shows only on products in some categories.
     *
     * @return bool
     */
    public function isCategoryLimited(): bool
    {
        return $this->isShared() && $this->getCategoryIds() !== [];
    }
}
