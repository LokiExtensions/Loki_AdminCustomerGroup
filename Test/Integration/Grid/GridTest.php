<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Loki\AdminComponents\UiComponent\ListingLoader;
use Loki\AdminCustomerGroup\Grid\BulkDelete;
use Loki\AdminCustomerGroup\Grid\CsvExport;
use Loki\AdminCustomerGroup\Grid\FilteredCollection;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\View\Element\UiComponent\DataProvider\CollectionFactory;
use Magento\Framework\Filesystem;
use Magento\Tax\Api\Data\TaxClassInterfaceFactory;
use Magento\Tax\Api\TaxClassRepositoryInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class GridTest extends TestCase
{
    protected function tearDown(): void
    {
        Bootstrap::getObjectManager()->removeSharedInstance(ListingLoader::class);
        Bootstrap::getObjectManager()->removeSharedInstance(FilteredCollection::class);
        parent::tearDown();
    }

    public function testModuleListingRegistrationKeepsTheNativeListingDataSource(): void
    {
        $factory = Bootstrap::getObjectManager()->get(CollectionFactory::class);
        foreach (['customer_group_listing_data_source', 'loki_customer_group_listing_data_source'] as $handle) {
            self::assertInstanceOf(
                \Magento\Customer\Model\ResourceModel\Group\Grid\Collection::class,
                $factory->getReport($handle)
            );
        }
    }

    public function testKeywordMatchesGroupOrTaxNameAndCombinesWithFilters(): void
    {
        $taxId = $this->createTaxClass('LokiGrid Needle Tax');
        $otherTaxId = $this->createTaxClass('LokiGrid Other Tax');
        $groupMatch = $this->createGroup('LokiGrid Needle Group', $otherTaxId);
        $taxMatch = $this->createGroup('LokiGrid Other Group', $taxId);
        $this->createGroup('LokiGrid Unmatched', $otherTaxId);
        $collection = $this->getCollection([
            'search' => 'Needle',
            'filters' => ['customer_group_code' => 'LokiGrid']
        ]);
        self::assertEqualsCanonicalizing([$groupMatch, $taxMatch], $collection->getAllIds());
        $filtered = $this->getCollection([
            'search' => 'Needle',
            'filters' => ['customer_group_code' => 'LokiGrid', 'tax_class_id' => (string)$taxId]
        ]);
        self::assertSame([$taxMatch], array_map('intval', $filtered->getAllIds()));
    }

    public function testExportIncludesEveryFilteredRowInSortOrderAndFixedSafeColumns(): void
    {
        $taxId = $this->createTaxClass('=LokiGrid "Tax", class');
        for ($index = 0; $index < 205; $index++) {
            $this->createGroup(sprintf('=LokiGrid %03d, "Group"', $index), $taxId);
        }
        $export = Bootstrap::getObjectManager()->create(CsvExport::class)->export([
            'search' => 'LokiGrid',
            'filters' => ['tax_class_id' => (string)$taxId],
            'sorting' => ['field' => 'customer_group_code', 'direction' => 'desc'],
            'paging' => ['pageSize' => 20, 'current' => 3],
            'selected' => [0]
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
            self::assertCount(205, $rows);
            self::assertSame("'=LokiGrid 204, \"Group\"", $rows[0][1]);
            self::assertSame("'=LokiGrid 000, \"Group\"", $rows[204][1]);
            self::assertSame("'=LokiGrid \"Tax\", class", $rows[0][2]);
            self::assertCount(5, $rows[0]);
        } finally {
            $stream->close();
            $directory->delete($export['value']);
        }
    }

    public function testExportSortedByTiedTaxClassListsEachGroupExactlyOnce(): void
    {
        $taxId = $this->createTaxClass('LokiGrid Tied Tax');
        $expected = [];
        for ($index = 0; $index < 450; $index++) {
            $expected[] = $this->createGroup(sprintf('LokiGrid Tie %03d', $index), $taxId);
        }
        $export = Bootstrap::getObjectManager()->create(CsvExport::class)->export([
            'search' => 'LokiGrid Tie',
            'sorting' => ['field' => 'tax_class_id', 'direction' => 'asc']
        ]);
        $directory = Bootstrap::getObjectManager()->get(Filesystem::class)->getDirectoryWrite(DirectoryList::VAR_DIR);
        $stream = $directory->openFile($export['value'], 'r');
        try {
            $stream->readCsv();
            $ids = [];
            while (($row = $stream->readCsv()) !== false) {
                if ($row !== [null]) {
                    $ids[] = (int)$row[0];
                }
            }
            self::assertSame($expected, $ids);
        } finally {
            $stream->close();
            $directory->delete($export['value']);
        }
    }

    public function testIdRetrievalIsBoundedAndHonoursExclusions(): void
    {
        $taxId = $this->createTaxClass('LokiGrid Bounded Tax');
        $ids = [];
        for ($index = 0; $index < 5; $index++) {
            $ids[] = $this->createGroup('LokiGrid Bounded ' . $index, $taxId);
        }
        $filtered = Bootstrap::getObjectManager()->create(FilteredCollection::class);
        $params = ['search' => 'LokiGrid Bounded'];
        self::assertCount(3, $filtered->getIds($params, [], 3));
        $remaining = array_map('intval', $filtered->getIds($params, [$ids[0], $ids[1]], 100));
        self::assertEqualsCanonicalizing(array_slice($ids, 2), $remaining);
    }

    #[Config('customer/create_account/default_group', '1')]
    public function testDeletionPreservesCoreProtectedGroupsAndContinues(): void
    {
        $taxId = $this->createTaxClass('LokiGrid Delete Tax');
        $id = $this->createGroup('LokiGrid Delete Group', $taxId);
        $result = Bootstrap::getObjectManager()->create(BulkDelete::class)->execute([0, 1, $id, 4294967295]);
        self::assertSame([$id], $result['deleted']);
        self::assertArrayHasKey(0, $result['rejected']);
        self::assertArrayHasKey(1, $result['rejected']);
        self::assertArrayHasKey(4294967295, $result['rejected']);
        self::assertSame(0, (int)Bootstrap::getObjectManager()->get(GroupRepositoryInterface::class)->getById(0)->getId());
    }

    private function getCollection(array $params): \Magento\Customer\Model\ResourceModel\Group\Grid\Collection
    {
        return Bootstrap::getObjectManager()->create(FilteredCollection::class)->get($params);
    }

    private function createTaxClass(string $name): int
    {
        $objectManager = Bootstrap::getObjectManager();
        $taxClass = $objectManager->get(TaxClassInterfaceFactory::class)->create();
        $taxClass->setClassName($name);
        $taxClass->setClassType('CUSTOMER');
        return (int)$objectManager->get(TaxClassRepositoryInterface::class)->save($taxClass);
    }

    private function createGroup(string $code, int $taxClassId): int
    {
        $objectManager = Bootstrap::getObjectManager();
        $group = $objectManager->get(GroupInterfaceFactory::class)->create();
        $group->setCode($code);
        $group->setTaxClassId($taxClassId);
        return (int)$objectManager->get(GroupRepositoryInterface::class)->save($group)->getId();
    }
}
