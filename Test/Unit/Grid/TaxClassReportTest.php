<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\IdList;
use Loki\AdminCustomerGroup\Grid\TaxClassReport;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\TestCase;

class TaxClassReportTest extends TestCase
{
    public function testReportsSuccessNoticeAndErrorsSeparately(): void
    {
        $log = [];
        $manager = $this->manager($log);

        (new TaxClassReport(new IdList()))->addMessages($manager, [
            'changed' => [5, 6, 7],
            'unchanged' => [8],
            'failed' => [9 => 'Input error.'],
            'skipped' => [],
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
        (new TaxClassReport(new IdList()))->addMessages($this->manager($log), [
            'changed' => [5],
            'unchanged' => [],
            'failed' => [],
            'skipped' => [],
            'taxClass' => 'Wholesale',
        ]);

        self::assertSame([['success', 'Customer group #5 now uses the tax class "Wholesale".']], $log);
    }

    public function testSkippedGroupsAreReportedWithTheBudgetAndHowToContinue(): void
    {
        $log = [];
        (new TaxClassReport(new IdList()))->addMessages($this->manager($log), [
            'changed' => [],
            'unchanged' => [],
            'failed' => [],
            'skipped' => [501, 502],
            'taxClass' => 'Wholesale',
        ]);

        self::assertSame([[
            'notice',
            'Not processed (2): #501, #502. One request changes at most 500 groups; run the action again.'
        ]], $log);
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
}
