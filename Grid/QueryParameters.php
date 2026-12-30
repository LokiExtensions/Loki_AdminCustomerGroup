<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\Exception\LocalizedException;

class QueryParameters
{
    private const RANGE_FILTERS = ['customer_group_id', 'customer_count'];
    private const NUMERIC_FILTERS = ['tax_class_id', 'excluded_websites'];
    private const TEXT_FILTERS = ['placeholder', 'customer_group_code'];
    private const SORTABLE_FIELDS = ['customer_group_id', 'customer_group_code', 'tax_class_id', 'customer_count'];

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
        $allowed = [...self::TEXT_FILTERS, ...self::RANGE_FILTERS, ...self::NUMERIC_FILTERS];
        if (array_diff(array_keys($filters), $allowed)) {
            throw new LocalizedException(__('Invalid filter field.'));
        }
        foreach ($filters as $field => $value) {
            if (in_array($field, self::RANGE_FILTERS, true)) {
                $this->validateRange($value);
            } else {
                $this->validateScalar($value);
                if (in_array($field, self::NUMERIC_FILTERS, true) && !$this->isEmptyOrNumber($value)) {
                    throw new LocalizedException(__('Invalid numeric filter.'));
                }
            }
        }
        $sorting = $params['sorting'] ?? ['field' => 'customer_group_id', 'direction' => 'asc'];
        if (!is_array($sorting)
            || !in_array($sorting['field'] ?? null, self::SORTABLE_FIELDS, true)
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

    private function validateRange(mixed $value): void
    {
        if (!is_array($value) || array_diff(array_keys($value), ['from', 'to'])) {
            throw new LocalizedException(__('Invalid range filter.'));
        }
        foreach ($value as $bound) {
            $this->validateScalar($bound);
            if (!$this->isEmptyOrNumber($bound)) {
                throw new LocalizedException(__('Invalid range filter.'));
            }
        }
    }

    private function isEmptyOrNumber(string|int $value): bool
    {
        $text = (string)$value;
        return $text === '' || (ctype_digit($text) && strlen($text) <= 10);
    }

    private function validateScalar(mixed $value): void
    {
        if ((!is_string($value) && !is_int($value)) || strlen((string)$value) > 255) {
            throw new LocalizedException(__('Invalid filter value.'));
        }
    }
}
