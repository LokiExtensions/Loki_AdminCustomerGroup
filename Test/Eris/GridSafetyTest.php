<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Loki\AdminCustomerGroup\Grid\CsvCell;
use Loki\AdminCustomerGroup\Grid\CustomerGridFilter;
use Loki\AdminCustomerGroup\Grid\QueryParameters;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Loki\AdminCustomerGroup\Group\InlineEditInput;
use Magento\Framework\Exception\LocalizedException;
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

    public function testNumericFiltersAcceptOnlyShortDigitStrings(): void
    {
        $this->forAll(Generators::string())->then(function (string $text): void {
            $valid = $text === '' || (ctype_digit($text) && strlen($text) <= 10);
            foreach ([['excluded_websites' => $text], ['customer_count' => ['from' => $text]]] as $filters) {
                try {
                    (new QueryParameters())->normalize(['filters' => $filters]);
                    self::assertTrue($valid);
                } catch (LocalizedException) {
                    self::assertFalse($valid);
                }
            }
        });
    }

    public function testCustomerGridFilterIsIdempotentAndKeepsUnrelatedState(): void
    {
        $this->forAll(Generators::choose(0, 4294967295), Generators::string(), Generators::choose(1, 50))
            ->then(function (int $groupId, string $search, int $page): void {
                $filter = new CustomerGridFilter();
                $bookmark = [
                    'current' => ['search' => ['value' => $search], 'paging' => ['current' => $page, 'pageSize' => 20]],
                    'views' => ['default' => ['label' => $search]],
                ];
                $once = $filter->apply($bookmark, $groupId);
                self::assertSame($once, $filter->apply($once, $groupId));
                self::assertSame((string)$groupId, $once['current']['filters']['applied']['group_id']);
                self::assertSame(1, $once['current']['paging']['current']);
                self::assertSame(20, $once['current']['paging']['pageSize']);
                self::assertSame($bookmark['views'], $once['views']);
            });
    }

    public function testInlineEditAcceptsOnlyTheDocumentedFieldsAndIds(): void
    {
        $this->forAll(Generators::choose(0, 65535), Generators::string(), Generators::string())
            ->then(function (int $id, string $field, string $text): void {
                $input = new InlineEditInput(new SelectedIds());
                $valid = in_array($field, ['customer_group_code', 'tax_class_id'], true) && strlen($text) <= 255;
                try {
                    $changes = $input->parse([(string)$id => [$field => $text]]);
                    self::assertTrue($valid);
                    self::assertSame([$id], array_keys($changes));
                } catch (LocalizedException) {
                    self::assertFalse($valid);
                }
            });
    }
}
