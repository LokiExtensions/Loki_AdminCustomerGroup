<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

class SelectedIdsTest extends TestCase
{
    public function testNormalizesDeduplicatesAndPreservesGuestGroup(): void
    {
        self::assertSame([0, 3, 5], (new SelectedIds())->normalize(['0', 3, '3', '5']));
    }

    public function testRejectsMalformedSelections(): void
    {
        foreach (['1', [], [-1], ['1e2'], [['2']], [true], ['999999999999999999999999']] as $value) {
            try {
                (new SelectedIds())->normalize($value);
                self::fail('Invalid selection was accepted.');
            } catch (LocalizedException) {
                self::assertTrue(true);
            }
        }
    }
}
