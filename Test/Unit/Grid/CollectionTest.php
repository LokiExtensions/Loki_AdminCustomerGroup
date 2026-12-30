<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\Collection;
use Magento\Framework\DataObject;
use Magento\Framework\DB\Adapter\Pdo\Mysql;
use Magento\Framework\DB\Select;
use Magento\Framework\DB\Select\SelectRenderer;
use Magento\Framework\Event\ManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CollectionTest extends TestCase
{
    private Mysql&MockObject $connection;
    private Select $select;
    /** @var list<mixed> */
    private array $quoted = [];

    protected function setUp(): void
    {
        $this->connection = $this->createMock(Mysql::class);
        $this->connection->method('select')->willReturnCallback(fn (): Select => $this->newSelect());
        $this->connection->method('quoteInto')->willReturnCallback(
            function (string $text, mixed $value): string {
                if (is_array($value)) {
                    $this->quoted[] = $value;
                }
                return str_replace('?', is_array($value) ? implode(',', $value) : (string)$value, $text);
            }
        );
        $this->select = $this->newSelect();
        $this->select->from(['main_table' => 'customer_group'], ['customer_group_id', 'customer_group_code']);
        $this->select->joinLeft(['customer_count_table' => 'counts'], 'x = y', ['customer_count']);
        $this->select->order('main_table.customer_group_code ASC');
        $this->select->limitPage(3, 20);
    }

    public function testBoundedIdsDropTheCountJoinWhenNothingFiltersOnIt(): void
    {
        $this->connection->expects(self::once())->method('fetchCol')->willReturnCallback(
            function (Select $select): array {
                self::assertSame(['main_table'], array_keys($select->getPart(Select::FROM)));
                self::assertSame(5, $select->getPart(Select::LIMIT_COUNT));
                self::assertEmpty($select->getPart(Select::LIMIT_OFFSET));
                self::assertSame([], $select->getPart(Select::ORDER));
                $columns = $select->getPart(Select::COLUMNS);
                self::assertCount(1, $columns);
                self::assertSame(['main_table', 'customer_group_id'], [$columns[0][0], $columns[0][1]]);
                return ['1', '4'];
            }
        );

        self::assertSame([1, 4], $this->collection()->getBoundedIds(5));
        self::assertSame(['main_table', 'customer_count_table'], array_keys($this->select->getPart(Select::FROM)));
        self::assertSame(20, $this->select->getPart(Select::LIMIT_COUNT));
        self::assertCount(1, $this->select->getPart(Select::ORDER));
    }

    public function testBoundedIdsKeepTheCountJoinWhenTheGridFiltersOnIt(): void
    {
        $this->connection->method('fetchCol')->willReturnCallback(
            function (Select $select): array {
                self::assertSame(['main_table', 'customer_count_table'], array_keys($select->getPart(Select::FROM)));
                return [];
            }
        );

        self::assertSame([], $this->collection(true)->getBoundedIds(5));
    }

    public function testBoundedCountsAreOrderedByIdAndKeyedByGroup(): void
    {
        $this->connection->expects(self::once())->method('fetchPairs')->willReturnCallback(
            function (Select $select): array {
                self::assertSame(7, $select->getPart(Select::LIMIT_COUNT));
                self::assertSame([['main_table.customer_group_id', 'ASC']], $select->getPart(Select::ORDER));
                $columns = $select->getPart(Select::COLUMNS);
                self::assertSame('customer_group_id', $columns[0][1]);
                self::assertSame('customer_count', $columns[1][2]);
                self::assertStringContainsString('COALESCE(customer_count_table.customer_count, 0)', (string)$columns[1][1]);
                self::assertSame(['main_table', 'customer_count_table'], array_keys($select->getPart(Select::FROM)));
                return ['2' => '5', '9' => '0'];
            }
        );

        self::assertSame([2 => 5, 9 => 0], $this->collection()->getBoundedCounts(7));
    }

    #[DataProvider('excludedWebsiteConditions')]
    public function testFiltersOnExcludedWebsitesWithAnExistsSubselect(mixed $condition, array $expectedIds): void
    {
        $filter = $this->createMock(Select::class);
        $filter->expects(self::once())->method('where')->with('EXISTS ?', self::callback(
            function (Select $exists) use ($expectedIds): bool {
                self::assertSame(['excluded_website'], array_keys($exists->getPart(Select::FROM)));
                self::assertSame('customer_group_excluded_website', $exists->getPart(Select::FROM)['excluded_website']['tableName']);
                $where = array_map(static fn (string $part): string => $part, $exists->getPart(Select::WHERE));
                self::assertSame(
                    [
                        '(excluded_website.customer_group_id = main_table.customer_group_id)',
                        'AND (excluded_website.website_id IN (' . implode(',', $expectedIds) . '))',
                    ],
                    $where
                );
                return true;
            }
        ));
        $collection = $this->collection(false, $filter);

        self::assertSame($collection, $collection->addFieldToFilter('excluded_websites', $condition));
        self::assertSame([$expectedIds], $this->quoted);
    }

    public function testEqualsWinsOverInWhenBothAreGiven(): void
    {
        $filter = $this->createMock(Select::class);
        $filter->expects(self::once())->method('where');

        $this->collection(false, $filter)->addFieldToFilter('excluded_websites', ['eq' => '5', 'in' => ['6']]);

        self::assertSame([[5]], $this->quoted);
    }

    public static function excludedWebsiteConditions(): array
    {
        return [
            'scalar' => ['3', [3]],
            'integer' => [4, [4]],
            'equals' => [['eq' => '5'], [5]],
            'in list' => [['in' => ['1', 2]], [1, 2]],
        ];
    }

    #[DataProvider('invalidExcludedWebsiteConditions')]
    public function testRefusesExcludedWebsiteFiltersThatAreNotWebsiteIds(mixed $condition): void
    {
        $filter = $this->createMock(Select::class);
        $filter->expects(self::never())->method('where');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('Invalid excluded website filter.');
        $this->collection(false, $filter)->addFieldToFilter('excluded_websites', $condition);
    }

    public static function invalidExcludedWebsiteConditions(): array
    {
        return [
            'text' => ['abc'],
            'empty' => [''],
            'negative' => ['-1'],
            'decimal' => ['1.5'],
            'float' => [1.5],
            'null' => [null],
            'unknown operator' => [['like' => '1']],
            'bad entry in list' => [['in' => [1, 'x']]],
            'nested' => [['in' => [[1]]]],
            'bool' => [true],
        ];
    }

    public function testAfterLoadAttachesTheSortedExcludedWebsitesOfEachGroup(): void
    {
        $items = [new DataObject(['customer_group_id' => '1']), new DataObject(['customer_group_id' => '2']),
            new DataObject(['customer_group_id' => '3'])];
        $this->connection->expects(self::once())->method('fetchAll')->willReturnCallback(
            function (Select $select): array {
                self::assertSame('customer_group_excluded_website', $select->getPart(Select::FROM)['customer_group_excluded_website']['tableName'] ?? null);
                self::assertSame(['customer_group_id', 'website_id'], array_map(
                    static fn (array $column): string => $column[1],
                    $select->getPart(Select::COLUMNS)
                ));
                self::assertSame([['customer_group_id', 'ASC'], ['website_id', 'ASC']], $select->getPart(Select::ORDER));
                self::assertSame(['(customer_group_id IN (1,2,3))'], $select->getPart(Select::WHERE));
                return [
                    ['customer_group_id' => '1', 'website_id' => '2'],
                    ['customer_group_id' => '1', 'website_id' => '3'],
                    ['customer_group_id' => '3', 'website_id' => '1'],
                ];
            }
        );

        $this->afterLoad($this->collection(), $items);

        self::assertSame([[1, 2, 3]], $this->quoted);
        self::assertSame('2,3', $items[0]->getData('excluded_websites'));
        self::assertSame('', $items[1]->getData('excluded_websites'));
        self::assertSame('1', $items[2]->getData('excluded_websites'));
    }

    public function testAfterLoadReadsTheExclusionsInChunksOfAThousandGroups(): void
    {
        $items = [];
        for ($id = 1; $id <= 1001; $id++) {
            $items[] = new DataObject(['customer_group_id' => $id]);
        }
        $sizes = [];
        $this->connection->expects(self::exactly(2))->method('fetchAll')->willReturnCallback(
            function (Select $select) use (&$sizes): array {
                $sizes[] = substr_count($select->getPart(Select::WHERE)[0], ',') + 1;
                return [];
            }
        );

        $this->afterLoad($this->collection(), $items);

        self::assertSame([1000, 1], $sizes);
    }

    public function testAfterLoadWithoutItemsQueriesNothing(): void
    {
        $this->connection->expects(self::never())->method('fetchAll');

        $this->afterLoad($this->collection(), []);
    }

    public function testInitialSelectJoinsAnAggregatedCountOfTheIndexedCustomerGroupColumn(): void
    {
        $select = $this->newSelect();
        $collection = $this->collection(false, $select);
        (new \ReflectionProperty($collection, '_mainTable'))->setValue($collection, 'customer_group');

        self::assertSame($collection, (new \ReflectionMethod($collection, '_initSelect'))->invoke($collection));

        $from = $select->getPart(Select::FROM);
        self::assertSame('customer_group', $from['main_table']['tableName']);
        self::assertSame('main_table', array_key_first($from));
        $columns = [];
        foreach ($select->getPart(Select::COLUMNS) as [, $column, $alias]) {
            $columns[(string)$alias] = $column;
        }
        self::assertArrayHasKey('customer_count', $columns);
        self::assertStringContainsString('COALESCE(customer_count_table.customer_count, 0)', (string)$columns['customer_count']);
        self::assertArrayHasKey('customer_count_table', $from);
        self::assertSame('left join', $from['customer_count_table']['joinType']);
        self::assertSame('customer_count_table.group_id = main_table.customer_group_id', $from['customer_count_table']['joinCondition']);
        $counts = $from['customer_count_table']['tableName'];
        self::assertInstanceOf(Select::class, $counts);
        self::assertSame(['group_id'], $counts->getPart(Select::GROUP));
        $countColumns = $counts->getPart(Select::COLUMNS);
        self::assertSame(['group_id', 'customer_count'], [$countColumns[0][1], $countColumns[1][2]]);
        self::assertSame('customer_entity', $counts->getPart(Select::FROM)['customer_entity']['tableName']);
        $filterMap = (new \ReflectionProperty($collection, '_map'))->getValue($collection);
        self::assertStringContainsString('customer_count_table.customer_count', (string)$filterMap['fields']['customer_count']);
    }

    private function newSelect(): Select
    {
        return new Select($this->connection, $this->createStub(SelectRenderer::class));
    }

    private function collection(bool $countFiltered = false, ?Select $select = null): Collection
    {
        $select ??= $this->select;
        $collection = $this->getMockBuilder(Collection::class)->disableOriginalConstructor()
            ->onlyMethods(['getConnection', 'getSelect', 'getTable'])->getMock();
        $collection->method('getConnection')->willReturn($this->connection);
        $collection->method('getSelect')->willReturn($select);
        $collection->method('getTable')->willReturnArgument(0);
        if ($countFiltered) {
            (new \ReflectionProperty(Collection::class, 'countFiltered'))->setValue($collection, true);
        }

        return $collection;
    }

    /**
     * @param DataObject[] $items
     */
    private function afterLoad(Collection $collection, array $items): void
    {
        $property = new \ReflectionProperty($collection, '_items');
        $property->setValue($collection, $items);
        $events = new \ReflectionProperty($collection, '_eventManager');
        $manager = $this->createMock(ManagerInterface::class);
        $manager->expects(self::atLeastOnce())->method('dispatch')->with('core_collection_abstract_load_after');
        $events->setValue($collection, $manager);

        self::assertSame($collection, (new \ReflectionMethod($collection, '_afterLoad'))->invoke($collection));
    }
}
