<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Ui\Component\Listing\Column;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Megventure\Faq\Model\ProductScope;
use Megventure\Faq\Model\Source\Category as CategorySource;

/**
 * Shows the categories an entry is limited to by name rather than by id.
 */
class Categories extends Column
{
    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param CategorySource $categorySource
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly CategorySource $categorySource,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * Replace the comma-separated ids with category paths.
     *
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        $name = $this->getData('name');
        $labels = $this->categorySource->getLabels();

        foreach ($dataSource['data']['items'] as &$item) {
            $names = [];
            foreach ((new ProductScope())->cleanIds((string) ($item[$name] ?? '')) as $id) {
                $names[] = $labels[$id] ?? (string) __('Category %1 (no longer exists)', $id);
            }
            $item[$name] = implode('; ', $names);
        }

        return $dataSource;
    }
}
