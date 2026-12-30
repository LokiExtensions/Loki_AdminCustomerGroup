<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\Duplicate;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Loki\AdminCustomerGroup\Group\GroupDuplicator;
use Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\ControllerTestCase;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class DuplicateTest extends ControllerTestCase
{
    public function testAnInvalidFormKeyDuplicatesNothing(): void
    {
        $duplicator = $this->createMock(GroupDuplicator::class);
        $duplicator->expects(self::never())->method('duplicate');

        $this->controller($duplicator, false)->execute();

        self::assertSame(['Invalid Form Key. Please refresh the page.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testReportsTheCopyAndReturnsToTheGrid(): void
    {
        $this->params['id'] = '7';
        $duplicator = $this->createMock(GroupDuplicator::class);
        $duplicator->expects(self::once())->method('duplicate')->with(7)->willReturn($this->copy());

        $this->controller($duplicator)->execute();

        self::assertSame(['Customer group "Copy of Wholesale" (ID 12) was created as a copy.'], $this->messages['success']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testOpensTheCopyWhenAskedTo(): void
    {
        $this->params = ['id' => '0', 'open' => '1'];
        $duplicator = $this->createMock(GroupDuplicator::class);
        $duplicator->expects(self::once())->method('duplicate')->with(0)->willReturn($this->copy());

        $this->controller($duplicator)->execute();

        self::assertSame([['*/*/edit', ['id' => 12]]], $this->redirects);
    }

    public function testOnlyTheExactOpenFlagOpensTheCopy(): void
    {
        $this->params = ['id' => '7', 'open' => 'true'];
        $duplicator = $this->createStub(GroupDuplicator::class);
        $duplicator->method('duplicate')->willReturn($this->copy());

        $this->controller($duplicator)->execute();

        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testRejectsAMalformedIdentifierBeforeDuplicating(): void
    {
        $this->params['id'] = '7; DROP';
        $duplicator = $this->createMock(GroupDuplicator::class);
        $duplicator->expects(self::never())->method('duplicate');

        $this->controller($duplicator)->execute();

        self::assertSame(['Invalid customer group identifier.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testShowsTheMessageOfALocalizedFailure(): void
    {
        $this->params['id'] = '7';
        $duplicator = $this->createStub(GroupDuplicator::class);
        $duplicator->method('duplicate')->willThrowException(new LocalizedException(__('No free name.')));

        $this->controller($duplicator)->execute();

        self::assertSame(['No free name.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testLogsUnexpectedFailuresAndShowsAGenericMessage(): void
    {
        $this->params['id'] = '7';
        $duplicator = $this->createStub(GroupDuplicator::class);
        $duplicator->method('duplicate')->willThrowException(new \RuntimeException('SQL secret'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(
            'Customer group duplication failed.',
            self::callback(static fn (array $context): bool => $context['exception'] instanceof \RuntimeException)
        );

        $this->controller($duplicator, true, $logger)->execute();

        self::assertSame(['The customer group could not be duplicated.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    private function copy(): GroupInterface
    {
        $copy = $this->createStub(GroupInterface::class);
        $copy->method('getCode')->willReturn('Copy of Wholesale');
        $copy->method('getId')->willReturn(12);

        return $copy;
    }

    private function controller(GroupDuplicator $duplicator, bool $validKey = true, ?LoggerInterface $logger = null): Duplicate
    {
        return new Duplicate(
            $this->context(),
            $duplicator,
            new SelectedIds(),
            $this->formKey($validKey),
            $logger ?? $this->createStub(LoggerInterface::class)
        );
    }
}
