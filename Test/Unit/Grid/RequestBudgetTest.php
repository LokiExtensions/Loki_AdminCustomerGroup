<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\RequestBudget;
use PHPUnit\Framework\TestCase;

class RequestBudgetTest extends TestCase
{
    public function testTheBudgetsAreTheDocumentedOnes(): void
    {
        self::assertSame(500, RequestBudget::MAX_GROUPS);
        self::assertSame(5000, RequestBudget::MAX_CUSTOMERS);
    }

    public function testExactlyTheGroupBudgetIsProcessed(): void
    {
        [$process, $leftOver] = (new RequestBudget())->splitGroups(range(1, 500));

        self::assertCount(500, $process);
        self::assertSame([], $leftOver);
    }

    public function testTheFirstGroupsAreProcessedAndTheRestIsLeftOverInOrder(): void
    {
        [$process, $leftOver] = (new RequestBudget())->splitGroups(range(1, 503));

        self::assertSame(range(1, 500), $process);
        self::assertSame([501, 502, 503], $leftOver);
    }

    public function testNoGroupsSplitIntoNothing(): void
    {
        self::assertSame([[], []], (new RequestBudget())->splitGroups([]));
    }

    public function testASingleGroupIsTooLargeOnlyAboveTheCustomerBudget(): void
    {
        $budget = new RequestBudget();

        self::assertFalse($budget->isTooLargeForARequest(0));
        self::assertFalse($budget->isTooLargeForARequest(5000));
        self::assertTrue($budget->isTooLargeForARequest(5001));
    }

    public function testMovedCustomersFitUpToTheBudgetInclusive(): void
    {
        $budget = new RequestBudget();

        self::assertTrue($budget->fits(0, 5000));
        self::assertTrue($budget->fits(4000, 1000));
        self::assertFalse($budget->fits(4000, 1001));
        self::assertFalse($budget->fits(5000, 1));
    }

    public function testTheRefusalNamesTheNumbers(): void
    {
        self::assertSame(
            'It has 7000 customers, more than the 5000 that one request can move to the default group. '
            . 'Move some of them to another group first.',
            (string)(new RequestBudget())->tooManyCustomers(7000)
        );
    }
}
