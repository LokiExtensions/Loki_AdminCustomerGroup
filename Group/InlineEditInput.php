<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Group;

use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Magento\Framework\Exception\LocalizedException;

class InlineEditInput
{
    public const MAX_ITEMS = 100;
    private const EDITABLE_FIELDS = ['customer_group_code', 'tax_class_id'];
    private const INDEX_FIELD = 'customer_group_id';

    public function __construct(private readonly SelectedIds $selectedIds)
    {
    }

    /**
     * @return array<int, array{code: ?string, tax_class_id: ?string}> the requested changes by group ID
     */
    public function parse(mixed $items): array
    {
        if (!is_array($items) || $items === [] || count($items) > self::MAX_ITEMS) {
            throw new LocalizedException(__('Invalid inline edit request.'));
        }

        $changes = [];
        foreach ($items as $key => $fields) {
            $id = $this->selectedIds->single($key);
            if (!is_array($fields)
                || array_diff(array_keys($fields), [...self::EDITABLE_FIELDS, self::INDEX_FIELD])
                || !array_intersect(array_keys($fields), self::EDITABLE_FIELDS)
            ) {
                throw new LocalizedException(__('Invalid inline edit request.'));
            }
            if (array_key_exists(self::INDEX_FIELD, $fields)
                && $this->selectedIds->single($fields[self::INDEX_FIELD]) !== $id
            ) {
                throw new LocalizedException(__('Invalid inline edit request.'));
            }
            $changes[$id] = [
                'code' => $this->readText($fields, 'customer_group_code'),
                'tax_class_id' => $this->readText($fields, 'tax_class_id'),
            ];
        }

        return $changes;
    }

    private function readText(array $fields, string $field): ?string
    {
        if (!array_key_exists($field, $fields)) {
            return null;
        }
        $value = $fields[$field];
        if ((!is_string($value) && !is_int($value)) || strlen((string)$value) > 255) {
            throw new LocalizedException(__('Invalid inline edit request.'));
        }

        return (string)$value;
    }
}
