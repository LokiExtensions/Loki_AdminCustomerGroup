<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\Export;
use Loki\AdminCustomerGroup\Grid\CsvExport;
use Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\ControllerTestCase;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class ExportTest extends ControllerTestCase
{
    public function testAnInvalidFormKeyExportsNothing(): void
    {
        $export = $this->createMock(CsvExport::class);
        $export->expects(self::never())->method('export');
        $files = $this->createMock(FileFactory::class);
        $files->expects(self::never())->method('create');

        $this->controller($export, $files, false)->execute();

        self::assertSame(['Invalid Form Key. Please refresh the page.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testSendsTheExportedFileAsCsvDownload(): void
    {
        $this->params = ['search' => 'vip'];
        $content = ['type' => 'filename', 'value' => 'export/x.csv', 'rm' => true];
        $response = $this->createStub(ResponseInterface::class);
        $export = $this->createMock(CsvExport::class);
        $export->expects(self::once())->method('export')->with(['search' => 'vip'])->willReturn($content);
        $files = $this->createMock(FileFactory::class);
        $files->expects(self::once())->method('create')
            ->with('customer-groups.csv', $content, DirectoryList::VAR_DIR, 'text/csv')
            ->willReturn($response);

        self::assertSame($response, $this->controller($export, $files)->execute());
        self::assertSame([], $this->redirects);
    }

    public function testShowsTheMessageOfALocalizedFailure(): void
    {
        $export = $this->createStub(CsvExport::class);
        $export->method('export')->willThrowException(new LocalizedException(__('Invalid filters.')));

        $this->controller($export, $this->createStub(FileFactory::class))->execute();

        self::assertSame(['Invalid filters.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testLogsUnexpectedFailuresAndShowsAGenericMessage(): void
    {
        $export = $this->createStub(CsvExport::class);
        $export->method('export')->willThrowException(new \RuntimeException('disk secret'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(
            'Customer group CSV export failed.',
            self::callback(static fn (array $context): bool => $context['exception'] instanceof \RuntimeException)
        );

        $this->controller($export, $this->createStub(FileFactory::class), true, $logger)->execute();

        self::assertSame(['The customer groups could not be exported.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    private function controller(CsvExport $export, FileFactory $files, bool $validKey = true, ?LoggerInterface $logger = null): Export
    {
        return new Export(
            $this->context(),
            $export,
            $files,
            $this->formKey($validKey),
            $logger ?? $this->createStub(LoggerInterface::class)
        );
    }
}
