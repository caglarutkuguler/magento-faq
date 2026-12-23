<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Megventure\Faq\Model\Troubleshooting\Checker;

/**
 * Troubleshooting screen: health checks and a "what does this product page list" probe.
 */
class Troubleshooting extends Template
{
    /**
     * @param Context $context
     * @param Checker $checker
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly Checker $checker,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Results of every health check.
     *
     * @return array
     */
    public function getChecks(): array
    {
        return $this->checker->run();
    }

    /**
     * Whether the probe form was submitted.
     *
     * @return bool
     */
    public function hasProbe(): bool
    {
        return trim((string) $this->getRequest()->getParam('product', '')) !== '';
    }

    /**
     * The product ID or SKU typed into the probe.
     *
     * @return string
     */
    public function getProbeProduct(): string
    {
        return trim((string) $this->getRequest()->getParam('product', ''));
    }

    /**
     * The store view chosen in the probe.
     *
     * @return int
     */
    public function getProbeStoreId(): int
    {
        $storeId = (int) $this->getRequest()->getParam('store_view');

        return $storeId ?: (int) $this->_storeManager->getDefaultStoreView()->getId();
    }

    /**
     * Result of the probe.
     *
     * @return array
     */
    public function getProbe(): array
    {
        return $this->checker->probe($this->getProbeProduct(), $this->getProbeStoreId());
    }

    /**
     * Store views for the probe's drop-down.
     *
     * @return array<int, string>
     */
    public function getStoreOptions(): array
    {
        $options = [];
        foreach ($this->_storeManager->getStores() as $store) {
            $options[(int) $store->getId()] = $store->getName() . ' (' . $store->getCode() . ')';
        }

        return $options;
    }

    /**
     * Translated name of a check status.
     *
     * @param string $status
     * @return string
     */
    public function getStatusLabel(string $status): string
    {
        return match ($status) {
            Checker::ERROR => (string) __('Error'),
            Checker::WARNING => (string) __('Warning'),
            default => (string) __('OK'),
        };
    }

    /**
     * CSS class for a check status.
     *
     * @param string $status
     * @return string
     */
    public function getSeverityClass(string $status): string
    {
        return match ($status) {
            Checker::ERROR => 'grid-severity-critical',
            Checker::WARNING => 'grid-severity-major',
            default => 'grid-severity-notice',
        };
    }
}
