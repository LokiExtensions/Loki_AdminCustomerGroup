<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\DefaultGroups;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoresConfig;
use PHPUnit\Framework\TestCase;

class DefaultGroupsTest extends TestCase
{
    public function testNameIsTheCodeOfTheDefaultGroup(): void
    {
        $group = $this->createStub(GroupInterface::class);
        $group->method('getCode')->willReturn('General');
        $management = $this->createStub(GroupManagementInterface::class);
        $management->method('getDefaultGroup')->willReturn($group);

        self::assertSame('General', (new DefaultGroups($management, $this->createStub(StoresConfig::class)))->getName());
    }

    public function testMissingDefaultGroupFallsBackToAPlaceholder(): void
    {
        $management = $this->createStub(GroupManagementInterface::class);
        $management->method('getDefaultGroup')->willThrowException(new NoSuchEntityException(__('No group')));

        self::assertSame(
            '(not configured)',
            (new DefaultGroups($management, $this->createStub(StoresConfig::class)))->getName()
        );
    }

    public function testProtectedIdsAreTheGuestGroupAndEveryStoreDefaultWithoutDuplicates(): void
    {
        $storesConfig = $this->createStub(StoresConfig::class);
        $storesConfig->method('getStoresConfigByPath')->with('customer/create_account/default_group')
            ->willReturn([0 => '1', 1 => '1', 2 => '4']);

        $groups = new DefaultGroups($this->createStub(GroupManagementInterface::class), $storesConfig);

        self::assertSame([0, 1, 4], $groups->getProtectedIds());
    }

    public function testProtectedIdsAlwaysContainTheGuestGroup(): void
    {
        $storesConfig = $this->createStub(StoresConfig::class);
        $storesConfig->method('getStoresConfigByPath')->willReturn([]);

        self::assertSame(
            [0],
            (new DefaultGroups($this->createStub(GroupManagementInterface::class), $storesConfig))->getProtectedIds()
        );
    }
}
