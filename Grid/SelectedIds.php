<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\Exception\LocalizedException;

class SelectedIds
{
    public function normalize(mixed $selected): array
    {
        if (!is_array($selected) || $selected === [] || count($selected) > 10000) {
            throw new LocalizedException(__('Select between 1 and 10000 customer groups.'));
        }

        $ids = [];
        foreach ($selected as $value) {
            if ((!is_int($value) && !is_string($value))
                || !preg_match('/^(0|[1-9][0-9]*)$/D', (string)$value)
                || strlen((string)$value) > 10
                || (int)$value > 4294967295
            ) {
                throw new LocalizedException(__('Invalid customer group selection.'));
            }
            $ids[] = (int)$value;
        }
        return array_values(array_unique($ids));
    }
}
