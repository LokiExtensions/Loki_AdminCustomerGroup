<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

class CustomerCounter implements ResetAfterRequestInterface
{
    /** @var array<int, int> customers per group already read in this request, zero included */
    private array $known = [];

    public function __construct(private readonly ResourceConnection $resourceConnection)
    {
    }

    /**
     * Each group is counted once per request, however often it is asked for.
     *
     * @param int[] $groupIds at most the selection bound of SelectedIds
     * @return array<int, int> customers per group; groups without customers are absent
     */
    public function countByGroup(array $groupIds): array
    {
        $groupIds = array_values(array_unique(array_map('intval', $groupIds)));
        $unknown = array_values(array_filter($groupIds, fn (int $id): bool => !isset($this->known[$id])));
        if ($unknown !== []) {
            $this->read($unknown);
        }

        $counts = [];
        foreach ($groupIds as $groupId) {
            if ($this->known[$groupId] > 0) {
                $counts[$groupId] = $this->known[$groupId];
            }
        }
        return $counts;
    }

    public function _resetState(): void
    {
        $this->known = [];
    }

    /**
     * @param int[] $groupIds
     */
    private function read(array $groupIds): void
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(
                $this->resourceConnection->getTableName('customer_entity'),
                ['group_id', new \Zend_Db_Expr('COUNT(*)')]
            )
            ->where('group_id IN (?)', $groupIds)
            ->group('group_id');

        foreach ($groupIds as $groupId) {
            $this->known[$groupId] = 0;
        }
        foreach ($connection->fetchPairs($select) as $groupId => $count) {
            $this->known[(int)$groupId] = (int)$count;
        }
    }
}
