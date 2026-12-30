<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Form;

use Loki\AdminCustomerGroup\Component\Form\GroupRepository;
use Loki\AdminCustomerGroup\Form\GroupProvider;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

class GroupRepositoryTest extends TestCase
{
    public function testGuestIdIsLoadedRatherThanTreatedAsNew(): void
    {
        $provider = $this->getMockBuilder(GroupProvider::class)->disableOriginalConstructor()
            ->onlyMethods(['getRequestedId', 'validateId', 'getItem', 'createItem'])->getMock();
        $provider->method('validateId')->willReturnCallback(
            static fn (mixed $value): int => (new SelectedIds())->single($value)
        );
        $provider->method('getRequestedId')->willReturn(0);
        $item = new DataObject(['id' => 0]);
        $provider->expects($this->exactly(2))->method('getItem')->with(0)->willReturn($item);
        $provider->expects($this->never())->method('createItem');
        $repository = $this->getMockBuilder(GroupRepository::class)->disableOriginalConstructor()
            ->onlyMethods(['getProvider'])->getMock();
        $repository->method('getProvider')->willReturn($provider);
        $this->assertSame($item, $repository->getItem());
        $this->assertSame($item, $repository->getItemFromData(['item' => ['id' => '0']]));
    }

    public function testMismatchedIdCannotChangeAnotherGroup(): void
    {
        $provider = $this->getMockBuilder(GroupProvider::class)->disableOriginalConstructor()
            ->onlyMethods(['getRequestedId', 'validateId', 'getItem', 'createItem'])->getMock();
        $provider->method('validateId')->willReturnCallback(
            static fn (mixed $value): int => (new SelectedIds())->single($value)
        );
        $provider->method('getRequestedId')->willReturn(12);
        $provider->expects($this->never())->method('getItem');
        $provider->expects($this->never())->method('createItem');
        $repository = $this->getMockBuilder(GroupRepository::class)->disableOriginalConstructor()
            ->onlyMethods(['getProvider'])->getMock();
        $repository->method('getProvider')->willReturn($provider);
        $this->expectException(LocalizedException::class);
        $repository->getItemFromData(['item' => ['id' => 13]]);
    }

    public function testOmittingIdCannotTurnEditIntoCreate(): void
    {
        $provider = $this->getMockBuilder(GroupProvider::class)->disableOriginalConstructor()
            ->onlyMethods(['getRequestedId', 'validateId', 'createItem'])->getMock();
        $provider->method('validateId')->willReturnCallback(
            static fn (mixed $value): int => (new SelectedIds())->single($value)
        );
        $provider->method('getRequestedId')->willReturn(0);
        $provider->expects($this->never())->method('createItem');
        $repository = $this->getMockBuilder(GroupRepository::class)->disableOriginalConstructor()
            ->onlyMethods(['getProvider'])->getMock();
        $repository->method('getProvider')->willReturn($provider);
        $this->expectException(LocalizedException::class);
        $repository->getItemFromData(['item' => []]);
    }
}
