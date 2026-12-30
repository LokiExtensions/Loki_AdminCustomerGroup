<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Group;

use Loki\AdminCustomerGroup\Group\DuplicateName;
use Loki\AdminCustomerGroup\Group\GroupDuplicator;
use Loki\AdminCustomerGroup\Group\GroupSaver;
use Magento\Customer\Api\Data\GroupExtensionInterface;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\State\InvalidTransitionException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

class GroupDuplicatorTest extends TestCase
{
    public function testCopiesTaxClassAndExcludedWebsitesUnderTheGeneratedName(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $copy = $this->createStub(GroupInterface::class);
        $saver->expects(self::once())->method('save')->with(null, 'Copy of Wholesale', 4, [2, 3])->willReturn($copy);

        $result = (new GroupDuplicator($this->repository(7, 'Wholesale', 4, [2, 3]), $saver, new DuplicateName()))
            ->duplicate(7);

        self::assertSame($copy, $result);
    }

    public function testRetriesWithTheNextNameWhenTheRepositoryReportsAClash(): void
    {
        $names = [];
        $saver = $this->createStub(GroupSaver::class);
        $copy = $this->createStub(GroupInterface::class);
        $saver->method('save')->willReturnCallback(
            function (?int $id, string $name) use (&$names, $copy): GroupInterface {
                $names[] = $name;
                if (count($names) < 3) {
                    throw new InvalidTransitionException(__('Customer Group already exists.'));
                }
                return $copy;
            }
        );

        (new GroupDuplicator($this->repository(7, 'Wholesale', 4, []), $saver, new DuplicateName()))->duplicate(7);

        self::assertSame(['Copy of Wholesale', 'Copy of Wholesale (2)', 'Copy of Wholesale (3)'], $names);
    }

    public function testGivesUpAfterTheBoundedNumberOfClashes(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::exactly(GroupDuplicator::MAX_NAME_CLASHES))->method('save')
            ->willThrowException(new InvalidTransitionException(__('Customer Group already exists.')));

        $this->expectException(LocalizedException::class);
        (new GroupDuplicator($this->repository(7, 'Wholesale', 4, []), $saver, new DuplicateName()))->duplicate(7);
    }

    public function testOtherFailuresAreNotRetried(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::once())->method('save')->willThrowException(new LocalizedException(__('No.')));

        $this->expectException(LocalizedException::class);
        (new GroupDuplicator($this->repository(7, 'Wholesale', 4, []), $saver, new DuplicateName()))->duplicate(7);
    }

    public function testGuestGroupIsCopiedAsANormalGroupWithoutExcludedWebsites(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::once())->method('save')->with(null, 'Copy of NOT LOGGED IN', 3, [])
            ->willReturn($this->createStub(GroupInterface::class));

        (new GroupDuplicator($this->repository(0, 'NOT LOGGED IN', 3, [9]), $saver, new DuplicateName()))
            ->duplicate(0);
    }

    public function testUnknownGroupIsReported(): void
    {
        $repository = $this->createStub(GroupRepositoryInterface::class);
        $repository->method('getById')->willThrowException(new NoSuchEntityException(__('No such group.')));

        $this->expectException(NoSuchEntityException::class);
        (new GroupDuplicator($repository, $this->createStub(GroupSaver::class), new DuplicateName()))->duplicate(99);
    }

    private function repository(int $id, string $code, int $taxClass, array $websites): GroupRepositoryInterface
    {
        $extension = $this->createStub(GroupExtensionInterface::class);
        $extension->method('getExcludeWebsiteIds')->willReturn($websites);
        $group = $this->createStub(GroupInterface::class);
        $group->method('getCode')->willReturn($code);
        $group->method('getTaxClassId')->willReturn($taxClass);
        $group->method('getExtensionAttributes')->willReturn($extension);
        $repository = $this->createStub(GroupRepositoryInterface::class);
        $repository->method('getById')->with($id)->willReturn($group);

        return $repository;
    }

    public function testGroupWithoutExtensionAttributesIsCopiedWithoutExcludedWebsites(): void
    {
        $group = $this->createStub(GroupInterface::class);
        $group->method('getCode')->willReturn('Wholesale');
        $group->method('getTaxClassId')->willReturn(4);
        $group->method('getExtensionAttributes')->willReturn(null);
        $repository = $this->createStub(GroupRepositoryInterface::class);
        $repository->method('getById')->willReturn($group);
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::once())->method('save')->with(null, 'Copy of Wholesale', 4, [])
            ->willReturn($this->createStub(GroupInterface::class));

        (new GroupDuplicator($repository, $saver, new DuplicateName()))->duplicate(7);
    }
}
