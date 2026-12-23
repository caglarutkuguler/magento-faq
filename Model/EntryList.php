<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Model;

use Megventure\Faq\Model\ResourceModel\Entry\CollectionFactory;

/**
 * The entries a page lists, in the order it lists them.
 *
 * The one place that decides it. The product block, the FAQ page and
 * Megventure AI Visibility (1.4.6 and later, for its FAQPage markup) all ask
 * this class, so the page and its structured data always name the same
 * questions in the same order.
 */
class EntryList
{
    /**
     * @param CollectionFactory $collectionFactory
     * @param Config $config
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly Config $config
    ) {
    }

    /**
     * What the FAQ block on this product's page lists in this store view.
     *
     * Nothing when the module or its product block is switched off. Otherwise
     * the product's own entries, then the entries limited to a category the
     * product is in, then the shared entries (if "Include shared entries on
     * product pages" is on and the product is in none of the categories of
     * "Hide shared answers in these categories").
     *
     * @param int $productId
     * @param int $storeId
     * @return Entry[]
     */
    public function forProduct(int $productId, int $storeId): array
    {
        if ($productId <= 0 || !$this->config->showOnProduct($storeId)) {
            return [];
        }

        $shared = $this->config->showSharedOnProduct($storeId);
        $collection = $this->collectionFactory->create();
        $collection->addStoreText($storeId, $this->config->useDefaultText($storeId))
            ->addActiveFilter();

        if ($this->config->isCategoryScopeReady()) {
            $collection->addProductScope($productId, $shared, $this->config->getHiddenSharedCategoryIds($storeId));
        } else {
            $collection->addProductFilter($productId, $shared);
        }
        $collection->addHasTextFilter();

        /** @var Entry[] $items */
        $items = array_values($collection->getItems());

        return $items;
    }

    /**
     * What the FAQ page lists in this store view: every published entry.
     *
     * Shared entries first, then the entries limited to categories (grouped by
     * their first category), then the product entries.
     *
     * @param int $storeId
     * @return Entry[]
     */
    public function forFaqPage(int $storeId): array
    {
        $collection = $this->collectionFactory->create();
        $collection->addStoreText($storeId, $this->config->useDefaultText($storeId))
            ->addActiveFilter()
            ->addHasTextFilter()
            ->addPageOrder($this->config->isCategoryScopeReady());

        /** @var Entry[] $items */
        $items = array_values($collection->getItems());

        return $items;
    }
}
