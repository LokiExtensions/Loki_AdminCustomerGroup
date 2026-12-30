<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Group;

use Loki\AdminCustomerGroup\Group\ParsesGroupId;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ParsesGroupIdTest extends TestCase
{
    #[DataProvider('validIdentifiers')]
    public function testAcceptsCanonicalNonNegativeIntegers(mixed $value, int $expected): void
    {
        self::assertSame($expected, $this->parser()->parse($value));
    }

    public static function validIdentifiers(): array
    {
        return [
            'zero int' => [0, 0],
            'zero string' => ['0', 0],
            'positive int' => [12, 12],
            'positive string' => ['345', 345],
            'largest int' => [PHP_INT_MAX, PHP_INT_MAX],
            'largest int string' => [(string)PHP_INT_MAX, PHP_INT_MAX],
        ];
    }

    #[DataProvider('invalidIdentifiers')]
    public function testRejectsEverythingElse(mixed $value): void
    {
        $this->expectException(LocalizedException::class);
        $this->parser()->parse($value);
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
            'beyond int range' => ['9223372036854775808'],
        ];
    }

    private function parser(): object
    {
        return new class {
            use ParsesGroupId;

            public function parse(mixed $value): int
            {
                return $this->parseGroupId($value);
            }
        };
    }
}
