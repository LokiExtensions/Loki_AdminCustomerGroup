<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminComponents\UiComponent\ListingLoader;
use Loki\AdminCustomerGroup\Grid\Collection;
use Loki\AdminCustomerGroup\Grid\FilteredCollection;
use Loki\AdminCustomerGroup\Grid\QueryParameters;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\DataProvider;
use Magento\Framework\View\Element\UiComponentInterface;
use PHPUnit\Framework\TestCase;

class FilteredCollectionTest extends TestCase
{
    public function testLoadsTheListingWithNormalizedParametersAndReturnsItsCollection(): void
    {
        $collection = $this->createStub(Collection::class);
        $loader = $this->createMock(ListingLoader::class);
        $loader->expects(self::once())->method('load')
            ->with(
                'loki_customer_group_listing',
                self::callback(static fn (array $params): bool => ($params['paging']['pageSize'] ?? null) === 200
                    && ($params['search'] ?? null) === 'vip'),
                'loki_customer_group/index'
            )
            ->willReturn($this->listing($collection));

        self::assertSame($collection, (new FilteredCollection($loader, new QueryParameters()))->get(['search' => 'vip']));
    }

    public function testRejectsAParameterSetTheNormalizerRefuses(): void
    {
        $loader = $this->createMock(ListingLoader::class);
        $loader->expects(self::never())->method('load');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        (new FilteredCollection($loader, new QueryParameters()))->get(['filters' => ['evil' => '1']]);
    }

    public function testRefusesAResultThatIsNotTheGroupCollection(): void
    {
        $loader = $this->createStub(ListingLoader::class);
        $loader->method('load')->willReturn($this->listing(new \stdClass()));

        $this->expectException(\UnexpectedValueException::class);
        (new FilteredCollection($loader, new QueryParameters()))->get([]);
    }

    public function testIdsAreBoundedByTheLimitAndExcludeNothingWithoutExclusions(): void
    {
        $collection = $this->createMock(Collection::class);
        $collection->expects(self::never())->method('addFieldToFilter');
        $collection->expects(self::once())->method('getBoundedIds')->with(10001)->willReturn([1, 2]);

        self::assertSame([1, 2], $this->filtered($collection)->getIds([], [], 10001));
    }

    public function testExcludedIdsAreFilteredOutBeforeTheIdsAreRead(): void
    {
        $collection = $this->createMock(Collection::class);
        $order = [];
        $collection->expects(self::once())->method('addFieldToFilter')
            ->with('main_table.customer_group_id', ['nin' => [4, 5]])
            ->willReturnCallback(static function () use (&$order, $collection) {
                $order[] = 'filter';
                return $collection;
            });
        $collection->expects(self::once())->method('getBoundedIds')->with(50)
            ->willReturnCallback(static function () use (&$order): array {
                $order[] = 'read';
                return [6];
            });

        self::assertSame([6], $this->filtered($collection)->getIds([], [4, 5], 50));
        self::assertSame(['filter', 'read'], $order);
    }

    private function filtered(object $collection): FilteredCollection
    {
        $loader = $this->createStub(ListingLoader::class);
        $loader->method('load')->willReturn($this->listing($collection));

        return new FilteredCollection($loader, new QueryParameters());
    }

    private function listing(object $searchResult): UiComponentInterface
    {
        $provider = $this->createStub(DataProvider::class);
        $provider->method('getSearchResult')->willReturn($searchResult);
        $context = $this->createStub(ContextInterface::class);
        $context->method('getDataProvider')->willReturn($provider);
        $listing = $this->createStub(UiComponentInterface::class);
        $listing->method('getContext')->willReturn($context);

        return $listing;
    }
}
