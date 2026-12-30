<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\QueryParameters;
use Magento\Framework\Exception\LocalizedException;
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

    public function testRejectsUnexpectedFieldsAndNonScalarInputs(): void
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
        foreach ($invalid as $params) {
            try {
                (new QueryParameters())->normalize($params);
                self::fail('Invalid parameters were accepted.');
            } catch (LocalizedException) {
                self::assertTrue(true);
            }
        }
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
}
