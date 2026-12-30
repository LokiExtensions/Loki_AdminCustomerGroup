<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

class IdList
{
    private const LISTED_IDS = 20;

    /**
     * @param int[] $ids
     */
    public function format(array $ids): string
    {
        $shown = array_map(static fn (int $id): string => '#' . $id, array_slice($ids, 0, self::LISTED_IDS));
        $list = implode(', ', $shown);
        $more = count($ids) - self::LISTED_IDS;

        return $more > 0 ? (string)__('%1 and %2 more', $list, $more) : $list;
    }
}
