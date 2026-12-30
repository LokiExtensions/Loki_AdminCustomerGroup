<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;

class CsvExport
{
    public function __construct(
        private readonly FilteredCollection $filteredCollection,
        private readonly Filesystem $filesystem,
        private readonly CsvCell $csvCell,
        private readonly WebsiteLabels $websiteLabels
    ) {
    }

    public function export(array $params): array
    {
        $collection = $this->filteredCollection->get($params);
        $directory = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
        $directory->create('export');
        $filename = 'export/customer-groups-' . bin2hex(random_bytes(16)) . '.csv';
        $stream = $directory->openFile($filename, 'w+');
        try {
            $stream->lock();
            $stream->writeCsv(['ID', 'Group Name', 'Tax Class Name', 'Customers', 'Excluded Websites']);
            $collection->addOrder('main_table.customer_group_id', 'ASC');
            $collection->setPageSize(200);
            $lastPage = $collection->getLastPageNumber();
            for ($page = 1; $page <= $lastPage; $page++) {
                $collection->clear();
                $collection->setCurPage($page);
                foreach ($collection as $group) {
                    $stream->writeCsv([
                        (string)$group->getId(),
                        $this->csvCell->sanitize((string)$group->getData('customer_group_code')),
                        $this->csvCell->sanitize((string)$group->getData('class_name')),
                        (string)(int)$group->getData('customer_count'),
                        $this->csvCell->sanitize(
                            $this->websiteLabels->format((string)$group->getData('excluded_websites'))
                        )
                    ]);
                }
            }
        } catch (\Throwable $exception) {
            $stream->close();
            $directory->delete($filename);
            throw $exception;
        }
        $stream->unlock();
        $stream->close();
        return ['type' => 'filename', 'value' => $filename, 'rm' => true];
    }
}
