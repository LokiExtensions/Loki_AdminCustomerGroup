<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\BulkDelete;
use Loki\AdminCustomerGroup\Grid\CustomerCounter;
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
        $result = (new BulkDelete($repository, $this->counter([6 => 4, 7 => 9, 8 => 1]), $logger))->execute([0, 6, 7, 8]);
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

        $result = (new BulkDelete($repository, $counter, $this->createStub(LoggerInterface::class)))->execute([3, 4]);

        self::assertSame(['count', 'delete', 'delete'], $order);
        self::assertSame(2, $result['moved']);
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

        $result = (new BulkDelete($repository, $this->counter([4 => 2]), $this->createStub(LoggerInterface::class)))
            ->execute([4]);

        self::assertSame([], $result['deleted']);
        self::assertSame(0, $result['moved']);
        self::assertSame([4 => 'Cannot delete group.'], $result['rejected']);
    }

    public function testAGroupThatTheRepositoryReportsAsNotDeletedIsRejected(): void
    {
        $repository = $this->createStub(GroupRepositoryInterface::class);
        $repository->method('deleteById')->willReturn(false);

        $result = (new BulkDelete($repository, $this->counter([4 => 2]), $this->createStub(LoggerInterface::class)))
            ->execute([4]);

        self::assertSame([], $result['deleted']);
        self::assertSame([4 => 'The customer group could not be deleted.'], $result['rejected']);
    }
}
