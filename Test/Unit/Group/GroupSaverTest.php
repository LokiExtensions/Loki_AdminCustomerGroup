<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Group;

use Loki\AdminCustomerGroup\Form\WebsiteOptions;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Loki\AdminCustomerGroup\Group\GroupSaver;
use Loki\AdminCustomerGroup\Test\Unit\Support\GroupExtensionDouble;
use Magento\Customer\Api\Data\GroupExtensionInterfaceFactory;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Customer\Model\GroupManagement;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class GroupSaverTest extends TestCase
{
    private GroupRepositoryInterface&MockObject $repository;
    private GroupInterfaceFactory&MockObject $groupFactory;
    private GroupExtensionInterfaceFactory&MockObject $extensionFactory;
    private WebsiteOptions&MockObject $websiteOptions;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(GroupRepositoryInterface::class);
        $this->groupFactory = $this->createMock(GroupInterfaceFactory::class);
        $this->extensionFactory = $this->createMock(GroupExtensionInterfaceFactory::class);
        $this->websiteOptions = $this->createMock(WebsiteOptions::class);
        $this->websiteOptions->method('toOptionArray')->willReturn([
            ['value' => 1, 'label' => 'Main'],
            ['value' => 2, 'label' => 'Wholesale'],
        ]);
    }

    public function testCreatesANewGroupFromTheFactoryAndReturnsTheSavedGroup(): void
    {
        $group = $this->createMock(GroupInterface::class);
        $saved = $this->createStub(GroupInterface::class);
        $this->groupFactory->expects(self::once())->method('create')->willReturn($group);
        $this->repository->expects(self::never())->method('getById');
        $group->expects(self::once())->method('setCode')->with('Retail');
        $group->expects(self::once())->method('setTaxClassId')->with(3);
        $group->expects(self::never())->method('setExtensionAttributes');
        $this->repository->expects(self::once())->method('save')->with($group)->willReturn($saved);

        self::assertSame($saved, $this->saver()->save(null, 'Retail', 3));
    }

    public function testUpdatesTheLoadedGroup(): void
    {
        $group = $this->createMock(GroupInterface::class);
        $this->repository->expects(self::once())->method('getById')->with(5)->willReturn($group);
        $this->groupFactory->expects(self::never())->method('create');
        $group->expects(self::once())->method('setCode')->with('VIP');
        $group->expects(self::once())->method('setTaxClassId')->with(7);
        $this->repository->method('save')->willReturnArgument(0);

        self::assertSame($group, $this->saver()->save(5, 'VIP', '7'));
    }

    public function testNameOfTheGuestGroupIsNeverChanged(): void
    {
        $group = $this->createMock(GroupInterface::class);
        $group->method('getCode')->willReturn('NOT LOGGED IN');
        $this->repository->method('getById')->with(0)->willReturn($group);
        $group->expects(self::once())->method('setCode')->with('NOT LOGGED IN');
        $group->expects(self::once())->method('setTaxClassId')->with(3);
        $this->repository->method('save')->willReturnArgument(0);

        $this->saver()->save(0, 'Hacked', 3);
    }

    public function testTheNameIsTrimmedOfWhitespaceAndNullBytes(): void
    {
        $group = $this->createMock(GroupInterface::class);
        $this->groupFactory->method('create')->willReturn($group);
        $group->expects(self::once())->method('setCode')->with("a b\x00c");
        $this->repository->method('save')->willReturnArgument(0);

        $this->saver()->save(null, " \f\n\r\t\v\x00a b\x00c\x00\v\t\r\n\f ", 3);
    }

    public function testNameOfExactlyTheMaximumLengthIsAccepted(): void
    {
        $name = str_repeat('é', GroupManagement::GROUP_CODE_MAX_LENGTH);
        $group = $this->createMock(GroupInterface::class);
        $this->groupFactory->method('create')->willReturn($group);
        $group->expects(self::once())->method('setCode')->with($name);
        $this->repository->method('save')->willReturnArgument(0);

        $this->saver()->save(null, $name, 3);
    }

    public function testNameBeyondTheMaximumLengthIsRejectedBeforeSaving(): void
    {
        $this->groupFactory->method('create')->willReturn($this->createMock(GroupInterface::class));
        $this->repository->expects(self::never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->saver()->save(null, str_repeat('é', GroupManagement::GROUP_CODE_MAX_LENGTH + 1), 3);
    }

    #[DataProvider('invalidNames')]
    public function testInvalidNamesAreRejectedBeforeSaving(mixed $name): void
    {
        $this->groupFactory->method('create')->willReturn($this->createMock(GroupInterface::class));
        $this->repository->expects(self::never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->saver()->save(null, $name, 3);
    }

    public static function invalidNames(): array
    {
        return ['empty' => [''], 'blank' => [" \t\n"], 'null' => [null], 'int' => [5], 'array' => [['a']]];
    }

    #[DataProvider('invalidTaxClasses')]
    public function testInvalidTaxClassesAreRejectedBeforeSaving(mixed $taxClass): void
    {
        $this->groupFactory->method('create')->willReturn($this->createMock(GroupInterface::class));
        $this->repository->expects(self::never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Select a customer tax class.');
        $this->saver()->save(null, 'Retail', $taxClass);
    }

    public static function invalidTaxClasses(): array
    {
        return ['none' => [null], 'zero' => [0], 'zero string' => ['0'], 'text' => ['abc'], 'negative' => [-3]];
    }

    public function testExcludedWebsitesAreStoredOnTheExistingExtensionAttributes(): void
    {
        $extension = GroupExtensionDouble::create([9]);
        $group = $this->createMock(GroupInterface::class);
        $group->method('getExtensionAttributes')->willReturn($extension);
        $this->repository->method('getById')->willReturn($group);
        $this->extensionFactory->expects(self::never())->method('create');
        $group->expects(self::once())->method('setExtensionAttributes')->with($extension);
        $this->repository->method('save')->willReturnArgument(0);

        $this->saver()->save(5, 'VIP', 3, ['2', 2, 1]);

        self::assertSame([2, 1], $extension->getExcludeWebsiteIds());
    }

    public function testExtensionAttributesAreCreatedWhenTheGroupHasNone(): void
    {
        $extension = GroupExtensionDouble::create();
        $group = $this->createMock(GroupInterface::class);
        $group->method('getExtensionAttributes')->willReturn(null);
        $this->groupFactory->method('create')->willReturn($group);
        $this->extensionFactory->expects(self::once())->method('create')->willReturn($extension);
        $group->expects(self::once())->method('setExtensionAttributes')->with($extension);
        $this->repository->method('save')->willReturnArgument(0);

        $this->saver()->save(null, 'VIP', 3, []);

        self::assertSame([], $extension->getExcludeWebsiteIds());
    }

    public function testNullWebsitesLeaveTheExclusionsAlone(): void
    {
        $group = $this->createMock(GroupInterface::class);
        $this->repository->method('getById')->willReturn($group);
        $this->extensionFactory->expects(self::never())->method('create');
        $group->expects(self::never())->method('getExtensionAttributes');
        $group->expects(self::never())->method('setExtensionAttributes');
        $this->repository->method('save')->willReturnArgument(0);

        $this->saver()->save(5, 'VIP', 3, null);
    }

    #[DataProvider('invalidWebsites')]
    public function testInvalidWebsitesAreRejectedBeforeSaving(mixed $websites): void
    {
        $this->groupFactory->method('create')->willReturn($this->createMock(GroupInterface::class));
        $extension = GroupExtensionDouble::create();
        $this->extensionFactory->method('create')->willReturn($extension);
        $this->repository->expects(self::never())->method('save');

        try {
            $this->saver()->save(null, 'VIP', 3, $websites);
            self::fail('Invalid excluded websites were accepted.');
        } catch (LocalizedException) {
            self::assertNull($extension->getExcludeWebsiteIds());
        }
    }

    public static function invalidWebsites(): array
    {
        return [
            'not a list' => ['1'],
            'unknown website' => [[1, 9]],
            'malformed id' => [['1x']],
            'float id' => [[1.0]],
        ];
    }

    public function testRepositoryFailuresPropagate(): void
    {
        $this->repository->method('getById')->willThrowException(new NoSuchEntityException(__('Missing.')));

        $this->expectException(NoSuchEntityException::class);
        $this->saver()->save(99, 'VIP', 3);
    }

    private function saver(): GroupSaver
    {
        return new GroupSaver($this->repository, $this->groupFactory, $this->extensionFactory, $this->websiteOptions, new SelectedIds());
    }
}
