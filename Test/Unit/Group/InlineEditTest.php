<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Group;

use Loki\AdminCustomerGroup\Group\GroupSaver;
use Loki\AdminCustomerGroup\Group\InlineEdit;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class InlineEditTest extends TestCase
{
    public function testSavesChangedGroupsThroughTheSharedSaver(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::once())->method('save')->with(5, 'Renamed', self::identicalTo('3'));

        $result = $this->edit($saver)->execute([5 => ['code' => 'Renamed', 'tax_class_id' => null]]);

        self::assertSame(['messages' => [], 'error' => false], $result);
    }

    public function testMissingFieldsKeepTheCurrentValues(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::once())->method('save')->with(5, 'Wholesale', '4');

        $this->edit($saver)->execute([5 => ['code' => null, 'tax_class_id' => '4']]);
    }

    public function testUnchangedValuesAreNotSaved(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::never())->method('save');

        $result = $this->edit($saver)->execute([5 => ['code' => 'Wholesale', 'tax_class_id' => '3']]);

        self::assertFalse($result['error']);
    }

    public function testGuestGroupNameCannotChangeButItsTaxClassCan(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::once())->method('save')->with(0, 'NOT LOGGED IN', '4');

        $result = $this->edit($saver)->execute([
            0 => ['code' => 'Visitors', 'tax_class_id' => '3'],
        ]);
        self::assertSame(
            ['[ID: 0] The name of the NOT LOGGED IN group cannot be changed.'],
            $result['messages']
        );
        self::assertTrue($result['error']);

        $result = $this->edit($saver)->execute([0 => ['code' => 'NOT LOGGED IN', 'tax_class_id' => '4']]);
        self::assertFalse($result['error']);
    }

    public function testFailuresAreReportedPerGroupAndOthersStillSaved(): void
    {
        $saved = [];
        $saver = $this->createStub(GroupSaver::class);
        $saver->method('save')->willReturnCallback(
            function (int $id) use (&$saved) {
                if ($id === 6) {
                    throw new LocalizedException(__('Customer Group already exists.'));
                }
                $saved[] = $id;
                return $this->createStub(GroupInterface::class);
            }
        );

        $result = $this->edit($saver)->execute([
            6 => ['code' => 'Taken', 'tax_class_id' => null],
            5 => ['code' => 'Free', 'tax_class_id' => null],
        ]);

        self::assertSame([5], $saved);
        self::assertSame(['[ID: 6] Customer Group already exists.'], $result['messages']);
        self::assertTrue($result['error']);
    }

    public function testUnknownGroupAndUnexpectedFailureAreReportedWithoutDetails(): void
    {
        $repository = $this->createStub(GroupRepositoryInterface::class);
        $repository->method('getById')->willReturnCallback(function (int $id) {
            if ($id === 9) {
                throw new NoSuchEntityException(__('Private detail'));
            }
            throw new \RuntimeException('database secrets');
        });
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(
            self::isType('string'),
            self::callback(static fn (array $context): bool => $context['exception'] instanceof \RuntimeException
                && $context['id'] === 8)
        );

        $result = (new InlineEdit($repository, $this->createStub(GroupSaver::class), $logger))->execute([
            9 => ['code' => 'x', 'tax_class_id' => null],
            8 => ['code' => 'y', 'tax_class_id' => null],
        ]);

        self::assertSame([
            '[ID: 9] The customer group does not exist.',
            '[ID: 8] The customer group could not be saved.',
        ], $result['messages']);
    }

    private function edit(GroupSaver $saver): InlineEdit
    {
        $repository = $this->createStub(GroupRepositoryInterface::class);
        $repository->method('getById')->willReturnCallback(function (int $id) {
            $group = $this->createStub(GroupInterface::class);
            $group->method('getCode')->willReturn($id === 0 ? 'NOT LOGGED IN' : 'Wholesale');
            $group->method('getTaxClassId')->willReturn(3);
            return $group;
        });

        return new InlineEdit($repository, $saver, $this->createStub(LoggerInterface::class));
    }

    public function testAChangeThatKeepsEverythingAsItIsSavesNothing(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::never())->method('save');

        $result = $this->edit($saver)->execute([5 => ['code' => null, 'tax_class_id' => null]]);

        self::assertSame(['messages' => [], 'error' => false], $result);
    }

    public function testThePaddedNameOfTheGuestGroupIsNotACompleteRename(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::once())->method('save')->with(0, 'NOT LOGGED IN ', '3');

        $result = $this->edit($saver)->execute([0 => ['code' => 'NOT LOGGED IN ', 'tax_class_id' => null]]);

        self::assertFalse($result['error']);
    }
}
