<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

class CustomerGridFilter
{
    public function apply(array $bookmark, int $groupId): array
    {
        $current = is_array($bookmark['current'] ?? null) ? $bookmark['current'] : [];
        $applied = is_array($current['filters']['applied'] ?? null) ? $current['filters']['applied'] : [];
        $applied['placeholder'] = true;
        $applied['group_id'] = (string)$groupId;
        $current['filters'] = ['applied' => $applied];
        if (is_array($current['paging'] ?? null)) {
            $current['paging']['current'] = 1;
        }
        $bookmark['current'] = $current;
        return $bookmark;
    }

    public function hasOtherConstraints(array $bookmark): bool
    {
        $current = is_array($bookmark['current'] ?? null) ? $bookmark['current'] : [];
        $applied = is_array($current['filters']['applied'] ?? null) ? $current['filters']['applied'] : [];
        unset($applied['placeholder'], $applied['group_id']);
        $search = $current['search']['value'] ?? '';
        return array_filter($applied, static fn ($value) => $value !== '' && $value !== null && $value !== []) !== []
            || (is_string($search) && $search !== '');
    }
}
