<?php
/**
 * Copyright 2007-2026 MEG Venture & Consulting Ltd.
 *
 * @author  MEG Venture & Consulting Ltd. <info@megventure.com>
 * @license MIT
 */
declare(strict_types=1);

namespace Megventure\Faq\Model\ResourceModel\Entry\Grid;

use Magento\Framework\Api\Search\SearchResultInterface;
use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Api\Search\AggregationInterface;
use Magento\Framework\Api\Search\SearchCriteriaInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Megventure\Faq\Model\ResourceModel\Entry as EntryResource;
use Megventure\Faq\Model\ResourceModel\Entry\Collection as EntryCollection;
use Psr\Log\LoggerInterface;

/**
 * The collection behind the admin grid.
 *
 * It extends the ordinary entry collection so the grid shows the same joined
 * default-store text the storefront would use, rather than an entry list with
 * an empty question column.
 */
class Collection extends EntryCollection implements SearchResultInterface
{
    /**
     * @var AggregationInterface|null
     */
    private $aggregations = null;

    /**
     * @var SearchCriteriaInterface|null
     */
    private $searchCriteria = null;

    /**
     * @param EntityFactoryInterface $entityFactory
     * @param LoggerInterface $logger
     * @param \Magento\Framework\Data\Collection\Db\FetchStrategyInterface $fetchStrategy
     * @param EventManager $eventManager
     * @param string $mainTable
     * @param string $eventPrefix
     * @param string $eventObject
     * @param string $resourceModel
     * @param string|null $model
     * @param AdapterInterface|null $connection
     * @param \Magento\Framework\Model\ResourceModel\Db\AbstractDb|null $resource
     */
    public function __construct(
        EntityFactoryInterface $entityFactory,
        LoggerInterface $logger,
        FetchStrategyInterface $fetchStrategy,
        EventManager $eventManager,
        $mainTable,
        $eventPrefix,
        $eventObject,
        $resourceModel,
        $model = \Magento\Framework\View\Element\UiComponent\DataProvider\Document::class,
        ?AdapterInterface $connection = null,
        ?\Magento\Framework\Model\ResourceModel\Db\AbstractDb $resource = null
    ) {
        parent::__construct($entityFactory, $logger, $fetchStrategy, $eventManager, $connection, $resource);

        $this->_eventPrefix = $eventPrefix;
        $this->_eventObject = $eventObject;
        $this->_init($model, $resourceModel);
        $this->setMainTable($mainTable);
    }

    /**
     * @var bool|null
     */
    private ?bool $categoryTable = null;

    /**
     * Point the Question and Answer filters at the joined default text.
     *
     * Both value-table joins carry a question and an answer column, so a bare
     * `question` in the WHERE clause is ambiguous and MySQL refuses the query.
     * The grid shows the default text (store 0), so that is what it filters.
     *
     * @return $this
     */
    protected function _initSelect()
    {
        parent::_initSelect();
        $this->addFilterToMap('question', 'default_value.question');
        $this->addFilterToMap('answer', 'default_value.answer');

        return $this;
    }

    /**
     * Join the default-store text once, before the grid runs its query.
     *
     * With the category table in place, each row also carries the ids of the
     * categories the entry is limited to and whether it is limited at all.
     *
     * @return $this
     */
    protected function _beforeLoad(): self
    {
        $this->addStoreText(0);

        if ($this->hasCategoryTable() && !$this->getFlag('category_columns')) {
            $table = $this->getConnection()->quoteIdentifier($this->getTable(EntryResource::CATEGORY_TABLE));
            $this->getSelect()->columns([
                'category_ids' => new \Zend_Db_Expr(
                    '(SELECT GROUP_CONCAT(mgc.category_id ORDER BY mgc.category_id SEPARATOR \',\') FROM '
                    . $table . ' AS mgc WHERE mgc.entity_id = main_table.entity_id)'
                ),
                'is_category_limited' => new \Zend_Db_Expr(
                    'EXISTS (SELECT 1 FROM ' . $table . ' AS mgl WHERE mgl.entity_id = main_table.entity_id)'
                ),
            ]);
            $this->setFlag('category_columns', true);
        }

        return parent::_beforeLoad();
    }

    /**
     * Filter on the two category columns, which are not columns of the entry table.
     *
     * "Categories" keeps the entries limited to the chosen category; "Limited
     * to categories" keeps the limited (Yes) or the other (No) entries.
     *
     * @param string|array $field
     * @param mixed $condition
     * @return $this
     */
    public function addFieldToFilter($field, $condition = null)
    {
        if (!in_array($field, ['category_ids', 'is_category_limited'], true)) {
            return parent::addFieldToFilter($field, $condition);
        }
        if (!$this->hasCategoryTable()) {
            return $this;
        }

        $value = is_array($condition) ? reset($condition) : $condition;
        $value = is_array($value) ? reset($value) : $value;
        $table = $this->getConnection()->quoteIdentifier($this->getTable(EntryResource::CATEGORY_TABLE));

        if ($field === 'category_ids') {
            $this->getSelect()->where(
                'EXISTS (SELECT 1 FROM ' . $table . ' AS mgf'
                . ' WHERE mgf.entity_id = main_table.entity_id AND mgf.category_id = ?)',
                (int) $value
            );

            return $this;
        }

        $this->getSelect()->where(
            ((int) $value === 1 ? '' : 'NOT ') . 'EXISTS (SELECT 1 FROM ' . $table . ' AS mgf'
            . ' WHERE mgf.entity_id = main_table.entity_id)'
        );

        return $this;
    }

    /**
     * Whether the category table exists (setup:upgrade has run for 1.2.0).
     *
     * @return bool
     */
    private function hasCategoryTable(): bool
    {
        if ($this->categoryTable === null) {
            $this->categoryTable = (bool) $this->getConnection()->isTableExists(
                $this->getTable(EntryResource::CATEGORY_TABLE)
            );
        }

        return $this->categoryTable;
    }

    /**
     * @inheritDoc
     */
    public function getAggregations()
    {
        return $this->aggregations;
    }

    /**
     * @inheritDoc
     */
    public function setAggregations($aggregations)
    {
        $this->aggregations = $aggregations;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getSearchCriteria()
    {
        return $this->searchCriteria;
    }

    /**
     * @inheritDoc
     */
    public function setSearchCriteria(?\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria = null)
    {
        if ($searchCriteria instanceof SearchCriteriaInterface) {
            $this->searchCriteria = $searchCriteria;
        }

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getTotalCount()
    {
        return $this->getSize();
    }

    /**
     * @inheritDoc
     */
    public function setTotalCount($totalCount)
    {
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function setItems(?array $items = null)
    {
        return $this;
    }
}
