<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\IdList;
use PHPUnit\Framework\TestCase;

class IdListTest extends TestCase
{
    public function testShortListsAreShownInFull(): void
    {
        self::assertSame('#1, #2', (new IdList())->format([1, 2]));
        self::assertSame('', (new IdList())->format([]));
    }

    public function testLongListsAreCutAndCounted(): void
    {
        $text = (new IdList())->format(range(1, 25));

        self::assertStringStartsWith('#1, #2,', $text);
        self::assertStringContainsString('#20 and 5 more', $text);
        self::assertStringNotContainsString('#21', $text);
    }

    public function testExactlyTheListedNumberOfIdsHasNoMoreSuffix(): void
    {
        $text = (new IdList())->format(range(1, 20));

        self::assertStringEndsWith('#20', $text);
        self::assertStringNotContainsString('more', $text);
    }
}
