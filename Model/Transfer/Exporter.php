<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Model\Transfer;

use Megventure\Faq\Model\Entry;
use Megventure\Faq\Model\ResourceModel\Entry as EntryResource;
use Megventure\Faq\Model\ResourceModel\Entry\CollectionFactory;
use Megventure\Faq\Model\Source\Category as CategorySource;

/**
 * Builds the CSV of all entries, and a small sample file.
 */
class Exporter
{
    /**
     * @param CollectionFactory $collectionFactory
     * @param EntryResource $entryResource
     * @param CategorySource $categorySource
     * @param CsvWriter $writer
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly EntryResource $entryResource,
        private readonly CategorySource $categorySource,
        private readonly CsvWriter $writer
    ) {
    }

    /**
     * CSV text of every entry: one row per entry and store view with text of its own.
     *
     * @return string
     */
    public function export(): string
    {
        $texts = [];
        foreach ($this->entryResource->readAllValueRows() as $value) {
            $texts[(int) $value['entity_id']][(int) $value['store_id']] = $value;
        }
        $categories = $this->entryResource->readCategoryMap();

        $rows = [];
        $collection = $this->collectionFactory->create()->setOrder('entity_id', 'ASC');
        /** @var Entry $entry */
        foreach ($collection as $entry) {
            $id = (int) $entry->getId();
            $own = $texts[$id] ?? [0 => ['question' => '', 'answer' => '']];
            ksort($own);
            foreach ($own as $storeId => $value) {
                $rows[] = [
                    'entry_id' => (string) $id,
                    'store_id' => (string) $storeId,
                    'question' => (string) $value['question'],
                    'answer' => (string) $value['answer'],
                    'product_id' => (string) $entry->getProductId(),
                    'category_ids' => implode(CsvWriter::LIST_SEPARATOR, $categories[$id] ?? []),
                    'position' => (string) $entry->getPosition(),
                    'is_active' => $entry->isActive() ? '1' : '0',
                ];
            }
        }

        return $this->writer->format($rows);
    }

    /**
     * Two example rows: a shared entry and one limited to a category of this shop.
     *
     * @return string
     */
    public function sample(): string
    {
        $categoryIds = $this->categorySource->getSelectableIds();
        $shared = [
            'entry_id' => '',
            'store_id' => '0',
            'question' => 'How long does delivery take?',
            'answer' => '<p>Orders leave the warehouse within one working day.</p>',
            'product_id' => '0',
            'category_ids' => '',
            'position' => '10',
            'is_active' => '1',
        ];
        $limited = array_merge($shared, [
            'question' => 'Which sizes does this range come in?',
            'answer' => '<p>Every item in this range comes in S, M and L.</p>',
            'category_ids' => (string) ($categoryIds[0] ?? ''),
            'position' => '20',
        ]);

        return $this->writer->format([$shared, $limited]);
    }
}
