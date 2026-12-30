<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Customer\Model\ResourceModel\Group\Grid\Collection as GroupGridCollection;
use Magento\Framework\DB\Select;

class Collection extends GroupGridCollection
{
    private const COUNT_TABLE = 'customer_count_table';
    private const EXCLUDED_CHUNK_SIZE = 1000;

    private bool $countFiltered = false;

    public function getBoundedIds(int $limit): array
    {
        $select = clone $this->getSelect();
        $select->reset(Select::ORDER);
        $select->reset(Select::LIMIT_COUNT);
        $select->reset(Select::LIMIT_OFFSET);
        $select->reset(Select::COLUMNS);
        $select->columns('customer_group_id', 'main_table');
        $select->limit($limit);
        $this->dropUnusedCountTable($select);

        return array_map('intval', $this->getConnection()->fetchCol($select));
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
        $expression = new \Zend_Db_Expr('COALESCE(' . self::COUNT_TABLE . '.customer_count, 0)');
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
                throw new \InvalidArgumentException('Excluded website filters need website IDs.');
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
