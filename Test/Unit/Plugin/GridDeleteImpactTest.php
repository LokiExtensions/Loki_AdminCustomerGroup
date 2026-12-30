<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Plugin;

use Loki\AdminComponents\Component\Grid\GridViewModel;
use Loki\AdminComponents\Grid\State;
use Loki\AdminComponents\UiComponent\MuiParamsBuilder;
use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Grid\Collection;
use Loki\AdminCustomerGroup\Grid\DefaultGroups;
use Loki\AdminCustomerGroup\Grid\FilteredCollection;
use Loki\AdminCustomerGroup\Grid\ReassignmentText;
use Loki\AdminCustomerGroup\Plugin\GridDeleteImpact;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\DataObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class GridDeleteImpactTest extends TestCase
{
    public function testOtherGridsAreLeftAlone(): void
    {
        $result = ['aclResource' => 'x', 'other' => 'y'];
        $grid = $this->grid('cms_page_listing', [], 0);

        self::assertSame($result, $this->plugin()->afterGetJsData($grid, $result));
    }

    public function testWithoutDeletePermissionNothingIsAdded(): void
    {
        $grid = $this->grid(GridDeleteImpact::GRID_NAMESPACE, [], 0);

        self::assertSame(['a' => 1, 'b' => 2], $this->plugin(false)->afterGetJsData($grid, ['a' => 1, 'b' => 2]));
    }

    public function testCountsComeFromThePageWhenItHoldsTheWholeFilteredSet(): void
    {
        $grid = $this->grid(GridDeleteImpact::GRID_NAMESPACE, [
            new DataObject(['customer_group_id' => '0', 'customer_count' => '0']),
            new DataObject(['customer_group_id' => '1', 'customer_count' => '12']),
        ], 2);
        $filtered = $this->createMock(FilteredCollection::class);
        $filtered->expects(self::never())->method('get');

        $impact = $this->plugin(true, $filtered)->afterGetJsData($grid, [])['deleteImpact'];

        self::assertSame([0 => 0, 1 => 12], (array)$impact['counts']);
        self::assertSame([0, 1], $impact['protectedIds']);
        self::assertSame(['none', 'one', 'many'], array_keys($impact['texts']));
        self::assertStringContainsString('"General"', $impact['texts']['one']);
    }

    public function testCountsOfTheFilteredSetAreQueriedWhenItExceedsThePage(): void
    {
        $grid = $this->grid(GridDeleteImpact::GRID_NAMESPACE, [new DataObject(['customer_group_id' => 1])], 40);
        $collection = $this->createMock(Collection::class);
        $collection->expects(self::once())->method('getBoundedCounts')->with(GridDeleteImpact::COUNT_LIMIT)
            ->willReturn([1 => 3, 5 => 8]);
        $filtered = $this->createStub(FilteredCollection::class);
        $filtered->method('get')->willReturn($collection);

        $impact = $this->plugin(true, $filtered)->afterGetJsData($grid, [])['deleteImpact'];

        self::assertEquals((object)[1 => 3, 5 => 8], $impact['counts']);
    }

    public function testMoreGroupsThanTheLimitFallBackToNoCounts(): void
    {
        $grid = $this->grid(GridDeleteImpact::GRID_NAMESPACE, [], GridDeleteImpact::COUNT_LIMIT + 1);
        $filtered = $this->createMock(FilteredCollection::class);
        $filtered->expects(self::never())->method('get');

        self::assertNull($this->plugin(true, $filtered)->afterGetJsData($grid, [])['deleteImpact']['counts']);
    }

    public function testFailureToLoadCountsIsLoggedAndFallsBack(): void
    {
        $grid = $this->grid(GridDeleteImpact::GRID_NAMESPACE, [], 40);
        $filtered = $this->createStub(FilteredCollection::class);
        $filtered->method('get')->willThrowException(new \RuntimeException('boom'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning')->with(
            self::isType('string'),
            self::callback(static fn (array $context): bool => $context['exception'] instanceof \RuntimeException)
        );

        $impact = $this->plugin(true, $filtered, $logger)->afterGetJsData($grid, [])['deleteImpact'];

        self::assertNull($impact['counts']);
    }

    private function grid(string $namespace, array $items, int $total): GridViewModel
    {
        $state = $this->createStub(State::class);
        $state->method('getTotalItems')->willReturn($total);
        $grid = $this->createStub(GridViewModel::class);
        $grid->method('getNamespace')->willReturn($namespace);
        $grid->method('getItems')->willReturn($items);
        $grid->method('getState')->willReturn($state);

        return $grid;
    }

    private function plugin(
        bool $canDelete = true,
        ?FilteredCollection $filtered = null,
        ?LoggerInterface $logger = null
    ): GridDeleteImpact {
        $authorization = $this->createStub(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            static fn (string $resource): bool => $canDelete && $resource === Resources::DELETE
        );
        $defaults = $this->createStub(DefaultGroups::class);
        $defaults->method('getName')->willReturn('General');
        $defaults->method('getProtectedIds')->willReturn([0, 1]);

        return new GridDeleteImpact(
            $authorization,
            $this->createStub(MuiParamsBuilder::class),
            $filtered ?? $this->createStub(FilteredCollection::class),
            $defaults,
            new ReassignmentText(),
            $logger ?? $this->createStub(LoggerInterface::class)
        );
    }

    public function testExistingJsDataIsKeptNextToTheImpact(): void
    {
        $grid = $this->grid(GridDeleteImpact::GRID_NAMESPACE, [], 0);

        $result = $this->plugin()->afterGetJsData($grid, ['aclResource' => 'x', 'other' => 'y']);

        self::assertSame('x', $result['aclResource']);
        self::assertSame('y', $result['other']);
        self::assertArrayHasKey('deleteImpact', $result);
    }

    public function testExactlyTheLimitStillGetsCounts(): void
    {
        $grid = $this->grid(
            GridDeleteImpact::GRID_NAMESPACE,
            [new DataObject(['customer_group_id' => 1])],
            GridDeleteImpact::COUNT_LIMIT
        );
        $collection = $this->createStub(Collection::class);
        $collection->method('getBoundedCounts')->willReturn([1 => 3]);
        $filtered = $this->createStub(FilteredCollection::class);
        $filtered->method('get')->willReturn($collection);

        $impact = $this->plugin(true, $filtered)->afterGetJsData($grid, [])['deleteImpact'];

        self::assertSame([1 => 3], (array)$impact['counts']);
    }
}
