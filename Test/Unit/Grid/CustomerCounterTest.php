<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\CustomerCounter;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\TestCase;

class CustomerCounterTest extends TestCase
{
    public function testNoGroupsNeverTouchTheDatabase(): void
    {
        $resource = $this->createMock(ResourceConnection::class);
        $resource->expects(self::never())->method('getConnection');

        self::assertSame([], (new CustomerCounter($resource))->countByGroup([]));
    }

    public function testCountsAreQueriedOncePerDistinctIntegerGroupAndReturnedAsIntegers(): void
    {
        $select = $this->createMock(Select::class);
        $select->expects(self::once())->method('from')
            ->with('customer_entity_prefixed', self::callback(
                static fn (array $columns): bool => $columns[0] === 'group_id' && isset($columns[1])
            ))
            ->willReturnSelf();
        $select->expects(self::once())->method('where')->with('group_id IN (?)', self::identicalTo([3, 0, 7]))->willReturnSelf();
        $select->expects(self::once())->method('group')->with('group_id')->willReturnSelf();
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->expects(self::once())->method('fetchPairs')->with($select)
            ->willReturn(['3' => '12', '7' => '1']);
        $resource = $this->createStub(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTableName')->with('customer_entity')->willReturn('customer_entity_prefixed');

        self::assertSame([3 => 12, 7 => 1], (new CustomerCounter($resource))->countByGroup(['3', 0, 3, '7']));
    }

    public function testEachGroupIsCountedOncePerRequestAndOnlyTheUnknownOnesAreAskedLater(): void
    {
        $queried = [];
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('group')->willReturnSelf();
        $select->method('where')->willReturnCallback(
            function (string $condition, array $ids) use (&$queried, $select): Select {
                $queried[] = $ids;
                return $select;
            }
        );
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchPairs')->willReturnOnConsecutiveCalls(['3' => '12'], ['9' => '4']);
        $resource = $this->createStub(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTableName')->willReturn('customer_entity');
        $counter = new CustomerCounter($resource);

        self::assertSame([3 => 12], $counter->countByGroup([3, 5]));
        self::assertSame([3 => 12, 9 => 4], $counter->countByGroup([3, 5, 9]));
        self::assertSame([3 => 12], $counter->countByGroup([3]));
        self::assertSame([[3, 5], [9]], $queried);
    }

    public function testTheCountsAreReadAgainAfterTheRequestStateIsReset(): void
    {
        $select = $this->createStub(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $select->method('group')->willReturnSelf();
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->expects(self::exactly(2))->method('fetchPairs')->willReturnOnConsecutiveCalls(['3' => '1'], ['3' => '2']);
        $resource = $this->createStub(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $counter = new CustomerCounter($resource);

        self::assertSame([3 => 1], $counter->countByGroup([3]));
        $counter->_resetState();
        self::assertSame([3 => 2], $counter->countByGroup([3]));
    }
}
