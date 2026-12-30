<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\FilteredCollection;
use Loki\AdminCustomerGroup\Grid\MassSelection;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

class MassSelectionTest extends TestCase
{
    public function testExplicitSelectionIsNormalizedWithoutTouchingTheListing(): void
    {
        $filtered = $this->createMock(FilteredCollection::class);
        $filtered->expects(self::never())->method('getIds');

        self::assertSame([5, 6], $this->selection($filtered)->getIds($this->request(['selected' => ['5', 6, '5']])));
    }

    public function testSelectAllUsesTheFilteredSetBoundedAndWithoutExclusions(): void
    {
        $params = ['excluded' => 'false', 'search' => 'Loki', 'filters' => ['tax_class_id' => '3']];
        $filtered = $this->createMock(FilteredCollection::class);
        $filtered->expects(self::once())->method('getIds')->with($params, [], MassSelection::ID_LIMIT)
            ->willReturn([4, 9]);

        self::assertSame([4, 9], $this->selection($filtered)->getIds($this->request($params)));
    }

    public function testSelectAllPassesTheExcludedGroups(): void
    {
        $params = ['excluded' => ['5', '7'], 'search' => ''];
        $filtered = $this->createMock(FilteredCollection::class);
        $filtered->expects(self::once())->method('getIds')->with($params, [5, 7], MassSelection::ID_LIMIT)
            ->willReturn([6]);

        self::assertSame([6], $this->selection($filtered)->getIds($this->request($params)));
    }

    public function testNoSelectionAtAllIsRejected(): void
    {
        $filtered = $this->createMock(FilteredCollection::class);
        $filtered->expects(self::never())->method('getIds');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Select customer groups first.');
        $this->selection($filtered)->getIds($this->request(['excluded' => 'true']));
    }

    public function testEmptySelectionIsRejected(): void
    {
        $this->expectException(LocalizedException::class);
        $this->selection($this->createStub(FilteredCollection::class))->getIds($this->request(['selected' => []]));
    }

    private function selection(FilteredCollection $filtered): MassSelection
    {
        return new MassSelection(new SelectedIds(), $filtered);
    }

    private function request(array $params): RequestInterface
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(static fn (string $name) => $params[$name] ?? null);
        $request->method('getParams')->willReturn($params);

        return $request;
    }

    public function testMissingSelectionAndExclusionIsRejectedWithoutLoadingTheListing(): void
    {
        $filtered = $this->createMock(FilteredCollection::class);
        $filtered->expects(self::never())->method('getIds');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Select customer groups first.');
        $this->selection($filtered)->getIds($this->request([]));
    }
}
