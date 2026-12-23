<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Model\ResourceModel;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Megventure\Faq\Api\Data\EntryInterface;
use Megventure\Faq\Model\ProductScope;

/**
 * Reads and writes an entry together with its per-store text.
 *
 * The text is kept in a second table so a store view can carry its own
 * translation. Store 0 holds the default text, and a store view without a row
 * of its own falls back to it - the same rule Magento uses everywhere else,
 * which is why an entry can never silently disappear from one language.
 */
class Entry extends AbstractDb
{
    public const VALUE_TABLE = 'megventure_faq_value';
    public const CATEGORY_TABLE = 'megventure_faq_category';

    /**
     * @var bool|null
     */
    private ?bool $categoryTable = null;

    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init('megventure_faq', 'entity_id');
    }

    /**
     * Attach the text for the store the model was loaded for.
     *
     * @param AbstractModel $object
     * @return $this
     */
    protected function _afterLoad(AbstractModel $object): self
    {
        $storeId = (int) $object->getData(EntryInterface::STORE_ID);
        $row = $this->readValue((int) $object->getId(), $storeId);

        $object->setData(EntryInterface::QUESTION, $row['question'] ?? '');
        $object->setData(EntryInterface::ANSWER, $row['answer'] ?? '');

        if ($this->hasCategoryTable()) {
            $object->setData(EntryInterface::CATEGORY_IDS, $this->readCategoryIds((int) $object->getId()));
        }

        return parent::_afterLoad($object);
    }

    /**
     * Write the text for the store the model was saved against, and its categories.
     *
     * The text is written only when the model carries a question: CSV import
     * saves an entry's own fields and its text separately. The categories are
     * written only when the model carries a list (the form and the import
     * always send one); an entry attached to a product never keeps any.
     *
     * @param AbstractModel $object
     * @return $this
     */
    protected function _afterSave(AbstractModel $object): self
    {
        if ($object->hasData(EntryInterface::QUESTION)) {
            $this->saveValue(
                (int) $object->getId(),
                (int) $object->getData(EntryInterface::STORE_ID),
                (string) $object->getData(EntryInterface::QUESTION),
                (string) $object->getData(EntryInterface::ANSWER)
            );
        }

        if ($object->hasData(EntryInterface::CATEGORY_IDS) && $this->hasCategoryTable()) {
            $ids = (int) $object->getData(EntryInterface::PRODUCT_ID) === 0
                ? (new ProductScope())->cleanIds($object->getData(EntryInterface::CATEGORY_IDS))
                : [];
            $this->saveCategoryIds((int) $object->getId(), $ids);
            $object->setData(EntryInterface::CATEGORY_IDS, $ids);
        }

        return parent::_afterSave($object);
    }

    /**
     * Write one store view's question and answer.
     *
     * @param int $entityId
     * @param int $storeId
     * @param string $question
     * @param string $answer
     * @return void
     */
    public function saveValue(int $entityId, int $storeId, string $question, string $answer): void
    {
        $this->getConnection()->insertOnDuplicate(
            $this->getTable(self::VALUE_TABLE),
            [
                'entity_id' => $entityId,
                'store_id' => $storeId,
                'question' => $question,
                'answer' => $answer,
            ],
            ['question', 'answer']
        );
    }

    /**
     * Replace the categories an entry is limited to.
     *
     * @param int $entityId
     * @param int[] $categoryIds
     * @return void
     */
    public function saveCategoryIds(int $entityId, array $categoryIds): void
    {
        $connection = $this->getConnection();
        $table = $this->getTable(self::CATEGORY_TABLE);
        $connection->delete($table, ['entity_id = ?' => $entityId]);

        $rows = [];
        foreach ((new ProductScope())->cleanIds($categoryIds) as $categoryId) {
            $rows[] = ['entity_id' => $entityId, 'category_id' => $categoryId];
        }
        if ($rows !== []) {
            $connection->insertMultiple($table, $rows);
        }
    }

    /**
     * Whether the category table exists (setup:upgrade has run for 1.2.0).
     *
     * @return bool
     */
    public function hasCategoryTable(): bool
    {
        if ($this->categoryTable === null) {
            $this->categoryTable = (bool) $this->getConnection()->isTableExists(
                $this->getTable(self::CATEGORY_TABLE)
            );
        }

        return $this->categoryTable;
    }

    /**
     * Categories one entry is limited to.
     *
     * @param int $entityId
     * @return int[]
     */
    public function readCategoryIds(int $entityId): array
    {
        return $this->readCategoryMap([$entityId])[$entityId] ?? [];
    }

    /**
     * Categories of several entries in one query: entry id => category ids.
     *
     * @param int[]|null $entityIds Null for every entry
     * @return array<int, int[]>
     */
    public function readCategoryMap(?array $entityIds = null): array
    {
        if (!$this->hasCategoryTable() || $entityIds === []) {
            return [];
        }

        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable(self::CATEGORY_TABLE), ['entity_id', 'category_id'])
            ->order(['entity_id ASC', 'category_id ASC']);
        if ($entityIds !== null) {
            $select->where('entity_id IN (?)', array_map('intval', $entityIds));
        }

        $out = [];
        foreach ($connection->fetchAll($select) as $row) {
            $out[(int) $row['entity_id']][] = (int) $row['category_id'];
        }

        return $out;
    }

    /**
     * Categories a product is assigned to (every assignment, not only one).
     *
     * @param int $productId
     * @return int[]
     */
    public function readProductCategoryIds(int $productId): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable('catalog_category_product'), ['category_id'])
            ->where('product_id = ?', $productId)
            ->order('category_id ASC');

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Which of these product ids exist.
     *
     * @param int[] $productIds
     * @return int[]
     */
    public function findExistingProductIds(array $productIds): array
    {
        $productIds = (new ProductScope())->cleanIds($productIds);
        if ($productIds === []) {
            return [];
        }

        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable('catalog_product_entity'), ['entity_id'])
            ->where('entity_id IN (?)', $productIds);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Every text row, ordered by entry and store view, for the CSV export.
     *
     * @return array<int, array<string, string>>
     */
    public function readAllValueRows(): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable(self::VALUE_TABLE), ['entity_id', 'store_id', 'question', 'answer'])
            ->order(['entity_id ASC', 'store_id ASC']);

        return $connection->fetchAll($select);
    }

    /**
     * The text for a store view, falling back to the default text.
     *
     * @param int $entityId
     * @param int $storeId
     * @return array<string, string>
     */
    public function readValue(int $entityId, int $storeId): array
    {
        if ($entityId === 0) {
            return [];
        }

        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable(self::VALUE_TABLE), ['store_id', 'question', 'answer'])
            ->where('entity_id = ?', $entityId)
            ->where('store_id IN (?)', array_unique([$storeId, 0]))
            // The store's own row first, the default second, so the first row
            // returned is always the most specific one available.
            ->order('store_id DESC')
            ->limit(1);

        $row = $connection->fetchRow($select);

        return is_array($row) ? $row : [];
    }

    /**
     * Every store view that has its own text for this entry.
     *
     * @param int $entityId
     * @return array<int, array<string, string>>
     */
    public function readAllValues(int $entityId): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable(self::VALUE_TABLE), ['store_id', 'question', 'answer'])
            ->where('entity_id = ?', $entityId);

        $out = [];
        foreach ($connection->fetchAll($select) as $row) {
            $out[(int) $row['store_id']] = $row;
        }

        return $out;
    }

    /**
     * The next free position within a product's list.
     *
     * @param int $productId
     * @return int
     */
    public function nextPosition(int $productId): int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['next' => new \Zend_Db_Expr('MAX(position) + 1')])
            ->where('product_id = ?', $productId);

        return (int) $connection->fetchOne($select);
    }
}
