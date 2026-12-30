<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\Delete;
use Loki\AdminCustomerGroup\Grid\BulkDelete;
use Loki\AdminCustomerGroup\Grid\DeleteReport;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\ControllerTestCase;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class DeleteTest extends ControllerTestCase
{
    public function testAnInvalidFormKeyDeletesNothing(): void
    {
        $bulkDelete = $this->createMock(BulkDelete::class);
        $bulkDelete->expects(self::never())->method('execute');

        $this->controller($bulkDelete, $this->createStub(DeleteReport::class), false)->execute();

        self::assertSame(['Invalid Form Key. Please refresh the page.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testDeletesTheRequestedGroupAndReportsTheResult(): void
    {
        $this->params['id'] = '5';
        $result = ['deleted' => [5], 'rejected' => [], 'moved' => 3];
        $bulkDelete = $this->createMock(BulkDelete::class);
        $bulkDelete->expects(self::once())->method('execute')->with([5])->willReturn($result);
        $report = $this->createMock(DeleteReport::class);
        $report->expects(self::once())->method('addMessages')->with($this->messageManager(), $result);

        $this->controller($bulkDelete, $report)->execute();

        self::assertSame([['*/*/index', []]], $this->redirects);
        self::assertSame([], $this->messages['error']);
    }

    public function testShowsTheMessageOfAValidationFailure(): void
    {
        $this->params['id'] = 'abc';
        $bulkDelete = $this->createMock(BulkDelete::class);
        $bulkDelete->expects(self::never())->method('execute');

        $this->controller($bulkDelete, $this->createStub(DeleteReport::class))->execute();

        self::assertCount(1, $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testShowsTheMessageOfALocalizedFailureFromTheDeletion(): void
    {
        $this->params['id'] = '5';
        $bulkDelete = $this->createStub(BulkDelete::class);
        $bulkDelete->method('execute')->willThrowException(new LocalizedException(__('Not today.')));

        $this->controller($bulkDelete, $this->createStub(DeleteReport::class))->execute();

        self::assertSame(['Not today.'], $this->messages['error']);
    }

    public function testLogsUnexpectedFailuresAndShowsAGenericMessage(): void
    {
        $this->params['id'] = '5';
        $bulkDelete = $this->createStub(BulkDelete::class);
        $bulkDelete->method('execute')->willThrowException(new \RuntimeException('SQL secret'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(
            'Customer group deletion failed.',
            self::callback(static fn (array $context): bool => $context['exception'] instanceof \RuntimeException)
        );

        $this->controller($bulkDelete, $this->createStub(DeleteReport::class), true, $logger)->execute();

        self::assertSame(['The customer group could not be deleted.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    private function controller(
        BulkDelete $bulkDelete,
        DeleteReport $report,
        bool $validKey = true,
        ?LoggerInterface $logger = null
    ): Delete {
        return new Delete(
            $this->context(),
            $bulkDelete,
            $report,
            new SelectedIds(),
            $this->formKey($validKey),
            $logger ?? $this->createStub(LoggerInterface::class)
        );
    }
}
