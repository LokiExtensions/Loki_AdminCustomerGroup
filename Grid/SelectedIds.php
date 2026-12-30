<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\Exception\LocalizedException;

class SelectedIds
{
    public const MAX_SELECTED = 10000;
    private const MAX_ID = 4294967295;

    public function normalize(mixed $selected): array
    {
        if (!is_array($selected) || $selected === [] || count($selected) > self::MAX_SELECTED) {
            throw new LocalizedException(__('Select between 1 and %1 customer groups.', self::MAX_SELECTED));
        }

        $ids = [];
        foreach ($selected as $value) {
            $id = $this->parse($value);
            if ($id === null) {
                throw new LocalizedException(__('Invalid customer group selection.'));
            }
            $ids[] = $id;
        }
        return array_values(array_unique($ids));
    }

    public function single(mixed $value): int
    {
        return $this->parse($value) ?? throw new LocalizedException(__('Invalid customer group identifier.'));
    }

    /**
     * @return int|null the unsigned integer identifier, or null for anything but its canonical decimal form
     */
    public function parse(mixed $value): ?int
    {
        if ((!is_int($value) && !is_string($value))
            || !preg_match('/^(0|[1-9][0-9]*)$/D', (string)$value)
            || strlen((string)$value) > 10
            || (int)$value > self::MAX_ID
        ) {
            return null;
        }

        return (int)$value;
    }
}
