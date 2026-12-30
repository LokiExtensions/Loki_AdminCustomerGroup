<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\TaxClassReport;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\TestCase;

class TaxClassReportTest extends TestCase
{
    public function testReportsSuccessNoticeAndErrorsSeparately(): void
    {
        $log = [];
        $manager = $this->manager($log);

        (new TaxClassReport())->addMessages($manager, [
            'changed' => [5, 6, 7],
            'unchanged' => [8],
            'failed' => [9 => 'Input error.'],
            'taxClass' => 'Wholesale',
        ]);

        self::assertSame([
            ['success', '3 customer groups now use the tax class "Wholesale": #5, #6, #7.'],
            ['notice', 'Already using the tax class "Wholesale" and left as they are: #8.'],
            ['error', 'Customer group #9: Input error.'],
        ], $log);
    }

    public function testASingleChangeUsesTheSingularMessage(): void
    {
        $log = [];
        (new TaxClassReport())->addMessages($this->manager($log), [
            'changed' => [5],
            'unchanged' => [],
            'failed' => [],
            'taxClass' => 'Wholesale',
        ]);

        self::assertSame([['success', 'Customer group #5 now uses the tax class "Wholesale".']], $log);
    }

    public function testLongListsAreCutAndCounted(): void
    {
        self::assertSame('#1, #2', (new TaxClassReport())->listIds([1, 2]));
        $text = (new TaxClassReport())->listIds(range(1, 25));
        self::assertStringStartsWith('#1, #2,', $text);
        self::assertStringContainsString('#20 and 5 more', $text);
        self::assertStringNotContainsString('#21', $text);
    }

    private function manager(array &$log): ManagerInterface
    {
        $manager = $this->createStub(ManagerInterface::class);
        foreach (['success' => 'addSuccessMessage', 'notice' => 'addNoticeMessage', 'error' => 'addErrorMessage'] as $type => $method) {
            $manager->method($method)->willReturnCallback(
                function ($message) use (&$log, $type, $manager) {
                    $log[] = [$type, (string)$message];
                    return $manager;
                }
            );
        }

        return $manager;
    }

    public function testExactlyTheListedNumberOfIdsHasNoMoreSuffix(): void
    {
        $text = (new TaxClassReport())->listIds(range(1, 20));

        self::assertStringEndsWith('#20', $text);
        self::assertStringNotContainsString('more', $text);
    }
}
