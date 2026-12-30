<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Group;

use Loki\AdminCustomerGroup\Group\DuplicateName;
use Loki\AdminCustomerGroup\Group\GroupDuplicator;
use Loki\AdminCustomerGroup\Group\GroupSaver;
use Loki\AdminCustomerGroup\Test\Unit\Support\GroupExtensionDouble;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Customer\Model\ResourceModel\Group\Collection;
use Magento\Customer\Model\ResourceModel\Group\CollectionFactory;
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

        $result = ($this->duplicator($this->repository(7, 'Wholesale', 4, [2, 3]), $saver))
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

        ($this->duplicator($this->repository(7, 'Wholesale', 4, []), $saver))->duplicate(7);

        self::assertSame(['Copy of Wholesale', 'Copy of Wholesale (2)', 'Copy of Wholesale (3)'], $names);
    }

    public function testGivesUpAfterTheBoundedNumberOfRaceRetries(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::exactly(GroupDuplicator::MAX_RACE_RETRIES))->method('save')
            ->willThrowException(new InvalidTransitionException(__('Customer Group already exists.')));

        $this->expectException(LocalizedException::class);
        ($this->duplicator($this->repository(7, 'Wholesale', 4, []), $saver))->duplicate(7);
    }

    public function testOtherFailuresAreNotRetried(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::once())->method('save')->willThrowException(new LocalizedException(__('No.')));

        $this->expectException(LocalizedException::class);
        ($this->duplicator($this->repository(7, 'Wholesale', 4, []), $saver))->duplicate(7);
    }

    public function testGuestGroupIsCopiedAsANormalGroupWithoutExcludedWebsites(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::once())->method('save')->with(null, 'Copy of NOT LOGGED IN', 3, [])
            ->willReturn($this->createStub(GroupInterface::class));

        ($this->duplicator($this->repository(0, 'NOT LOGGED IN', 3, [9]), $saver))
            ->duplicate(0);
    }

    public function testUnknownGroupIsReported(): void
    {
        $repository = $this->createStub(GroupRepositoryInterface::class);
        $repository->method('getById')->willThrowException(new NoSuchEntityException(__('No such group.')));

        $this->expectException(NoSuchEntityException::class);
        ($this->duplicator($repository, $this->createStub(GroupSaver::class)))->duplicate(99);
    }

    public function testExistingCopiesAreReadOnceSoTheNextFreeNameIsTriedFirst(): void
    {
        $existing = ['Copy of Wholesale'];
        for ($number = 2; $number <= 12; $number++) {
            $existing[] = 'Copy of Wholesale (' . $number . ')';
        }
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::once())->method('save')->with(null, 'Copy of Wholesale (13)', 4, [])
            ->willReturn($this->createStub(GroupInterface::class));

        $this->duplicator($this->repository(7, 'Wholesale', 4, []), $saver, $existing)->duplicate(7);
    }

    public function testTheLookupIsOneBoundedQueryOnTheCandidateNames(): void
    {
        $collection = $this->createMock(Collection::class);
        $collection->expects(self::once())->method('addFieldToFilter')
            ->with('customer_group_code', ['in' => (new DuplicateName())->candidates('Wholesale')])->willReturnSelf();
        $collection->expects(self::once())->method('setPageSize')->with(DuplicateName::MAX_ATTEMPTS)->willReturnSelf();
        $collection->expects(self::once())->method('getColumnValues')->with('customer_group_code')->willReturn([]);
        $factory = $this->createMock(CollectionFactory::class);
        $factory->expects(self::once())->method('create')->willReturn($collection);
        $saver = $this->createStub(GroupSaver::class);
        $saver->method('save')->willReturn($this->createStub(GroupInterface::class));

        (new GroupDuplicator($this->repository(7, 'Wholesale', 4, []), $saver, new DuplicateName(), $factory))
            ->duplicate(7);
    }

    public function testAllCandidateNamesTakenReportsThatNoUniqueNameWasFound(): void
    {
        $saver = $this->createMock(GroupSaver::class);
        $saver->expects(self::never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->duplicator(
            $this->repository(7, 'Wholesale', 4, []),
            $saver,
            (new DuplicateName())->candidates('Wholesale')
        )->duplicate(7);
    }

    public function testARaceOnTheNameRetriesWithTheNextOne(): void
    {
        $names = [];
        $saver = $this->createStub(GroupSaver::class);
        $saver->method('save')->willReturnCallback(
            function (?int $id, string $name) use (&$names): GroupInterface {
                $names[] = $name;
                if (count($names) === 1) {
                    throw new InvalidTransitionException(__('Customer Group already exists.'));
                }
                return $this->createStub(GroupInterface::class);
            }
        );

        $this->duplicator($this->repository(7, 'Wholesale', 4, []), $saver, ['Copy of Wholesale'])->duplicate(7);

        self::assertSame(['Copy of Wholesale (2)', 'Copy of Wholesale (3)'], $names);
    }

    /**
     * @param string[] $existing names the lookup finds
     */
    private function duplicator(
        GroupRepositoryInterface $repository,
        GroupSaver $saver,
        array $existing = []
    ): GroupDuplicator {
        $collection = $this->createStub(Collection::class);
        $collection->method('addFieldToFilter')->willReturnSelf();
        $collection->method('setPageSize')->willReturnSelf();
        $collection->method('getColumnValues')->willReturn($existing);
        $factory = $this->createStub(CollectionFactory::class);
        $factory->method('create')->willReturn($collection);

        return new GroupDuplicator($repository, $saver, new DuplicateName(), $factory);
    }

    private function repository(int $id, string $code, int $taxClass, array $websites): GroupRepositoryInterface
    {
        $extension = GroupExtensionDouble::create($websites);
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

        ($this->duplicator($repository, $saver))->duplicate(7);
    }
}
