<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Model\Troubleshooting;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\Module\PackageInfo;
use Magento\Store\Model\StoreManagerInterface;
use Megventure\Faq\Model\Config;
use Megventure\Faq\Model\EntryList;
use Megventure\Faq\Model\ResourceModel\Entry as EntryResource;
use Megventure\Faq\Model\ResourceModel\Entry\CollectionFactory;
use Megventure\Faq\Model\Source\Category as CategorySource;

/**
 * Health checks, and a probe that explains what one product page lists.
 */
class Checker
{
    public const OK = 'ok';
    public const WARNING = 'warning';
    public const ERROR = 'error';

    /**
     * AI Visibility release that reads the product page list from EntryList.
     */
    private const AI_VISIBILITY_SAME_LIST = '1.4.6';

    /**
     * @param Config $config
     * @param StoreManagerInterface $storeManager
     * @param CollectionFactory $collectionFactory
     * @param EntryResource $entryResource
     * @param EntryList $entryList
     * @param CategorySource $categorySource
     * @param ProductRepositoryInterface $productRepository
     * @param ModuleManager $moduleManager
     * @param PackageInfo $packageInfo
     */
    public function __construct(
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager,
        private readonly CollectionFactory $collectionFactory,
        private readonly EntryResource $entryResource,
        private readonly EntryList $entryList,
        private readonly CategorySource $categorySource,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly ModuleManager $moduleManager,
        private readonly PackageInfo $packageInfo
    ) {
    }

    /**
     * Every check, in display order.
     *
     * @return array<int, array{label: string, status: string, message: string}>
     */
    public function run(): array
    {
        return array_merge(
            [$this->schemaCheck()],
            $this->settingsChecks(),
            $this->entryChecks(),
            [$this->aiVisibilityCheck(), $this->themeCheck()]
        );
    }

    /**
     * What one product page lists in one store view, and why.
     *
     * @param string $product Product ID or SKU
     * @param int $storeId
     * @return array{found: bool, product: string, categories: string, notes: string[], rows: array}
     */
    public function probe(string $product, int $storeId): array
    {
        $product = trim($product);
        try {
            $item = preg_match('/^\d+$/', $product)
                ? $this->productRepository->getById((int) $product, false, $storeId)
                : $this->productRepository->get($product, false, $storeId);
        } catch (NoSuchEntityException $e) {
            return ['found' => false, 'product' => $product, 'categories' => '', 'notes' => [], 'rows' => []];
        }

        $productId = (int) $item->getId();
        $labels = $this->categorySource->getLabels();
        $productCategories = $this->entryResource->readProductCategoryIds($productId);
        $notes = [];

        if (!$this->config->showOnProduct($storeId)) {
            $notes[] = (string) __('The product page block is switched off for this store view, so nothing is listed.');
        }
        if (!$this->config->showSharedOnProduct($storeId)) {
            $notes[] = (string) __('Include shared entries on product pages is off: shared entries are left out.');
        }
        $hidden = array_values(
            array_intersect($this->config->getHiddenSharedCategoryIds($storeId), $productCategories)
        );
        if ($hidden !== [] && $this->config->isCategoryScopeReady()) {
            $notes[] = (string) __(
                'Shared answers are hidden: the product is in %1 (Hide shared answers in these categories).',
                $this->names($hidden, $labels)
            );
        }

        $entries = $this->entryList->forProduct($productId, $storeId);
        $map = $this->entryResource->readCategoryMap(array_map(static fn ($e): int => (int) $e->getId(), $entries));
        $rows = [];
        foreach ($entries as $entry) {
            $id = (int) $entry->getId();
            if ($entry->getProductId() !== 0) {
                $source = (string) __('This product');
            } elseif (!empty($map[$id])) {
                $source = (string) __(
                    'Categories: %1',
                    $this->names(array_values(array_intersect($map[$id], $productCategories)), $labels)
                );
            } else {
                $source = (string) __('Shared');
            }
            $rows[] = [
                'id' => $id,
                'question' => $entry->getQuestion(),
                'source' => $source,
                'position' => $entry->getPosition(),
            ];
        }

        return [
            'found' => true,
            'product' => '#' . $productId . ' ' . (string) $item->getName() . ' (' . (string) $item->getSku() . ')',
            'categories' => $productCategories ? $this->names($productCategories, $labels) : (string) __('none'),
            'notes' => $notes,
            'rows' => $rows,
        ];
    }

    /**
     * Whether setup:upgrade has created the category table and switched category limits on.
     *
     * @return array{label: string, status: string, message: string}
     */
    private function schemaCheck(): array
    {
        $table = $this->entryResource->hasCategoryTable();
        $ready = $this->config->isCategoryScopeReady();

        if ($table && $ready) {
            return [
                'label' => (string) __('Category limits'),
                'status' => self::OK,
                'message' => (string) __('Installed. Entries can be limited to categories.'),
            ];
        }

        return [
            'label' => (string) __('Category limits'),
            'status' => self::ERROR,
            'message' => (string) __(
                'Not active yet: run bin/magento setup:upgrade, then clean the configuration cache. '
                . 'Until then product pages list entries as Product FAQ 1.1 did.'
            ),
        ];
    }

    /**
     * Product block, shared entries and hidden categories per store view.
     *
     * @return array<int, array{label: string, status: string, message: string}>
     */
    private function settingsChecks(): array
    {
        $labels = $this->categorySource->getLabels();
        $checks = [];
        foreach ($this->storeManager->getStores() as $store) {
            $storeId = (int) $store->getId();
            $parts = [];
            $status = self::OK;
            if (!$this->config->showOnProduct($storeId)) {
                $parts[] = (string) __('The product page block is switched off.');
                $status = self::WARNING;
            } else {
                $parts[] = $this->config->showSharedOnProduct($storeId)
                    ? (string) __('Product pages list their own, their categories\' and the shared entries.')
                    : (string) __(
                        'Product pages list their own and their categories\' entries; shared entries are off.'
                    );
                $hidden = $this->config->getHiddenSharedCategoryIds($storeId);
                if ($hidden !== []) {
                    $parts[] = (string) __('Shared answers are hidden in: %1.', $this->names($hidden, $labels));
                    $missing = array_diff($hidden, array_keys($labels));
                    if ($missing !== []) {
                        $parts[] = (string) __(
                            'Hide shared answers in these categories names categories that no longer exist: %1.',
                            implode(', ', $missing)
                        );
                        $status = self::WARNING;
                    }
                }
            }
            $checks[] = [
                'label' => (string) __('Settings: %1', $store->getName() . ' (' . $store->getCode() . ')'),
                'status' => $status,
                'message' => implode(' ', $parts),
            ];
        }

        return $checks;
    }

    /**
     * Counts, and entries pointing at categories or products that no longer exist.
     *
     * @return array<int, array{label: string, status: string, message: string}>
     */
    private function entryChecks(): array
    {
        $map = $this->entryResource->readCategoryMap();
        $labels = $this->categorySource->getLabels();
        $counts = ['all' => 0, 'published' => 0, 'shared' => 0, 'categories' => 0, 'product' => 0];
        $productIds = [];
        $noDefault = [];
        $defaults = [];
        foreach ($this->entryResource->readAllValueRows() as $value) {
            if ((int) $value['store_id'] === 0 && trim((string) $value['question']) !== '') {
                $defaults[(int) $value['entity_id']] = true;
            }
        }

        foreach ($this->collectionFactory->create() as $entry) {
            $id = (int) $entry->getId();
            $counts['all']++;
            $counts['published'] += $entry->isActive() ? 1 : 0;
            if ($entry->getProductId() !== 0) {
                $counts['product']++;
                $productIds[$id] = $entry->getProductId();
            } elseif (!empty($map[$id])) {
                $counts['categories']++;
            } else {
                $counts['shared']++;
            }
            if (!isset($defaults[$id])) {
                $noDefault[] = $id;
            }
        }

        $checks = [[
            'label' => (string) __('Entries'),
            'status' => $counts['all'] ? self::OK : self::WARNING,
            'message' => $counts['all']
                ? (string) __(
                    '%1 entries, %2 published: %3 shared, %4 limited to categories, %5 for one product.',
                    $counts['all'],
                    $counts['published'],
                    $counts['shared'],
                    $counts['categories'],
                    $counts['product']
                )
                : (string) __('No FAQ entry exists yet. Add one under Content > Elements > Product FAQ.'),
        ]];

        $gone = [];
        foreach ($map as $id => $categoryIds) {
            foreach (array_diff($categoryIds, array_keys($labels)) as $categoryId) {
                $gone[] = '#' . $id . ' → ' . $categoryId;
            }
        }
        if ($gone !== []) {
            $checks[] = [
                'label' => (string) __('Categories of entries'),
                'status' => self::WARNING,
                'message' => (string) __(
                    'Entries limited to categories that no longer exist (entry → category): %1. '
                    . 'Edit the entries and choose other categories.',
                    implode(', ', $gone)
                ),
            ];
        }

        $missingProducts = array_diff(
            array_unique($productIds),
            $this->entryResource->findExistingProductIds(array_values($productIds))
        );
        if ($missingProducts !== []) {
            $ids = array_keys(array_intersect($productIds, $missingProducts));
            $checks[] = [
                'label' => (string) __('Products of entries'),
                'status' => self::WARNING,
                'message' => (string) __(
                    'Entries attached to products that no longer exist: %1. They show nowhere.',
                    '#' . implode(', #', $ids)
                ),
            ];
        }

        if ($noDefault !== []) {
            $checks[] = [
                'label' => (string) __('Default text'),
                'status' => self::WARNING,
                'message' => (string) __(
                    'Entries without a default question (store view 0): %1. '
                    . 'Store views without their own text show nothing for them.',
                    '#' . implode(', #', $noDefault)
                ),
            ];
        }

        return $checks;
    }

    /**
     * Whether AI Visibility builds its FAQPage markup from the same list.
     *
     * @return array{label: string, status: string, message: string}
     */
    private function aiVisibilityCheck(): array
    {
        $label = (string) __('FAQPage structured data');
        if (!$this->moduleManager->isEnabled('Megventure_AiVisibility')) {
            return [
                'label' => $label,
                'status' => self::OK,
                'message' => (string) __(
                    'Megventure AI Visibility is not installed. This module prints no FAQPage markup of its own.'
                ),
            ];
        }

        $version = (string) $this->packageInfo->getVersion('Megventure_AiVisibility');
        $current = $version !== '' && version_compare($version, self::AI_VISIBILITY_SAME_LIST, '>=');

        return [
            'label' => $label,
            'status' => $current ? self::OK : self::WARNING,
            'message' => $current
                ? (string) __('Megventure AI Visibility %1 marks up the same entries, in the same order.', $version)
                : (string) __(
                    'Megventure AI Visibility %1 does not know category limits yet: its FAQPage markup can differ '
                    . 'from the page. Update it to %2 or later.',
                    $version ?: '?',
                    self::AI_VISIBILITY_SAME_LIST
                ),
        ];
    }

    /**
     * Theme in use; the block is plain HTML on both.
     *
     * @return array{label: string, status: string, message: string}
     */
    private function themeCheck(): array
    {
        return [
            'label' => (string) __('Theme support'),
            'status' => self::OK,
            'message' => $this->moduleManager->isEnabled('Hyva_Theme')
                ? (string) __('Hyva detected. The FAQ is plain HTML and works on Hyva and on Luma.')
                : (string) __('Luma (Hyva not installed). The FAQ is plain HTML and needs no JavaScript.'),
        ];
    }

    /**
     * Category names for ids, the id itself when the category no longer exists.
     *
     * @param int[] $ids
     * @param array $labels Category id => label
     * @return string
     */
    private function names(array $ids, array $labels): string
    {
        return implode('; ', array_map(
            static fn (int $id): string => $labels[$id] ?? (string) __('Category %1 (no longer exists)', $id),
            $ids
        ));
    }
}
