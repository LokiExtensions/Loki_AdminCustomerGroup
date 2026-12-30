<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\App\ResourceConnection;

class CustomerCounter
{
    public function __construct(private readonly ResourceConnection $resourceConnection)
    {
    }

    /**
     * @param int[] $groupIds at most the selection bound of SelectedIds
     * @return array<int, int> customers per group; groups without customers are absent
     */
    public function countByGroup(array $groupIds): array
    {
        $groupIds = array_values(array_unique(array_map('intval', $groupIds)));
        if ($groupIds === []) {
            return [];
        }
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(
                $this->resourceConnection->getTableName('customer_entity'),
                ['group_id', new \Zend_Db_Expr('COUNT(*)')]
            )
            ->where('group_id IN (?)', $groupIds)
            ->group('group_id');

        $counts = [];
        foreach ($connection->fetchPairs($select) as $groupId => $count) {
            $counts[(int)$groupId] = (int)$count;
        }
        return $counts;
    }
}
