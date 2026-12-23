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
use Megventure\Faq\Controller\Adminhtml\Transfer\Import;

/**
 * Import / export screen.
 */
class Transfer extends Template
{
    /**
     * The result of the last import, shown once.
     *
     * @return array|null
     */
    public function getReport(): ?array
    {
        $report = $this->_backendSession->getData(Import::REPORT_KEY, true);

        return is_array($report) ? $report : null;
    }

    /**
     * Admin URL of one of the transfer actions.
     *
     * @param string $action
     * @return string
     */
    public function getActionUrl(string $action): string
    {
        return $this->getUrl('megventure_faq/transfer/' . $action);
    }
}
