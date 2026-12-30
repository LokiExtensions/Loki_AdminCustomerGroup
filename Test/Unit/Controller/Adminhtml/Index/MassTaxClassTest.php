<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\MassTaxClass;
use Loki\AdminCustomerGroup\Grid\BulkTaxClass;
use Loki\AdminCustomerGroup\Grid\MassSelection;
use Loki\AdminCustomerGroup\Grid\TaxClassReport;
use Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\ControllerTestCase;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class MassTaxClassTest extends ControllerTestCase
{
    public function testAnInvalidFormKeyChangesNothing(): void
    {
        $bulk = $this->createMock(BulkTaxClass::class);
        $bulk->expects(self::never())->method('execute');

        $this->controller($bulk, $this->createStub(MassSelection::class), $this->createStub(TaxClassReport::class), false)
            ->execute();

        self::assertSame(['Invalid Form Key. Please refresh the page.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testChangesTheTaxClassOfTheSelectionAndReportsTheResult(): void
    {
        $this->params['tax_class_id'] = '3';
        $result = ['changed' => [4], 'unchanged' => [], 'failed' => [], 'taxClass' => 'Retail'];
        $selection = $this->createStub(MassSelection::class);
        $selection->method('getIds')->with($this->request)->willReturn([4]);
        $bulk = $this->createMock(BulkTaxClass::class);
        $bulk->expects(self::once())->method('execute')->with([4], '3')->willReturn($result);
        $report = $this->createMock(TaxClassReport::class);
        $report->expects(self::once())->method('addMessages')->with($this->messageManager(), $result);

        $this->controller($bulk, $selection, $report)->execute();

        self::assertSame([['*/*/index', []]], $this->redirects);
        self::assertSame([], $this->messages['error']);
    }

    public function testShowsTheMessageOfALocalizedFailure(): void
    {
        $bulk = $this->createStub(BulkTaxClass::class);
        $bulk->method('execute')->willThrowException(new LocalizedException(__('Select a tax class.')));
        $selection = $this->createStub(MassSelection::class);
        $selection->method('getIds')->willReturn([4]);

        $this->controller($bulk, $selection, $this->createStub(TaxClassReport::class))->execute();

        self::assertSame(['Select a tax class.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testLogsUnexpectedFailuresAndShowsAGenericMessage(): void
    {
        $bulk = $this->createStub(BulkTaxClass::class);
        $bulk->method('execute')->willThrowException(new \RuntimeException('SQL secret'));
        $selection = $this->createStub(MassSelection::class);
        $selection->method('getIds')->willReturn([4]);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(
            'Customer group tax class change failed.',
            self::callback(static fn (array $context): bool => $context['exception'] instanceof \RuntimeException)
        );

        $this->controller($bulk, $selection, $this->createStub(TaxClassReport::class), true, $logger)->execute();

        self::assertSame(['The customer group selection could not be processed.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    private function controller(
        BulkTaxClass $bulk,
        MassSelection $selection,
        TaxClassReport $report,
        bool $validKey = true,
        ?LoggerInterface $logger = null
    ): MassTaxClass {
        return new MassTaxClass(
            $this->context(),
            $bulk,
            $report,
            $selection,
            $this->formKey($validKey),
            $logger ?? $this->createStub(LoggerInterface::class)
        );
    }
}
