<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Model\Transfer;

use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;
use Megventure\Faq\Api\Data\EntryInterface;
use Megventure\Faq\Model\Entry;
use Megventure\Faq\Model\EntryFactory;
use Megventure\Faq\Model\ProductScope;
use Megventure\Faq\Model\ResourceModel\Entry as EntryResource;
use Megventure\Faq\Model\ScopeValidator;

/**
 * Creates and updates entries from the rows of a CSV file; one bad row never blocks the others.
 *
 * A row with an entry_id updates that entry; a row without one creates a new
 * entry with its default text (store_id 0). A row with another store_id
 * writes that store view's question and answer. A column left out of the
 * file leaves that value unchanged on an update.
 */
class Importer
{
    /**
     * @param EntryFactory $entryFactory
     * @param EntryResource $entryResource
     * @param ScopeValidator $scopeValidator
     * @param StoreManagerInterface $storeManager
     * @param CsvWriter $csvWriter
     */
    public function __construct(
        private readonly EntryFactory $entryFactory,
        private readonly EntryResource $entryResource,
        private readonly ScopeValidator $scopeValidator,
        private readonly StoreManagerInterface $storeManager,
        private readonly CsvWriter $csvWriter
    ) {
    }

    /**
     * Import the rows (header first).
     *
     * @param array $rows
     * @param bool $dryRun
     * @return array{created: int, updated: int, skipped: int, dry_run: bool, errors: array}
     * @throws LocalizedException
     */
    public function import(array $rows, bool $dryRun): array
    {
        $header = $this->header($rows);
        $report = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'dry_run' => $dryRun, 'errors' => []];
        $storeIds = array_merge([0], array_map('intval', array_keys($this->storeManager->getStores())));
        $products = $this->knownProducts($header, $rows);
        $categoriesReady = $this->entryResource->hasCategoryTable();

        foreach (array_slice($rows, 1, null, true) as $index => $cells) {
            $line = $index + 1;
            if (!array_filter((array) $cells, static fn ($cell): bool => trim((string) $cell) !== '')) {
                continue;
            }
            try {
                $data = $this->combine($header, (array) $cells);
                $created = $this->importRow($data, $storeIds, $products, $categoriesReady, $dryRun);
                $report[$created ? 'created' : 'updated']++;
            } catch (\Exception $e) {
                $report['skipped']++;
                $report['errors'][] = ['row' => $line, 'message' => $e->getMessage()];
            }
        }

        return $report;
    }

    /**
     * Create or update one entry from one row.
     *
     * @param array $data Column name => cell text
     * @param int[] $storeIds
     * @param int[] $products Product ids of the file that exist
     * @param bool $categoriesReady
     * @param bool $dryRun
     * @return bool True when the row creates an entry
     * @throws LocalizedException
     */
    private function importRow(
        array $data,
        array $storeIds,
        array $products,
        bool $categoriesReady,
        bool $dryRun
    ): bool {
        $entryId = $this->integer($data, 'entry_id', 0);
        $storeId = $this->integer($data, 'store_id', 0);
        if (!in_array($storeId, $storeIds, true)) {
            throw new LocalizedException(__('The store view %1 does not exist.', $storeId));
        }

        /** @var Entry $entry */
        $entry = $this->entryFactory->create();
        if ($entryId) {
            $entry->setData(EntryInterface::STORE_ID, $storeId);
            $this->entryResource->load($entry, $entryId);
            if (!$entry->getId()) {
                throw new LocalizedException(__('No FAQ entry with ID %1.', $entryId));
            }
            $current = $entry->getCategoryIds();
            // The text is written separately below, for this store view only.
            $entry->unsetData(EntryInterface::QUESTION);
            $entry->unsetData(EntryInterface::ANSWER);
        } else {
            if ($storeId !== 0) {
                throw new LocalizedException(__(
                    'A new entry starts with its default text: leave store_id empty or 0, '
                    . 'then add the translations from the next export.'
                ));
            }
            $current = [];
            $entry->setIsActive(true);
        }

        $question = array_key_exists('question', $data) ? trim($data['question']) : null;
        if (($question === null && !$entryId) || $question === '') {
            throw new LocalizedException(__('A FAQ entry needs a question.'));
        }

        $productId = array_key_exists('product_id', $data)
            ? $this->integer($data, 'product_id', 0)
            : $entry->getProductId();
        if ($productId > 0 && !in_array($productId, $products, true)) {
            throw new LocalizedException(__('The product %1 does not exist.', $productId));
        }
        $categoryIds = array_key_exists('category_ids', $data) ? $data['category_ids'] : $current;
        if (!$categoriesReady && (new ProductScope())->cleanIds($categoryIds) !== []) {
            throw new LocalizedException(__(
                'Categories cannot be saved yet: run bin/magento setup:upgrade to finish installing Product FAQ 1.2.0.'
            ));
        }
        $categoryIds = $this->scopeValidator->validate($productId, $categoryIds);

        $entry->setProductId($productId);
        if ($categoriesReady) {
            $entry->setCategoryIds($categoryIds);
        }
        if (array_key_exists('is_active', $data) && trim($data['is_active']) !== '') {
            $entry->setIsActive($this->flag($data['is_active']));
        }
        $position = trim($data['position'] ?? '');
        if ($position !== '') {
            if (!preg_match('/^\d+$/', $position)) {
                throw new LocalizedException(__('The position must be a whole number.'));
            }
            $entry->setPosition((int) $position);
        } elseif (!$entryId) {
            $entry->setPosition($dryRun ? 0 : $this->entryResource->nextPosition($productId));
        }

        if (!$entryId) {
            $entry->setData(EntryInterface::STORE_ID, 0);
            $entry->setQuestion((string) $question);
            $entry->setAnswer(trim($data['answer'] ?? ''));
        }

        if ($dryRun) {
            return !$entryId;
        }

        $this->entryResource->save($entry);

        if ($entryId && $question !== null) {
            $answer = array_key_exists('answer', $data)
                ? trim($data['answer'])
                : (string) ($this->entryResource->readAllValues($entryId)[$storeId]['answer'] ?? '');
            $this->entryResource->saveValue($entryId, $storeId, $question, $answer);
        }

        return !$entryId;
    }

    /**
     * Column names from the first row, without the byte order mark.
     *
     * @param array $rows
     * @return string[]
     * @throws LocalizedException
     */
    private function header(array $rows): array
    {
        if (empty($rows[0])) {
            throw new LocalizedException(__('The file is empty.'));
        }
        $header = array_map(
            static fn ($cell): string => strtolower(trim(str_replace("\xEF\xBB\xBF", '', (string) $cell), " \t\"")),
            (array) $rows[0]
        );
        if (!in_array('question', $header, true) && !in_array('entry_id', $header, true)) {
            throw new LocalizedException(
                __('The first row must contain the column names, for example "question".')
            );
        }
        $unknown = array_diff(array_filter($header), CsvWriter::COLUMNS);
        if ($unknown) {
            throw new LocalizedException(__('Unknown column(s): %1', implode(', ', $unknown)));
        }

        return $header;
    }

    /**
     * Pair the cells of one row with the column names.
     *
     * @param string[] $header
     * @param array $cells
     * @return array<string, string>
     */
    private function combine(array $header, array $cells): array
    {
        $data = [];
        foreach ($header as $position => $name) {
            if ($name === '') {
                continue;
            }
            $data[$name] = $this->csvWriter->restore((string) ($cells[$position] ?? ''));
        }

        return $data;
    }

    /**
     * The product ids named in the file that exist, read in one query.
     *
     * @param string[] $header
     * @param array $rows
     * @return int[]
     */
    private function knownProducts(array $header, array $rows): array
    {
        $column = array_search('product_id', $header, true);
        if ($column === false) {
            return [];
        }

        $ids = [];
        foreach (array_slice($rows, 1) as $cells) {
            $ids[] = (string) (((array) $cells)[$column] ?? '');
        }

        return $this->entryResource->findExistingProductIds((new ProductScope())->cleanIds($ids));
    }

    /**
     * A whole number from a cell; empty means the default.
     *
     * @param array $data Column name => cell text
     * @param string $key
     * @param int $default
     * @return int
     * @throws LocalizedException
     */
    private function integer(array $data, string $key, int $default): int
    {
        $value = trim($data[$key] ?? '');
        if ($value === '') {
            return $default;
        }
        if (!preg_match('/^\d+$/', $value)) {
            throw new LocalizedException(__('The %1 column must hold a whole number.', $key));
        }

        return (int) $value;
    }

    /**
     * A yes/no cell: 1, yes, true or y switch on; anything else switches off.
     *
     * @param string $value
     * @return bool
     */
    private function flag(string $value): bool
    {
        return in_array(strtolower(trim($value)), ['1', 'yes', 'true', 'y'], true);
    }
}
