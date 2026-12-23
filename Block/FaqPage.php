<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Megventure\Faq\Model\Config;
use Megventure\Faq\Model\Entry;
use Megventure\Faq\Model\EntryList;

/**
 * Every published entry, on one page.
 */
class FaqPage extends Template
{
    /**
     * @var Entry[]|null
     */
    private ?array $entries = null;

    /**
     * @param Context $context
     * @param EntryList $entryList
     * @param Config $config
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly EntryList $entryList,
        private readonly Config $config,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Published entries: shared ones first, then those limited to categories, then the product-specific ones.
     *
     * @return Entry[]
     */
    public function getEntries(): array
    {
        if ($this->entries !== null) {
            return $this->entries;
        }

        $this->entries = $this->entryList->forFaqPage((int) $this->_storeManager->getStore()->getId());

        return $this->entries;
    }

    /**
     * Whether there is anything to render at all.
     *
     * @return bool
     */
    public function hasEntries(): bool
    {
        return $this->getEntries() !== [];
    }

    /**
     * Never: the page title already says it.
     *
     * The FAQ page carries the heading as its own page title, so a block
     * heading would print the same words twice.
     *
     * @return bool
     */
    public function showHeading(): bool
    {
        return false;
    }

    /**
     * The heading shown above the entries.
     *
     * @return string
     */
    public function getHeading(): string
    {
        return $this->config->getHeading((int) $this->_storeManager->getStore()->getId());
    }

    /**
     * Whether the first entry starts expanded.
     *
     * @return bool
     */
    public function openFirst(): bool
    {
        return $this->config->openFirst((int) $this->_storeManager->getStore()->getId());
    }
}
