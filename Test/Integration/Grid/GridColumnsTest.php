<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Loki\AdminComponents\UiComponent\ListingLoader;
use Loki\AdminCustomerGroup\Grid\Collection;
use Loki\AdminCustomerGroup\Grid\CsvExport;
use Loki\AdminCustomerGroup\Grid\FilteredCollection;
use Magento\Customer\Api\Data\GroupExtensionInterfaceFactory;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Filesystem;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Test\Fixture\Website as WebsiteFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class GridColumnsTest extends TestCase
{
    protected function tearDown(): void
    {
        Bootstrap::getObjectManager()->removeSharedInstance(ListingLoader::class);
        Bootstrap::getObjectManager()->removeSharedInstance(FilteredCollection::class);
        parent::tearDown();
    }

    public function testCollectionKeepsTheConfigurationAndEventNamesOfTheCoreGridCollection(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $loki = $objectManager->create(Collection::class);
        $core = $objectManager->create(\Magento\Customer\Model\ResourceModel\Group\Grid\Collection::class);

        foreach (['_eventPrefix', '_eventObject'] as $property) {
            self::assertSame($this->read($core, $property), $this->read($loki, $property));
        }
        self::assertSame('customer_group_grid_collection', $this->read($loki, '_eventPrefix'));
        self::assertSame($core->getMainTable(), $loki->getMainTable());
        self::assertSame(get_class($core->getResource()), get_class($loki->getResource()));
    }

    public function testCustomerCountIsAggregatedPerGroupAndZeroWithoutCustomers(): void
    {
        $ids = $this->createGroupsWithCustomers(['A' => 3, 'B' => 0, 'C' => 1]);
        $counts = $this->counts($this->getCollection(['search' => 'LokiCols']));
        self::assertSame([$ids['A'] => 3, $ids['B'] => 0, $ids['C'] => 1], $counts);
    }

    public function testSortingByCustomerCountInBothDirections(): void
    {
        $ids = $this->createGroupsWithCustomers(['A' => 3, 'B' => 0, 'C' => 1]);
        $ascending = $this->getCollection(
            ['search' => 'LokiCols', 'sorting' => ['field' => 'customer_count', 'direction' => 'asc']]
        );
        self::assertSame([$ids['B'], $ids['C'], $ids['A']], array_keys($this->counts($ascending)));
        $descending = $this->getCollection(
            ['search' => 'LokiCols', 'sorting' => ['field' => 'customer_count', 'direction' => 'desc']]
        );
        self::assertSame([$ids['A'], $ids['C'], $ids['B']], array_keys($this->counts($descending)));
    }

    public function testRangeFilterOnCustomerCountAndMatchingSize(): void
    {
        $ids = $this->createGroupsWithCustomers(['A' => 3, 'B' => 0, 'C' => 1]);
        $cases = [
            [['from' => '1'], ['A', 'C']],
            [['to' => '1'], ['B', 'C']],
            [['from' => '1', 'to' => '1'], ['C']],
            [['from' => '0', 'to' => '0'], ['B']],
            [['from' => '4'], []],
        ];
        foreach ($cases as [$range, $expected]) {
            $collection = $this->getCollection(['search' => 'LokiCols', 'filters' => ['customer_count' => $range]]);
            $wanted = array_map(static fn (string $key): int => $ids[$key], $expected);
            self::assertEqualsCanonicalizing($wanted, array_keys($this->counts($collection)), json_encode($range));
            self::assertSame(count($wanted), $collection->getSize(), json_encode($range));
        }
    }

    public function testCountSqlOnlyAggregatesCustomersWhenTheCountIsFiltered(): void
    {
        $plain = $this->getCollection(['search' => 'LokiCols']);
        self::assertStringNotContainsString('customer_entity', (string)$plain->getSelectCountSql());
        self::assertStringContainsString('customer_entity', (string)$plain->getSelect());
        $filtered = $this->getCollection(['filters' => ['customer_count' => ['from' => '1']]]);
        self::assertStringContainsString('customer_entity', (string)$filtered->getSelectCountSql());
    }

    public function testBoundedIdsHonourCountFilterAndExclusions(): void
    {
        $ids = $this->createGroupsWithCustomers(['A' => 3, 'B' => 0, 'C' => 1]);
        $filtered = Bootstrap::getObjectManager()->create(FilteredCollection::class);
        $params = ['search' => 'LokiCols', 'filters' => ['customer_count' => ['from' => '1']]];
        self::assertEqualsCanonicalizing([$ids['A'], $ids['C']], $filtered->getIds($params, [], 100));
        self::assertSame([$ids['C']], $filtered->getIds($params, [$ids['A']], 100));
        self::assertCount(1, $filtered->getIds($params, [], 1));
    }

    public function testBoundedCountsFollowTheFilteredSetInIdOrderAndTheLimit(): void
    {
        $ids = $this->createGroupsWithCustomers(['A' => 3, 'B' => 0, 'C' => 1]);
        $collection = $this->getCollection(['search' => 'LokiCols', 'sorting' => ['field' => 'customer_count', 'direction' => 'desc']]);
        self::assertSame([$ids['A'] => 3, $ids['B'] => 0, $ids['C'] => 1], $collection->getBoundedCounts(10));
        self::assertSame([$ids['A'] => 3, $ids['B'] => 0], $collection->getBoundedCounts(2));
        $filtered = $this->getCollection(['search' => 'LokiCols', 'filters' => ['customer_count' => ['from' => '1']]]);
        self::assertSame([$ids['A'] => 3, $ids['C'] => 1], $filtered->getBoundedCounts(10));
    }

    public function testCustomerCounterCountsOnlyTheRequestedGroups(): void
    {
        $ids = $this->createGroupsWithCustomers(['A' => 3, 'B' => 0, 'C' => 1]);
        $counter = Bootstrap::getObjectManager()->create(\Loki\AdminCustomerGroup\Grid\CustomerCounter::class);
        self::assertSame([$ids['A'] => 3, $ids['C'] => 1], $counter->countByGroup([$ids['A'], $ids['B'], $ids['C']]));
        self::assertSame([$ids['C'] => 1], $counter->countByGroup([$ids['C'], $ids['C']]));
        self::assertSame([], $counter->countByGroup([]));
    }

    #[DataFixture(WebsiteFixture::class, as: 'website')]
    public function testExcludedWebsitesAreListedFilteredAndNeverDuplicateRows(): void
    {
        $second = $this->secondWebsiteId();
        $main = (int)Bootstrap::getObjectManager()->get(StoreManagerInterface::class)->getDefaultStoreView()->getWebsiteId();
        $both = $this->createGroup('LokiCols Both', [$main, $second]);
        $onlySecond = $this->createGroup('LokiCols Second', [$second]);
        $none = $this->createGroup('LokiCols None', []);

        $all = $this->getCollection(['search' => 'LokiCols']);
        $excluded = [];
        foreach ($all as $item) {
            $excluded[(int)$item->getData('customer_group_id')] = $item->getData('excluded_websites');
        }
        self::assertSame(
            [$both => implode(',', [min($main, $second), max($main, $second)]), $onlySecond => (string)$second, $none => ''],
            $excluded
        );
        self::assertSame(3, $all->getSize());

        $bySecond = $this->getCollection(['search' => 'LokiCols', 'filters' => ['excluded_websites' => (string)$second]]);
        self::assertEqualsCanonicalizing([$both, $onlySecond], array_keys($this->counts($bySecond)));
        self::assertSame(2, $bySecond->getSize());

        $byMain = $this->getCollection(['filters' => ['excluded_websites' => (string)$main]]);
        self::assertSame([$both], array_keys($this->counts($byMain)));

        $none99 = $this->getCollection(['filters' => ['excluded_websites' => '99999']]);
        self::assertSame(0, $none99->getSize());
    }

    #[DataFixture(WebsiteFixture::class, as: 'website')]
    public function testExcludedWebsiteFilterCombinesWithSearchSortAndPaging(): void
    {
        $second = $this->secondWebsiteId();
        $ids = [];
        foreach (['A', 'B', 'C', 'D'] as $suffix) {
            $ids[$suffix] = $this->createGroup('LokiCols Page ' . $suffix, [$second]);
        }
        $this->createGroup('LokiCols Page E', []);
        $collection = $this->getCollection([
            'search' => 'LokiCols Page',
            'filters' => ['excluded_websites' => (string)$second],
            'sorting' => ['field' => 'customer_group_code', 'direction' => 'desc'],
        ]);
        $collection->setPageSize(2);
        $collection->setCurPage(2);
        self::assertSame(4, $collection->getSize());
        self::assertSame([$ids['B'], $ids['A']], array_keys($this->counts($collection)));
    }

    public function testExcludedWebsiteFilterRejectsNonNumericValues(): void
    {
        $collection = $this->getCollection([]);
        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('Invalid excluded website filter.');
        $collection->addFieldToFilter('excluded_websites', ['eq' => '1 OR 1=1']);
    }

    #[DataFixture(WebsiteFixture::class, ['name' => '=Evil Website'], as: 'website')]
    public function testCsvContainsCountAndSanitisedWebsiteNames(): void
    {
        $second = $this->secondWebsiteId();
        $ids = $this->createGroupsWithCustomers(['A' => 2, 'B' => 0]);
        $this->replaceExclusions($ids['A'], [$second]);
        $export = Bootstrap::getObjectManager()->create(CsvExport::class)->export([
            'search' => 'LokiCols',
            'sorting' => ['field' => 'customer_count', 'direction' => 'desc'],
        ]);
        $directory = Bootstrap::getObjectManager()->get(Filesystem::class)->getDirectoryWrite(DirectoryList::VAR_DIR);
        $stream = $directory->openFile($export['value'], 'r');
        try {
            self::assertSame(
                ['ID', 'Group Name', 'Tax Class Name', 'Customers', 'Excluded Websites'],
                $stream->readCsv()
            );
            $rows = [];
            while (($row = $stream->readCsv()) !== false) {
                if ($row !== [null]) {
                    $rows[] = $row;
                }
            }
        } finally {
            $stream->close();
            $directory->delete($export['value']);
        }
        self::assertCount(2, $rows);
        self::assertSame((string)$ids['A'], $rows[0][0]);
        self::assertSame('2', $rows[0][3]);
        self::assertSame("'=Evil Website", $rows[0][4]);
        self::assertSame('0', $rows[1][3]);
        self::assertSame('', $rows[1][4]);
    }

    private function secondWebsiteId(): int
    {
        Bootstrap::getObjectManager()->get(StoreManagerInterface::class)->reinitStores();
        Bootstrap::getObjectManager()->get(\Magento\Store\Model\System\Store::class)->reload();
        return (int)DataFixtureStorageManager::getStorage()->get('website')->getId();
    }

    private function counts(Collection $collection): array
    {
        $counts = [];
        foreach ($collection as $item) {
            $counts[(int)$item->getData('customer_group_id')] = (int)$item->getData('customer_count');
        }
        return $counts;
    }

    private function getCollection(array $params): Collection
    {
        return Bootstrap::getObjectManager()->create(FilteredCollection::class)->get($params);
    }

    private function createGroupsWithCustomers(array $customersPerGroup): array
    {
        $ids = [];
        foreach ($customersPerGroup as $key => $customers) {
            $ids[$key] = $this->createGroup('LokiCols ' . $key, []);
            $this->createCustomers($ids[$key], $customers);
        }
        return $ids;
    }

    private function createCustomers(int $groupId, int $count): void
    {
        $connection = Bootstrap::getObjectManager()->get(ResourceConnection::class)->getConnection();
        for ($index = 0; $index < $count; $index++) {
            $connection->insert($connection->getTableName('customer_entity'), [
                'website_id' => 1,
                'email' => sprintf('lokicols-%d-%d-%s@example.com', $groupId, $index, bin2hex(random_bytes(3))),
                'group_id' => $groupId,
                'store_id' => 1,
            ]);
        }
    }

    private function createGroup(string $code, array $excludedWebsiteIds): int
    {
        $objectManager = Bootstrap::getObjectManager();
        $group = $objectManager->get(GroupInterfaceFactory::class)->create();
        $group->setCode($code);
        $group->setTaxClassId(3);
        $extension = $objectManager->get(GroupExtensionInterfaceFactory::class)->create();
        $extension->setExcludeWebsiteIds($excludedWebsiteIds);
        $group->setExtensionAttributes($extension);
        return (int)$objectManager->get(GroupRepositoryInterface::class)->save($group)->getId();
    }

    private function replaceExclusions(int $groupId, array $websiteIds): void
    {
        $repository = Bootstrap::getObjectManager()->get(GroupRepositoryInterface::class);
        $group = $repository->getById($groupId);
        $extension = $group->getExtensionAttributes();
        $extension->setExcludeWebsiteIds($websiteIds);
        $group->setExtensionAttributes($extension);
        $repository->save($group);
    }

    private function read(object $object, string $property): mixed
    {
        $class = \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection::class;

        return (new \ReflectionProperty($class, $property))->getValue($object);
    }
}
