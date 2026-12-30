<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\CsvCell;
use PHPUnit\Framework\TestCase;

class CsvCellTest extends TestCase
{
    public function testNeutralizesFormulaPrefixesIncludingWhitespace(): void
    {
        $cell = new CsvCell();
        foreach (['=1+1', '+SUM(A1)', '-1', '@SUM(A1)', "\t=1", "\r=1", "\n=1", '  =1'] as $value) {
            self::assertSame("'" . $value, $cell->sanitize($value));
        }
    }

    public function testPreservesOrdinaryTextAndCsvCharacters(): void
    {
        $cell = new CsvCell();
        foreach (['', 'General', 'A, "quoted" group', '零售', '0'] as $value) {
            self::assertSame($value, $cell->sanitize($value));
        }
    }

    public function testOnlyTheStartOfACellIsChecked(): void
    {
        $cell = new CsvCell();
        foreach (['a=1', 'sum-of-groups', 'user@example.com', 'a+b', "a\tb", "line\nbreak"] as $value) {
            self::assertSame($value, $cell->sanitize($value));
        }
    }
}
