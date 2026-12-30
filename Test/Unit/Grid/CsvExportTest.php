<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Form\WebsiteOptions;
use Loki\AdminCustomerGroup\Grid\Collection;
use Loki\AdminCustomerGroup\Grid\CsvCell;
use Loki\AdminCustomerGroup\Grid\CsvExport;
use Loki\AdminCustomerGroup\Grid\FilteredCollection;
use Loki\AdminCustomerGroup\Grid\WebsiteLabels;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\DataObject;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Filesystem\File\WriteInterface as FileWriteInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CsvExportTest extends TestCase
{
    private WriteInterface&MockObject $directory;
    private FileWriteInterface&MockObject $stream;
    private Collection&MockObject $collection;
    /** @var array<int, array<int, string>> */
    private array $rows = [];

    protected function setUp(): void
    {
        $this->rows = [];
        $this->stream = $this->createMock(FileWriteInterface::class);
        $this->stream->method('writeCsv')->willReturnCallback(function (array $row): int {
            $this->rows[] = $row;
            return 1;
        });
        $this->directory = $this->createMock(WriteInterface::class);
        $this->collection = $this->createMock(Collection::class);
    }

    public function testWritesTheHeaderAndOneSanitizedRowPerGroupInIdOrder(): void
    {
        $this->collection->method('getLastPageNumber')->willReturn(1);
        $this->collection->method('getIterator')->willReturn(new \ArrayIterator([
            new DataObject([
                'id' => 3,
                'customer_group_code' => '=HYPERLINK("x")',
                'class_name' => 'Retail Customer',
                'customer_count' => '12',
                'excluded_websites' => '1,2',
            ]),
            new DataObject(['id' => 4, 'customer_group_code' => 'VIP', 'class_name' => null, 'customer_count' => null]),
        ]));
        $this->collection->expects(self::once())->method('addOrder')->with('main_table.customer_group_id', 'ASC');
        $this->collection->expects(self::once())->method('setPageSize')->with(200);
        $this->directory->expects(self::once())->method('create')->with('export');
        $this->stream->expects(self::once())->method('lock');
        $this->stream->expects(self::once())->method('unlock');
        $this->stream->expects(self::once())->method('close');
        $this->directory->expects(self::never())->method('delete');

        $result = $this->export()->export(['search' => 'x']);

        self::assertSame(
            [
                ['ID', 'Group Name', 'Tax Class Name', 'Customers', 'Excluded Websites'],
                ['3', "'=HYPERLINK(\"x\")", 'Retail Customer', '12', 'Main, Wholesale'],
                ['4', 'VIP', '', '0', ''],
            ],
            $this->rows
        );
        self::assertSame('filename', $result['type']);
        self::assertTrue($result['rm']);
        self::assertMatchesRegularExpression('#^export/customer-groups-[0-9a-f]{32}\.csv$#', $result['value']);
    }

    public function testReadsEveryPageAfterClearingTheItemsOfThePreviousOne(): void
    {
        $this->collection->method('getLastPageNumber')->willReturn(3);
        $this->collection->method('getIterator')->willReturn(new \ArrayIterator([]));
        $pages = [];
        $this->collection->expects(self::exactly(3))->method('clear');
        $this->collection->expects(self::exactly(3))->method('setCurPage')
            ->willReturnCallback(function (int $page) use (&$pages) {
                $pages[] = $page;
                return $this->collection;
            });

        $this->export()->export([]);

        self::assertSame([1, 2, 3], $pages);
        self::assertCount(1, $this->rows);
    }

    public function testNoPagesStillProducesTheHeader(): void
    {
        $this->collection->method('getLastPageNumber')->willReturn(0);
        $this->collection->expects(self::never())->method('setCurPage');

        $this->export()->export([]);

        self::assertCount(1, $this->rows);
    }

    public function testAFailureClosesAndRemovesThePartialFileAndRethrows(): void
    {
        $this->collection->method('getLastPageNumber')->willReturn(1);
        $this->collection->method('getIterator')->willThrowException(new \RuntimeException('database gone'));
        $this->stream->expects(self::once())->method('close');
        $this->stream->expects(self::never())->method('unlock');
        $this->directory->expects(self::once())->method('delete')
            ->with(self::matchesRegularExpression('#^export/customer-groups-[0-9a-f]{32}\.csv$#'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('database gone');
        $this->export()->export([]);
    }

    public function testEveryExportUsesAnUnguessableFilename(): void
    {
        $this->collection->method('getLastPageNumber')->willReturn(0);

        $first = $this->export()->export([])['value'];
        $second = $this->export()->export([])['value'];

        self::assertNotSame($first, $second);
    }

    private function export(): CsvExport
    {
        $filtered = $this->createMock(FilteredCollection::class);
        $filtered->method('get')->willReturn($this->collection);
        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->with(DirectoryList::VAR_DIR)->willReturn($this->directory);
        $this->directory->method('openFile')->with(
            self::matchesRegularExpression('#^export/customer-groups-[0-9a-f]{32}\.csv$#'),
            'w+'
        )->willReturn($this->stream);
        $options = $this->createStub(WebsiteOptions::class);
        $options->method('toOptionArray')->willReturn([
            ['value' => 1, 'label' => 'Main'],
            ['value' => 2, 'label' => 'Wholesale'],
        ]);

        return new CsvExport($filtered, $filesystem, new CsvCell(), new WebsiteLabels($options));
    }
}
