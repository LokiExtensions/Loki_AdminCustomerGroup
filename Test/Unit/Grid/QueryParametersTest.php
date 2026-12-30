<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\QueryParameters;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QueryParametersTest extends TestCase
{
    public function testExportDiscardsPagingSelectionAndUntrustedNamespace(): void
    {
        $result = (new QueryParameters())->normalize([
            'namespace' => 'customer_listing',
            'selected' => [1],
            'paging' => ['pageSize' => 1, 'current' => 8],
            'search' => 'Retail',
            'filters' => ['tax_class_id' => '3', 'customer_group_id' => ['from' => '0']],
            'sorting' => ['field' => 'customer_group_code', 'direction' => 'DESC']
        ]);
        self::assertSame(['pageSize' => 200, 'current' => 1], $result['paging']);
        self::assertSame('Retail', $result['search']);
        self::assertSame('desc', $result['sorting']['direction']);
        self::assertArrayNotHasKey('namespace', $result);
        self::assertArrayNotHasKey('selected', $result);
    }

    #[DataProvider('invalidParameters')]
    public function testRejectsUnexpectedFieldsAndNonScalarInputs(array $params): void
    {
        $this->expectException(LocalizedException::class);
        (new QueryParameters())->normalize($params);
    }

    public static function invalidParameters(): array
    {
        $invalid = [
            ['search' => []],
            ['filters' => ['customer_group_code' => ['eq' => 'x']]],
            ['filters' => ['tax_class_id' => '1 or 1=1']],
            ['filters' => ['customer_group_id' => ['eq' => '2']]],
            ['filters' => ['customer_count' => ['eq' => '2']]],
            ['filters' => ['customer_count' => ['from' => '1 or 1=1']]],
            ['filters' => ['customer_count' => '3']],
            ['filters' => ['excluded_websites' => '1 or 1=1']],
            ['filters' => ['excluded_websites' => ['1']]],
            ['filters' => ['excluded_websites' => '12345678901']],
            ['filters' => ['customer_count' => ['from' => '-1']]],
            ['sorting' => ['field' => 'excluded_websites', 'direction' => 'asc']],
            ['filters' => ['password_hash' => 'x']],
            ['sorting' => ['field' => 'password_hash', 'direction' => 'asc']],
            ['sorting' => ['field' => 'customer_group_id', 'direction' => []]]
        ];

        return array_map(static fn (array $params): array => [$params], $invalid);
    }

    public function testAcceptsCustomerCountAndExcludedWebsiteParameters(): void
    {
        $result = (new QueryParameters())->normalize([
            'filters' => ['customer_count' => ['from' => '1', 'to' => ''], 'excluded_websites' => '2'],
            'sorting' => ['field' => 'customer_count', 'direction' => 'DESC']
        ]);
        self::assertSame(['from' => '1', 'to' => ''], $result['filters']['customer_count']);
        self::assertSame('2', $result['filters']['excluded_websites']);
        self::assertSame(['field' => 'customer_count', 'direction' => 'desc'], $result['sorting']);
    }

    public function testEmptyNumericFilterMeansNoFilter(): void
    {
        $result = (new QueryParameters())->normalize(['filters' => ['excluded_websites' => '', 'tax_class_id' => '']]);
        self::assertSame(['excluded_websites' => '', 'tax_class_id' => ''], $result['filters']);
    }

    public function testAcceptsTheTextFilters(): void
    {
        $filters = ['placeholder' => 'x', 'customer_group_code' => 'vip'];

        self::assertSame($filters, (new QueryParameters())->normalize(['filters' => $filters])['filters']);
    }

    public function testSearchAndFilterTextOfExactlyTheMaximumLengthIsAcceptedAndLongerIsRejected(): void
    {
        $parameters = new QueryParameters();
        $long = str_repeat('a', 255);
        self::assertSame($long, $parameters->normalize(['search' => $long])['search']);
        self::assertSame(
            $long,
            $parameters->normalize(['filters' => ['customer_group_code' => $long]])['filters']['customer_group_code']
        );

    }

    #[DataProvider('tooLongText')]
    public function testTextLongerThanTheMaximumIsRejected(array $input): void
    {
        $this->expectException(LocalizedException::class);
        (new QueryParameters())->normalize($input);
    }

    public static function tooLongText(): array
    {
        $long = str_repeat('a', 256);

        return [[['search' => $long]], [['filters' => ['customer_group_code' => $long]]]];
    }

    public function testNumericFiltersAcceptIntegersAndUpToTenDigits(): void
    {
        $parameters = new QueryParameters();
        self::assertSame(
            ['tax_class_id' => 5],
            $parameters->normalize(['filters' => ['tax_class_id' => 5]])['filters']
        );
        self::assertSame(
            ['excluded_websites' => '1234567890'],
            $parameters->normalize(['filters' => ['excluded_websites' => '1234567890']])['filters']
        );
        self::assertSame(
            ['customer_count' => ['from' => '1234567890', 'to' => '']],
            $parameters->normalize(['filters' => ['customer_count' => ['from' => '1234567890', 'to' => '']]])['filters']
        );

        $this->expectException(LocalizedException::class);
        $parameters->normalize(['filters' => ['excluded_websites' => '12345678901']]);
    }

    #[DataProvider('nonScalarBounds')]
    public function testRangeBoundsMustBeScalarValues(mixed $bound): void
    {
        $this->expectException(LocalizedException::class);
        (new QueryParameters())->normalize(['filters' => ['customer_count' => ['from' => $bound]]]);
    }

    public static function nonScalarBounds(): array
    {
        return ['list' => [[1]], 'empty list' => [[]], 'bool' => [true], 'null' => [null]];
    }
}
