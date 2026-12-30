<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\BulkDelete;
use Loki\AdminCustomerGroup\Grid\CustomerCounter;
use Loki\AdminCustomerGroup\Grid\DefaultGroups;
use Loki\AdminCustomerGroup\Grid\RequestBudget;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\StateException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class BulkDeleteTest extends TestCase
{
    public function testContinuesAfterCoreRejectionAndUnexpectedFailure(): void
    {
        $repository = $this->createMock(GroupRepositoryInterface::class);
        $repository->expects(self::exactly(4))->method('deleteById')->willReturnCallback(
            static function (int $id): bool {
                if ($id === 0) {
                    throw new StateException(__('Cannot delete group.'));
                }
                if ($id === 7) {
                    throw new \RuntimeException('Private database details');
                }
                return true;
            }
        );
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(
            self::isType('string'),
            self::callback(static fn (array $context): bool => $context['exception'] instanceof \RuntimeException
                && $context['id'] === 7)
        );
        $result = ($this->bulkDelete($repository, $this->counter([6 => 4, 7 => 9, 8 => 1]), $logger))->execute([0, 6, 7, 8]);
        self::assertSame([6, 8], $result['deleted']);
        self::assertSame(5, $result['moved']);
        self::assertArrayHasKey(0, $result['rejected']);
        self::assertArrayHasKey(7, $result['rejected']);
        self::assertIsString($result['rejected'][7]);
        self::assertStringNotContainsString('Private', $result['rejected'][7]);
    }

    public function testCountsAreReadOnceBeforeAnyDeletion(): void
    {
        $order = [];
        $counter = $this->createMock(CustomerCounter::class);
        $counter->expects(self::once())->method('countByGroup')->with([3, 4])->willReturnCallback(
            static function () use (&$order): array {
                $order[] = 'count';
                return [3 => 2];
            }
        );
        $repository = $this->createMock(GroupRepositoryInterface::class);
        $repository->method('deleteById')->willReturnCallback(static function () use (&$order): bool {
            $order[] = 'delete';
            return true;
        });

        $result = ($this->bulkDelete($repository, $counter))->execute([3, 4]);

        self::assertSame(['count', 'delete', 'delete'], $order);
        self::assertSame(2, $result['moved']);
    }

    private function bulkDelete(
        GroupRepositoryInterface $repository,
        CustomerCounter $counter,
        ?LoggerInterface $logger = null
    ): BulkDelete {
        $defaults = $this->createStub(DefaultGroups::class);
        $defaults->method('getProtectedIds')->willReturn([0, 1]);

        return new BulkDelete(
            $repository,
            $counter,
            $defaults,
            new RequestBudget(),
            $logger ?? $this->createStub(LoggerInterface::class)
        );
    }

    private function counter(array $counts): CustomerCounter
    {
        $counter = $this->createStub(CustomerCounter::class);
        $counter->method('countByGroup')->willReturn($counts);

        return $counter;
    }

    public function testReportsAnEmptyDeletedListWhenNothingCouldBeDeleted(): void
    {
        $repository = $this->createStub(GroupRepositoryInterface::class);
        $repository->method('deleteById')->willThrowException(new StateException(__('Cannot delete group.')));

        $result = $this->bulkDelete($repository, $this->counter([4 => 2]))->execute([4]);

        self::assertSame([], $result['deleted']);
        self::assertSame(0, $result['moved']);
        self::assertSame([4 => 'Cannot delete group.'], $result['rejected']);
    }

    public function testAGroupThatTheRepositoryReportsAsNotDeletedIsRejected(): void
    {
        $repository = $this->createStub(GroupRepositoryInterface::class);
        $repository->method('deleteById')->willReturn(false);

        $result = $this->bulkDelete($repository, $this->counter([4 => 2]))->execute([4]);

        self::assertSame([], $result['deleted']);
        self::assertSame([4 => 'The customer group could not be deleted.'], $result['rejected']);
    }

    public function testGroupsBeyondTheGroupBudgetAreSkippedAndNeverCounted(): void
    {
        $ids = range(10, 10 + RequestBudget::MAX_GROUPS + 2);
        $counter = $this->createMock(CustomerCounter::class);
        $counter->expects(self::once())->method('countByGroup')
            ->with(array_slice($ids, 0, RequestBudget::MAX_GROUPS))->willReturn([]);
        $repository = $this->createMock(GroupRepositoryInterface::class);
        $repository->expects(self::exactly(RequestBudget::MAX_GROUPS))->method('deleteById')->willReturn(true);

        $result = $this->bulkDelete($repository, $counter)->execute($ids);

        self::assertCount(RequestBudget::MAX_GROUPS, $result['deleted']);
        self::assertSame(array_slice($ids, RequestBudget::MAX_GROUPS), $result['skipped']);
        self::assertSame([], $result['rejected']);
    }

    public function testAGroupWithMoreCustomersThanOneRequestMovesIsRejectedAndNeverDeleted(): void
    {
        $repository = $this->createMock(GroupRepositoryInterface::class);
        $repository->expects(self::once())->method('deleteById')->with(8)->willReturn(true);

        $result = $this->bulkDelete($repository, $this->counter([7 => 5001, 8 => 1]))->execute([7, 8]);

        self::assertSame([8], $result['deleted']);
        self::assertSame(1, $result['moved']);
        self::assertSame([], $result['skipped']);
        self::assertStringContainsString('It has 5001 customers', $result['rejected'][7]);
    }

    public function testAGroupWithExactlyTheCustomerBudgetIsDeleted(): void
    {
        $repository = $this->createMock(GroupRepositoryInterface::class);
        $repository->expects(self::once())->method('deleteById')->with(7)->willReturn(true);

        $result = $this->bulkDelete($repository, $this->counter([7 => 5000]))->execute([7]);

        self::assertSame([7], $result['deleted']);
        self::assertSame(5000, $result['moved']);
    }

    public function testGroupsThatWouldExceedTheCustomerBudgetOfTheRequestAreSkippedAndLaterSmallOnesStillRun(): void
    {
        $deleted = [];
        $repository = $this->createStub(GroupRepositoryInterface::class);
        $repository->method('deleteById')->willReturnCallback(static function (int $id) use (&$deleted): bool {
            $deleted[] = $id;
            return true;
        });

        $result = $this->bulkDelete($repository, $this->counter([4 => 3000, 5 => 2500, 6 => 1000, 7 => 900]))
            ->execute([4, 5, 6, 7]);

        self::assertSame([4, 6, 7], $deleted);
        self::assertSame([5], $result['skipped']);
        self::assertSame(4900, $result['moved']);
    }

    public function testProtectedGroupsAreNotCountedAgainstTheBudgetAndReachCore(): void
    {
        $repository = $this->createMock(GroupRepositoryInterface::class);
        $repository->expects(self::once())->method('deleteById')->with(1)
            ->willThrowException(new StateException(__('Cannot delete group.')));

        $result = $this->bulkDelete($repository, $this->counter([1 => 90000]))->execute([1]);

        self::assertSame([1 => 'Cannot delete group.'], $result['rejected']);
        self::assertSame([], $result['skipped']);
    }

    public function testAFailedDeletionDoesNotUseUpTheCustomerBudget(): void
    {
        $repository = $this->createStub(GroupRepositoryInterface::class);
        $repository->method('deleteById')->willReturnCallback(static function (int $id): bool {
            if ($id === 4) {
                throw new StateException(__('Nope.'));
            }
            return true;
        });

        $result = $this->bulkDelete($repository, $this->counter([4 => 4000, 5 => 4000]))->execute([4, 5]);

        self::assertSame([5], $result['deleted']);
        self::assertSame([], $result['skipped']);
    }
}
