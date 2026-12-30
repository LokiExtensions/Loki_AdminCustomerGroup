<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Loki\AdminCustomerGroup\Grid\CsvCell;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use PHPUnit\Framework\TestCase;

class GridSafetyTest extends TestCase
{
    use TestTrait;

    public function testFormulaNeutralizationIsIdempotent(): void
    {
        $this->forAll(Generators::string())->then(function (string $suffix): void {
            $cell = new CsvCell();
            foreach (['=', '+', '-', '@', "\t", "\r", "\n"] as $prefix) {
                $safe = $cell->sanitize($prefix . $suffix);
                self::assertSame("'", substr($safe, 0, 1));
                self::assertSame($safe, $cell->sanitize($safe));
            }
        });
    }

    public function testSelectionNormalizationIsIdempotent(): void
    {
        $this->forAll(Generators::choose(0, 65535))->then(function (int $id): void {
            $ids = new SelectedIds();
            self::assertSame([$id], $ids->normalize([$id, (string)$id]));
            self::assertSame([$id], $ids->normalize($ids->normalize([$id])));
        });
    }
}
