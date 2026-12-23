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
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\File\Csv;
use Megventure\Faq\Model\Transfer\Importer;

/**
 * Imports a CSV file of entries and reports what happened row by row.
 */
class Import extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Megventure_Faq::transfer';
    public const REPORT_KEY = 'megventure_faq_import_report';
    private const MAX_BYTES = 2097152;

    /**
     * @param Context $context
     * @param Csv $csv
     * @param Importer $importer
     */
    public function __construct(
        Context $context,
        private readonly Csv $csv,
        private readonly Importer $importer
    ) {
        parent::__construct($context);
    }

    /**
     * Read the uploaded file, import it, and send the merchant back to the screen with a report.
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $redirect = $this->resultRedirectFactory->create()->setPath('*/*/');
        try {
            /** @var \Magento\Framework\App\Request\Http $request */
            $request = $this->getRequest();
            $rows = $this->readFile((array) $request->getFiles('import_file'));
            $report = $this->importer->import($rows, (bool) $request->getParam('dry_run'));
            $this->_getSession()->setData(self::REPORT_KEY, $report);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage((string) __('The file could not be imported: %1', $e->getMessage()));
        }

        return $redirect;
    }

    /**
     * Check the upload and parse it.
     *
     * @param array $file
     * @return array
     * @throws LocalizedException
     */
    private function readFile(array $file): array
    {
        if (empty($file['tmp_name']) || (int) ($file['error'] ?? 0) !== 0) {
            throw new LocalizedException(__('Choose a CSV file to import.'));
        }
        if (!str_ends_with(strtolower((string) $file['name']), '.csv')) {
            throw new LocalizedException(__('The file must have the .csv extension.'));
        }
        if ((int) $file['size'] > self::MAX_BYTES) {
            throw new LocalizedException(__('The file is larger than 2 MB. Split it into several files.'));
        }

        return $this->csv->getData((string) $file['tmp_name']);
    }
}
