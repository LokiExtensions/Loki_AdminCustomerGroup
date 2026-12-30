<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

class CustomerGridFilter
{
    public function apply(array $bookmark, int $groupId): array
    {
        $current = is_array($bookmark['current'] ?? null) ? $bookmark['current'] : [];
        $current['filters'] = ['applied' => ['placeholder' => true, 'group_id' => (string)$groupId]];
        $current['search'] = ['value' => ''];
        if (is_array($current['paging'] ?? null)) {
            $current['paging']['current'] = 1;
        }
        $bookmark['current'] = $current;
        return $bookmark;
    }
}
