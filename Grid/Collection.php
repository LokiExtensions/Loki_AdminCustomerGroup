<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Customer\Model\ResourceModel\Group\Grid\Collection as GroupGridCollection;
use Magento\Framework\DB\Select;
use Magento\Framework\Exception\LocalizedException;

class Collection extends GroupGridCollection
{
    private const COUNT_TABLE = 'customer_count_table';
    private const EXCLUDED_CHUNK_SIZE = 1000;

    private bool $countFiltered = false;

    public function getBoundedIds(int $limit): array
    {
        $select = $this->getBoundedSelect($limit);
        $this->dropUnusedCountTable($select);

        return array_map('intval', $this->getConnection()->fetchCol($select));
    }

    /**
     * @return array<int, int> customers per group of the filtered set, in id order, at most $limit groups
     */
    public function getBoundedCounts(int $limit): array
    {
        $select = $this->getBoundedSelect($limit);
        $select->columns(['customer_count' => $this->getCountExpression()]);
        $select->order('main_table.customer_group_id ASC');

        $counts = [];
        foreach ($this->getConnection()->fetchPairs($select) as $groupId => $count) {
            $counts[(int)$groupId] = (int)$count;
        }
        return $counts;
    }

    public function addFieldToFilter($field, $condition = null)
    {
        if ($field === 'excluded_websites') {
            return $this->addExcludedWebsiteFilter($condition);
        }
        if ($field === 'customer_count') {
            $this->countFiltered = true;
        }
        return parent::addFieldToFilter($field, $condition);
    }

    public function getSelectCountSql()
    {
        $select = parent::getSelectCountSql();
        $this->dropUnusedCountTable($select);
        return $select;
    }

    public function _resetState(): void
    {
        parent::_resetState();
        $this->countFiltered = false;
    }

    protected function _initSelect()
    {
        parent::_initSelect();
        $connection = $this->getConnection();
        $counts = $connection->select()
            ->from($this->getTable('customer_entity'), ['group_id', 'customer_count' => new \Zend_Db_Expr('COUNT(*)')])
            ->group('group_id');
        $expression = $this->getCountExpression();
        $this->getSelect()->joinLeft(
            [self::COUNT_TABLE => $counts],
            self::COUNT_TABLE . '.group_id = main_table.customer_group_id',
            ['customer_count' => $expression]
        );
        $this->addFilterToMap('customer_count', $expression);
        return $this;
    }

    protected function _afterLoad()
    {
        parent::_afterLoad();
        $excluded = $this->loadExcludedWebsiteIds();
        foreach ($this->_items as $item) {
            $websiteIds = $excluded[(int)$item->getData('customer_group_id')] ?? [];
            $item->setData('excluded_websites', implode(',', $websiteIds));
        }
        return $this;
    }

    private function getBoundedSelect(int $limit): Select
    {
        $select = clone $this->getSelect();
        $select->reset(Select::ORDER);
        $select->reset(Select::LIMIT_COUNT);
        $select->reset(Select::LIMIT_OFFSET);
        $select->reset(Select::COLUMNS);
        $select->columns('customer_group_id', 'main_table');
        $select->limit($limit);

        return $select;
    }

    private function getCountExpression(): \Zend_Db_Expr
    {
        return new \Zend_Db_Expr('COALESCE(' . self::COUNT_TABLE . '.customer_count, 0)');
    }

    private function loadExcludedWebsiteIds(): array
    {
        $groupIds = [];
        foreach ($this->_items as $item) {
            $groupIds[] = (int)$item->getData('customer_group_id');
        }
        $excluded = [];
        $connection = $this->getConnection();
        foreach (array_chunk($groupIds, self::EXCLUDED_CHUNK_SIZE) as $chunk) {
            $select = $connection->select()
                ->from($this->getTable('customer_group_excluded_website'), ['customer_group_id', 'website_id'])
                ->where('customer_group_id IN (?)', $chunk)
                ->order(['customer_group_id', 'website_id']);
            foreach ($connection->fetchAll($select) as $row) {
                $excluded[(int)$row['customer_group_id']][] = (int)$row['website_id'];
            }
        }
        return $excluded;
    }

    private function addExcludedWebsiteFilter(mixed $condition): static
    {
        $values = is_array($condition) ? ($condition['eq'] ?? $condition['in'] ?? null) : $condition;
        $values = is_array($values) ? $values : [$values];
        $ids = [];
        foreach ($values as $value) {
            if ((!is_int($value) && !is_string($value)) || !ctype_digit((string)$value)) {
                throw new LocalizedException(__('Invalid excluded website filter.'));
            }
            $ids[] = (int)$value;
        }
        $exists = $this->getConnection()->select()
            ->from(['excluded_website' => $this->getTable('customer_group_excluded_website')], new \Zend_Db_Expr('1'))
            ->where('excluded_website.customer_group_id = main_table.customer_group_id')
            ->where('excluded_website.website_id IN (?)', $ids);
        $this->getSelect()->where('EXISTS ?', $exists);
        return $this;
    }

    private function dropUnusedCountTable(Select $select): void
    {
        if ($this->countFiltered) {
            return;
        }
        $from = $select->getPart(Select::FROM);
        unset($from[self::COUNT_TABLE]);
        $select->setPart(Select::FROM, $from);
    }
}
