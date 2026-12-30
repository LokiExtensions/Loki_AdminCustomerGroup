<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\MassDelete;
use Loki\AdminCustomerGroup\Grid\BulkDelete;
use Loki\AdminCustomerGroup\Grid\DeleteReport;
use Loki\AdminCustomerGroup\Grid\MassSelection;
use Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\ControllerTestCase;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class MassDeleteTest extends ControllerTestCase
{
    public function testAnInvalidFormKeyDeletesNothing(): void
    {
        $bulkDelete = $this->createMock(BulkDelete::class);
        $bulkDelete->expects(self::never())->method('execute');
        $selection = $this->createMock(MassSelection::class);
        $selection->expects(self::never())->method('getIds');

        $this->controller($bulkDelete, $selection, $this->createStub(DeleteReport::class), false)->execute();

        self::assertSame(['Invalid Form Key. Please refresh the page.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testDeletesTheSelectedGroupsAndReportsTheResult(): void
    {
        $result = ['deleted' => [4, 6], 'rejected' => [], 'moved' => 0];
        $selection = $this->createMock(MassSelection::class);
        $selection->expects(self::once())->method('getIds')->with($this->request)->willReturn([4, 6]);
        $bulkDelete = $this->createMock(BulkDelete::class);
        $bulkDelete->expects(self::once())->method('execute')->with([4, 6])->willReturn($result);
        $report = $this->createMock(DeleteReport::class);
        $report->expects(self::once())->method('addMessages')->with($this->messageManager(), $result);

        $this->controller($bulkDelete, $selection, $report)->execute();

        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testShowsTheMessageOfALocalizedFailure(): void
    {
        $selection = $this->createStub(MassSelection::class);
        $selection->method('getIds')->willThrowException(new LocalizedException(__('Select customer groups first.')));

        $this->controller($this->createStub(BulkDelete::class), $selection, $this->createStub(DeleteReport::class))
            ->execute();

        self::assertSame(['Select customer groups first.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testLogsUnexpectedFailuresAndShowsAGenericMessage(): void
    {
        $selection = $this->createStub(MassSelection::class);
        $selection->method('getIds')->willThrowException(new \RuntimeException('SQL secret'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(
            'Customer group selection failed.',
            self::callback(static fn (array $context): bool => $context['exception'] instanceof \RuntimeException)
        );

        $this->controller(
            $this->createStub(BulkDelete::class),
            $selection,
            $this->createStub(DeleteReport::class),
            true,
            $logger
        )->execute();

        self::assertSame(['The customer group selection could not be processed.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    private function controller(
        BulkDelete $bulkDelete,
        MassSelection $selection,
        DeleteReport $report,
        bool $validKey = true,
        ?LoggerInterface $logger = null
    ): MassDelete {
        return new MassDelete(
            $this->context(),
            $bulkDelete,
            $report,
            $selection,
            $this->formKey($validKey),
            $logger ?? $this->createStub(LoggerInterface::class)
        );
    }
}
