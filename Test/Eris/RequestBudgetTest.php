<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Loki\AdminCustomerGroup\Grid\RequestBudget;
use PHPUnit\Framework\TestCase;

class RequestBudgetTest extends TestCase
{
    use TestTrait;

    public function testSplittingLosesNoGroupAndKeepsTheOrder(): void
    {
        $this->forAll(Generators::choose(0, 1500))->then(function (int $count): void {
            $ids = $count === 0 ? [] : range(1, $count);
            [$process, $leftOver] = (new RequestBudget())->splitGroups($ids);

            $this->assertSame($ids, [...$process, ...$leftOver]);
            $this->assertLessThanOrEqual(RequestBudget::MAX_GROUPS, count($process));
            $this->assertSame($count > RequestBudget::MAX_GROUPS, $leftOver !== []);
        });
    }

    public function testASeriesOfGroupsNeverMovesMoreThanTheCustomerBudget(): void
    {
        $this->forAll(Generators::seq(Generators::choose(0, 6000)))->then(function (array $counts): void {
            $budget = new RequestBudget();
            $moved = 0;
            foreach ($counts as $customers) {
                if (!$budget->isTooLargeForARequest($customers) && $budget->fits($moved, $customers)) {
                    $moved += $customers;
                }
            }

            $this->assertLessThanOrEqual(RequestBudget::MAX_CUSTOMERS, $moved);
        });
    }
}
