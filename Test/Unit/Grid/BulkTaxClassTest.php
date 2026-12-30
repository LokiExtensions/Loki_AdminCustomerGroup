<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\BulkTaxClass;
use Loki\AdminCustomerGroup\Grid\RequestBudget;
use Loki\AdminCustomerGroup\Group\GroupSaver;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Tax\Model\TaxClass\Source\Customer as CustomerTaxOptions;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class BulkTaxClassTest extends TestCase
{
    public function testChangesUnchangedAndFailedGroupsAreReportedSeparately(): void
    {
        $saved = [];
        $saver = $this->createStub(GroupSaver::class);
        $saver->method('save')->willReturnCallback(
            function (int $id, string $code, string $taxClass) use (&$saved) {
                if ($id === 7) {
                    throw new LocalizedException(__('Input error.'));
                }
                $saved[] = [$id, $code, $taxClass];
                return $this->createStub(GroupInterface::class);
            }
        );

        $result = $this->bulk($saver, [5 => 3, 6 => 4, 7 => 3, 0 => 3])->execute([5, 6, 7, 99, 0], '4');

        self::assertSame([[5, 'Group 5', '4'], [0, 'Group 0', '4']], $saved);
        self::assertSame([5, 0], $result['changed']);
        self::assertSame([6], $result['unchanged']);
        self::assertSame([7 => 'Input error.', 99 => 'The customer group does not exist.'], $result['failed']);
        self::assertSame('Wholesale', $result['taxClass']);
    }

    public function testUnknownTaxClassIsRejectedBeforeAnythingIsLoaded(): void
    {
        $repository = $this->createMock(GroupRepositoryInterface::class);
        $repository->expects(self::never())->method('getById');
        $bulk = new BulkTaxClass(
            $repository,
            $this->createStub(GroupSaver::class),
            $this->taxOptions(),
            new RequestBudget(),
            $this->createStub(LoggerInterface::class)
        );

        foreach (['9', 9, '', null, ['4'], '4 OR 1=1', '04'] as $invalid) {
            try {
                $bulk->execute([1], $invalid);
                self::fail('Accepted tax class ' . json_encode($invalid));
            } catch (LocalizedException $exception) {
                self::assertSame('Select a valid customer tax class.', $exception->getMessage());
            }
        }
    }

    public function testUnexpectedFailureIsLoggedAndHidden(): void
    {
        $saver = $this->createStub(GroupSaver::class);
        $saver->method('save')->willThrowException(new \RuntimeException('secret'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(
            self::isType('string'),
            self::callback(static fn (array $context): bool => $context['exception'] instanceof \RuntimeException
                && $context['id'] === 5)
        );
        $bulk = new BulkTaxClass($this->repository([5 => 3]), $saver, $this->taxOptions(), new RequestBudget(), $logger);

        $result = $bulk->execute([5], 4);

        self::assertSame([5 => 'The customer group could not be saved.'], $result['failed']);
    }

    private function bulk(GroupSaver $saver, array $taxClassByGroup): BulkTaxClass
    {
        return new BulkTaxClass(
            $this->repository($taxClassByGroup),
            $saver,
            $this->taxOptions(),
            new RequestBudget(),
            $this->createStub(LoggerInterface::class)
        );
    }

    private function repository(array $taxClassByGroup): GroupRepositoryInterface
    {
        $repository = $this->createStub(GroupRepositoryInterface::class);
        $repository->method('getById')->willReturnCallback(
            function (int $id) use ($taxClassByGroup) {
                if (!isset($taxClassByGroup[$id])) {
                    throw new NoSuchEntityException(__('Missing'));
                }
                $group = $this->createStub(GroupInterface::class);
                $group->method('getCode')->willReturn('Group ' . $id);
                $group->method('getTaxClassId')->willReturn($taxClassByGroup[$id]);
                return $group;
            }
        );

        return $repository;
    }

    private function taxOptions(): CustomerTaxOptions
    {
        $options = $this->createStub(CustomerTaxOptions::class);
        $options->method('toOptionArray')->willReturn([
            ['value' => 3, 'label' => 'Retail Customer'],
            ['value' => 4, 'label' => 'Wholesale'],
        ]);

        return $options;
    }

    public function testALabelObjectBecomesPlainTextInTheResult(): void
    {
        $options = $this->createStub(CustomerTaxOptions::class);
        $options->method('toOptionArray')->willReturn([['value' => 3, 'label' => __('Retail Customer')]]);
        $bulk = new BulkTaxClass(
            $this->repository([]),
            $this->createStub(GroupSaver::class),
            $options,
            new RequestBudget(),
            $this->createStub(LoggerInterface::class)
        );

        self::assertSame('Retail Customer', $bulk->execute([], '3')['taxClass']);
    }

    public function testAnOptionWithoutValueIsNeverSelectedByAnEmptyRequest(): void
    {
        $options = $this->createStub(CustomerTaxOptions::class);
        $options->method('toOptionArray')->willReturn([['value' => '', 'label' => '-- Please Select --']]);
        $bulk = new BulkTaxClass(
            $this->repository([]),
            $this->createStub(GroupSaver::class),
            $options,
            new RequestBudget(),
            $this->createStub(LoggerInterface::class)
        );

        $this->expectException(LocalizedException::class);
        $bulk->execute([1], '');
    }

    public function testNothingChangedLeavesTheChangedListEmpty(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::never())->method('save');

        $result = $this->bulk($saver, [6 => 4])->execute([6], '4');

        self::assertSame([], $result['changed']);
        self::assertSame([6], $result['unchanged']);
    }

    public function testGroupsBeyondTheGroupBudgetAreSkippedAndNotLoaded(): void
    {
        $ids = range(1, RequestBudget::MAX_GROUPS + 3);
        $repository = $this->createMock(GroupRepositoryInterface::class);
        $repository->expects(self::exactly(RequestBudget::MAX_GROUPS))->method('getById')
            ->willThrowException(new NoSuchEntityException(__('Missing')));
        $bulk = new BulkTaxClass(
            $repository,
            $this->createStub(GroupSaver::class),
            $this->taxOptions(),
            new RequestBudget(),
            $this->createStub(LoggerInterface::class)
        );

        $result = $bulk->execute($ids, '3');

        self::assertSame([501, 502, 503], $result['skipped']);
        self::assertCount(RequestBudget::MAX_GROUPS, $result['failed']);
    }

    public function testNothingIsSkippedWithinTheBudget(): void
    {
        self::assertSame([], $this->bulk($this->createStub(GroupSaver::class), [6 => 4])->execute([6], '4')['skipped']);
    }
}
