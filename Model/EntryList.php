<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Model;

use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Store\Model\StoreManagerInterface;
use Megventure\Faq\Model\ResourceModel\Entry as EntryResource;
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
     * @param EntryResource $entryResource
     * @param FaqPageGroups $faqPageGroups
     * @param CategoryCollectionFactory $categoryCollectionFactory
     * @param ProductCollectionFactory $productCollectionFactory
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly Config $config,
        private readonly EntryResource $entryResource,
        private readonly FaqPageGroups $faqPageGroups,
        private readonly CategoryCollectionFactory $categoryCollectionFactory,
        private readonly ProductCollectionFactory $productCollectionFactory,
        private readonly StoreManagerInterface $storeManager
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
     * What the FAQ page lists in this store view, in page order.
     *
     * Exactly the entries of faqPageGroups(), one group after the other:
     * shared entries, then each category set, then each product's entries.
     *
     * @param int $storeId
     * @return Entry[]
     */
    public function forFaqPage(int $storeId): array
    {
        return $this->faqPageGroups->flatten($this->faqPageGroups($storeId));
    }

    /**
     * The FAQ page's groups in this store view (see FaqPageGroups for the rules).
     *
     * @param int $storeId
     * @return array List of ['key' => string, 'title' => string, 'url' => string, 'entries' => Entry[]]
     */
    public function faqPageGroups(int $storeId): array
    {
        $categoryScope = $this->config->isCategoryScopeReady();
        $collection = $this->collectionFactory->create();
        $collection->addStoreText($storeId, $this->config->useDefaultText($storeId))
            ->addActiveFilter()
            ->addHasTextFilter()
            ->addPageOrder($categoryScope);

        /** @var Entry[] $items */
        $items = array_values($collection->getItems());
        if ($items === []) {
            return [];
        }

        $categoryMap = $categoryScope
            ? $this->entryResource->readCategoryMap(array_map(static fn (Entry $e): int => (int) $e->getId(), $items))
            : [];
        $categoryIds = [];
        $productIds = [];
        foreach ($items as $entry) {
            if ($entry->getProductId() > 0) {
                $productIds[$entry->getProductId()] = $entry->getProductId();
            } else {
                foreach ($categoryMap[(int) $entry->getId()] ?? [] as $categoryId) {
                    $categoryIds[$categoryId] = $categoryId;
                }
            }
        }

        return $this->faqPageGroups->build(
            $items,
            $categoryMap,
            $this->categoryNames(array_values($categoryIds), $storeId),
            $this->products(array_values($productIds), $storeId),
            (string) __('Questions about the shop')
        );
    }

    /**
     * Names of the categories that exist under this store's root category.
     *
     * @param int[] $ids
     * @param int $storeId
     * @return array Category ID => name
     */
    private function categoryNames(array $ids, int $storeId): array
    {
        if ($ids === []) {
            return [];
        }

        $root = (int) $this->storeManager->getStore($storeId)->getRootCategoryId();
        $collection = $this->categoryCollectionFactory->create();
        $collection->setStoreId($storeId)
            ->addAttributeToSelect('name')
            ->addIdFilter($ids)
            ->addAttributeToFilter('path', ['like' => '1/' . $root . '/%']);

        $out = [];
        foreach ($collection as $category) {
            $out[(int) $category->getId()] = trim((string) $category->getName()) ?: '#' . $category->getId();
        }

        return $out;
    }

    /**
     * Names and page links of the products that are enabled and on sale in this store's website.
     *
     * A product that is not visible on its own (only inside a configurable,
     * say) keeps its group but gets no link: its page does not open. Stock
     * does not count: an out-of-stock product keeps its questions, so the
     * collection is told not to add the storefront's stock filter.
     *
     * @param int[] $ids
     * @param int $storeId
     * @return array Product ID => ['name' => string, 'url' => string]
     */
    private function products(array $ids, int $storeId): array
    {
        if ($ids === []) {
            return [];
        }

        $websiteId = (int) $this->storeManager->getStore($storeId)->getWebsiteId();
        $collection = $this->productCollectionFactory->create();
        $collection->setFlag('has_stock_status_filter', true);
        $collection->setStoreId($storeId)
            ->addIdFilter($ids)
            ->addAttributeToSelect(['name', 'visibility', 'url_key'])
            ->addAttributeToFilter('status', Status::STATUS_ENABLED)
            ->addWebsiteFilter([$websiteId])
            ->addUrlRewrite();

        $out = [];
        foreach ($collection as $product) {
            $out[(int) $product->getId()] = [
                'name' => (string) $product->getName(),
                'url' => $product->isVisibleInSiteVisibility() ? (string) $product->getProductUrl() : '',
            ];
        }

        return $out;
    }
}
