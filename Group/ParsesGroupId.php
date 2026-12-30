<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Group;

use Magento\Framework\Exception\LocalizedException;

trait ParsesGroupId
{
    protected function parseGroupId(mixed $value): int
    {
        if ((!is_int($value) && !is_string($value))
            || !preg_match('/^(0|[1-9][0-9]*)$/D', (string)$value)
            || filter_var($value, FILTER_VALIDATE_INT) === false
        ) {
            throw new LocalizedException(__('Invalid customer group identifier.'));
        }
        return (int)$value;
    }
}
