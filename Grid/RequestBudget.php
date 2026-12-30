<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\Phrase;

class RequestBudget
{
    public const MAX_GROUPS = 500;
    public const MAX_CUSTOMERS = 5000;

    /**
     * @param int[] $ids
     * @return array{0: int[], 1: int[]} the groups that one request processes, and the groups that are left over
     */
    public function splitGroups(array $ids): array
    {
        return [array_slice($ids, 0, self::MAX_GROUPS), array_slice($ids, self::MAX_GROUPS)];
    }

    public function isTooLargeForARequest(int $customers): bool
    {
        return $customers > self::MAX_CUSTOMERS;
    }

    public function fits(int $alreadyMoved, int $customers): bool
    {
        return $alreadyMoved + $customers <= self::MAX_CUSTOMERS;
    }

    public function tooManyCustomers(int $customers): Phrase
    {
        return __(
            'It has %1 customers, more than the %2 that one request can move to the default group. '
            . 'Move some of them to another group first.',
            $customers,
            self::MAX_CUSTOMERS
        );
    }
}
