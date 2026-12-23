<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Controller\Adminhtml\Transfer;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\App\ResponseInterface;
use Megventure\Faq\Model\Transfer\Exporter;

/**
 * Downloads a small example CSV.
 */
class Sample extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Megventure_Faq::transfer';

    /**
     * @param Context $context
     * @param FileFactory $fileFactory
     * @param Exporter $exporter
     */
    public function __construct(
        Context $context,
        private readonly FileFactory $fileFactory,
        private readonly Exporter $exporter
    ) {
        parent::__construct($context);
    }

    /**
     * Send the file.
     *
     * @return ResponseInterface
     */
    public function execute(): ResponseInterface
    {
        return $this->fileFactory->create(
            'product-faq-sample.csv',
            $this->exporter->sample(),
            DirectoryList::VAR_DIR,
            'text/csv'
        );
    }
}
