<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SelectedIdsTest extends TestCase
{
    public function testNormalizesDeduplicatesAndPreservesGuestGroup(): void
    {
        self::assertSame([0, 3, 5], (new SelectedIds())->normalize(['0', 3, '3', '5']));
    }

    #[DataProvider('malformedSelections')]
    public function testRejectsMalformedSelections(mixed $value): void
    {
        $this->expectException(LocalizedException::class);
        (new SelectedIds())->normalize($value);
    }

    public static function malformedSelections(): array
    {
        return [
            'scalar' => ['1'],
            'empty' => [[]],
            'negative' => [[-1]],
            'exponent' => [['1e2']],
            'nested' => [[['2']]],
            'bool' => [[true]],
            'huge' => [['999999999999999999999999']],
        ];
    }

    public function testRejectsAnEmptySelectionWithTheRangeMessage(): void
    {
        $this->expectExceptionMessage('Select between 1 and 10000 customer groups.');
        (new SelectedIds())->normalize([]);
    }

    public function testRejectsAMalformedIdWithTheSelectionMessage(): void
    {
        $this->expectExceptionMessage('Invalid customer group selection.');
        (new SelectedIds())->normalize(['abc']);
    }

    public function testAcceptsExactlyTheMaximumNumberOfGroups(): void
    {
        self::assertCount(10000, (new SelectedIds())->normalize(range(1, 10000)));
    }

    public function testRejectsMoreThanTheMaximumNumberOfGroups(): void
    {
        $this->expectException(LocalizedException::class);
        (new SelectedIds())->normalize(range(1, 10001));
    }

    public function testAcceptsTheLargestUnsignedIdentifierOnly(): void
    {
        self::assertSame([4294967295], (new SelectedIds())->normalize(['4294967295']));
    }

    #[DataProvider('identifiersBeyondTheUnsignedRange')]
    public function testRejectsIdentifiersBeyondTheUnsignedRange(string $value): void
    {
        $this->expectException(LocalizedException::class);
        (new SelectedIds())->normalize([$value]);
    }

    public static function identifiersBeyondTheUnsignedRange(): array
    {
        return [['4294967296'], ['9999999999'], ['10000000000'], ["5\n"]];
    }

    #[DataProvider('validIdentifiers')]
    public function testSingleAcceptsCanonicalUnsignedIntegers(mixed $value, int $expected): void
    {
        self::assertSame($expected, (new SelectedIds())->single($value));
    }

    public static function validIdentifiers(): array
    {
        return [
            'zero int' => [0, 0],
            'zero string' => ['0', 0],
            'positive int' => [12, 12],
            'positive string' => ['345', 345],
            'largest' => ['4294967295', 4294967295],
        ];
    }

    #[DataProvider('invalidIdentifiers')]
    public function testSingleRejectsEverythingElseWithTheIdentifierMessage(mixed $value): void
    {
        $this->expectExceptionMessage('Invalid customer group identifier.');
        (new SelectedIds())->single($value);
    }

    public static function invalidIdentifiers(): array
    {
        return [
            'null' => [null],
            'bool' => [true],
            'float' => [1.0],
            'array' => [[1]],
            'object' => [new \stdClass()],
            'empty string' => [''],
            'leading zero' => ['01'],
            'leading space' => [' 1'],
            'trailing newline' => ["1\n"],
            'trailing space' => ['1 '],
            'negative int' => [-1],
            'negative string' => ['-1'],
            'plus sign' => ['+1'],
            'decimal' => ['1.5'],
            'exponent' => ['1e3'],
            'hex' => ['0x1A'],
            'text' => ['abc'],
            'beyond the unsigned range' => ['4294967296'],
            'beyond int range' => ['9223372036854775808'],
        ];
    }

    public function testParseReturnsNullInsteadOfThrowing(): void
    {
        self::assertNull((new SelectedIds())->parse('x'));
        self::assertSame(7, (new SelectedIds())->parse('7'));
    }
}
