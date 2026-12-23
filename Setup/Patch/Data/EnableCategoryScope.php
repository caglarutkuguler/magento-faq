<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Setup\Patch\Data;

use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Switches on category limits once their table exists (1.2.0).
 *
 * The storefront reads the flag from the cached configuration, so it never
 * asks the database whether the table is there. Until this patch has run,
 * every query is the one 1.1.6 made: copying the 1.2.0 files before running
 * setup:upgrade leaves product pages as they were.
 */
class EnableCategoryScope implements DataPatchInterface
{
    public const FLAG_PATH = 'megventure_faq/internal/category_scope';

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param WriterInterface $configWriter
     */
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly WriterInterface $configWriter
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        if ($connection->isTableExists($this->moduleDataSetup->getTable('megventure_faq_category'))) {
            $this->configWriter->save(self::FLAG_PATH, '1');
        }

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
