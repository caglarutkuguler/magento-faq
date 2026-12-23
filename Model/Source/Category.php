<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Model\Source;

use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Every category below a root category, labelled with its full path.
 *
 * Root categories are left out: every product of a store is under its root,
 * so limiting an entry to one would mean "everywhere" and hiding shared
 * answers there would mean "nowhere".
 */
class Category implements OptionSourceInterface
{
    /**
     * @var array<int, string>|null
     */
    private ?array $labels = null;

    /**
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    /**
     * Options for the entry form, the grid filter and the settings page.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->getLabels() as $id => $label) {
            $options[] = ['value' => (string) $id, 'label' => $label];
        }

        return $options;
    }

    /**
     * Category id => "Root / Parent / Category", sorted by label.
     *
     * @return array<int, string>
     */
    public function getLabels(): array
    {
        if ($this->labels !== null) {
            return $this->labels;
        }

        $collection = $this->collectionFactory->create();
        $collection->setStoreId(0)
            ->addAttributeToSelect('name')
            ->addAttributeToFilter('level', ['gteq' => 1]);

        $names = [];
        $paths = [];
        foreach ($collection as $category) {
            $id = (int) $category->getId();
            $names[$id] = trim((string) $category->getName()) ?: '#' . $id;
            if ((int) $category->getLevel() >= 2) {
                $paths[$id] = (string) $category->getPath();
            }
        }

        $labels = [];
        foreach ($paths as $id => $path) {
            $parts = [];
            foreach (array_slice(explode('/', $path), 1) as $part) {
                $parts[] = $names[(int) $part] ?? '#' . $part;
            }
            $labels[$id] = implode(' / ', $parts) . ' (ID ' . $id . ')';
        }
        uasort($labels, 'strnatcasecmp');

        return $this->labels = $labels;
    }

    /**
     * Ids that can be chosen: categories that exist and are not root categories.
     *
     * @return int[]
     */
    public function getSelectableIds(): array
    {
        return array_keys($this->getLabels());
    }
}
