<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\CustomerGridFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CustomerGridFilterTest extends TestCase
{
    public function testEmptyBookmarkGetsOnlyTheGroupFilter(): void
    {
        self::assertSame(
            ['current' => [
                'filters' => ['applied' => ['placeholder' => true, 'group_id' => '3']],
            ]],
            (new CustomerGridFilter())->apply([], 3)
        );
    }

    public function testOnlyTheGroupFilterIsReplacedAndEverythingElseStays(): void
    {
        $bookmark = [
            'current' => [
                'columns' => ['email' => ['visible' => false]],
                'filters' => ['applied' => ['placeholder' => true, 'website_id' => '1', 'group_id' => '9']],
                'search' => ['value' => 'old'],
                'paging' => ['pageSize' => 50, 'current' => 4],
            ],
            'views' => ['default' => ['label' => 'Default View']],
        ];
        $result = (new CustomerGridFilter())->apply($bookmark, 12);
        self::assertSame(
            ['placeholder' => true, 'website_id' => '1', 'group_id' => '12'],
            $result['current']['filters']['applied']
        );
        self::assertSame('old', $result['current']['search']['value']);
        self::assertSame(['pageSize' => 50, 'current' => 1], $result['current']['paging']);
        self::assertSame($bookmark['current']['columns'], $result['current']['columns']);
        self::assertSame($bookmark['views'], $result['views']);
    }

    public function testMalformedCurrentStateIsDiscarded(): void
    {
        $result = (new CustomerGridFilter())->apply(['current' => 'broken'], 0);
        self::assertSame('0', $result['current']['filters']['applied']['group_id']);
    }

    #[DataProvider('constraintProvider')]
    public function testDetectsConstraintsOtherThanTheGroup(array $bookmark, bool $expected): void
    {
        self::assertSame($expected, (new CustomerGridFilter())->hasOtherConstraints($bookmark));
    }

    public static function constraintProvider(): array
    {
        return [
            'empty' => [[], false],
            'only group' => [['current' => ['filters' => ['applied' => ['placeholder' => true, 'group_id' => '2']]]], false],
            'blank values' => [['current' => ['filters' => ['applied' => ['website_id' => '']], 'search' => ['value' => '']]], false],
            'other filter' => [['current' => ['filters' => ['applied' => ['website_id' => '1']]]], true],
            'search' => [['current' => ['search' => ['value' => 'x']]], true],
            'malformed' => [['current' => 'broken'], false],
        ];
    }
}
