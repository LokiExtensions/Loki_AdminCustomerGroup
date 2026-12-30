<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\Exception\LocalizedException;

class QueryParameters
{
    public function normalize(array $params): array
    {
        $search = $params['search'] ?? '';
        if (!is_string($search) || strlen($search) > 255) {
            throw new LocalizedException(__('Invalid search text.'));
        }
        $filters = $params['filters'] ?? [];
        if (!is_array($filters)) {
            throw new LocalizedException(__('Invalid filters.'));
        }
        $allowed = ['placeholder', 'customer_group_id', 'customer_group_code', 'tax_class_id'];
        if (array_diff(array_keys($filters), $allowed)) {
            throw new LocalizedException(__('Invalid filter field.'));
        }
        foreach ($filters as $field => $value) {
            if ($field === 'customer_group_id') {
                if (!is_array($value) || array_diff(array_keys($value), ['from', 'to'])) {
                    throw new LocalizedException(__('Invalid ID filter.'));
                }
                foreach ($value as $bound) {
                    $this->validateScalar($bound);
                    if ($bound !== '' && !ctype_digit((string)$bound)) {
                        throw new LocalizedException(__('Invalid ID filter.'));
                    }
                }
            } else {
                $this->validateScalar($value);
                if ($field === 'tax_class_id' && $value !== '' && !ctype_digit((string)$value)) {
                    throw new LocalizedException(__('Invalid tax class filter.'));
                }
            }
        }
        $sorting = $params['sorting'] ?? ['field' => 'customer_group_id', 'direction' => 'asc'];
        if (!is_array($sorting)
            || !in_array($sorting['field'] ?? null, ['customer_group_id', 'customer_group_code', 'tax_class_id'], true)
            || !is_string($sorting['direction'] ?? null)
            || !in_array(strtolower($sorting['direction']), ['asc', 'desc'], true)
        ) {
            throw new LocalizedException(__('Invalid sort order.'));
        }
        return [
            'search' => $search,
            'filters' => $filters,
            'sorting' => ['field' => $sorting['field'], 'direction' => strtolower($sorting['direction'])],
            'paging' => ['pageSize' => 200, 'current' => 1]
        ];
    }

    private function validateScalar(mixed $value): void
    {
        if ((!is_string($value) && !is_int($value)) || strlen((string)$value) > 255) {
            throw new LocalizedException(__('Invalid filter value.'));
        }
    }
}
