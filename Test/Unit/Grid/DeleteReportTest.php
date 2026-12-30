<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\DefaultGroups;
use Loki\AdminCustomerGroup\Grid\DeleteReport;
use Loki\AdminCustomerGroup\Grid\IdList;
use Loki\AdminCustomerGroup\Grid\ReassignmentText;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\TestCase;

class DeleteReportTest extends TestCase
{
    public function testReportsEachGroupAndTheMovedCustomersOnce(): void
    {
        $success = [];
        $errors = [];
        $manager = $this->createMock(ManagerInterface::class);
        $manager->method('addSuccessMessage')->willReturnCallback(
            function ($message) use (&$success, $manager) {
                $success[] = (string)$message;
                return $manager;
            }
        );
        $manager->method('addErrorMessage')->willReturnCallback(
            function ($message) use (&$errors, $manager) {
                $errors[] = (string)$message;
                return $manager;
            }
        );

        $this->createReport()->addMessages($manager, [
            'deleted' => [6, 8],
            'rejected' => [0 => 'Cannot delete group.'],
            'skipped' => [],
            'moved' => 5,
        ]);

        self::assertSame([
            'Customer group #6 was deleted.',
            'Customer group #8 was deleted.',
            '5 customers were moved to the default group "General".',
        ], $success);
        self::assertSame(['Customer group #0: Cannot delete group.'], $errors);
    }

    public function testNothingDeletedMeansNoMovedMessage(): void
    {
        $manager = $this->createMock(ManagerInterface::class);
        $manager->expects(self::never())->method('addSuccessMessage');
        $manager->expects(self::once())->method('addErrorMessage');

        $this->createReport()->addMessages($manager, ['deleted' => [], 'rejected' => [0 => 'No'], 'skipped' => [], 'moved' => 0]);
    }

    public function testSkippedGroupsAreReportedWithTheBudgetAndHowToContinue(): void
    {
        $notices = [];
        $manager = $this->createMock(ManagerInterface::class);
        $manager->method('addNoticeMessage')->willReturnCallback(
            function ($message) use (&$notices, $manager) {
                $notices[] = (string)$message;
                return $manager;
            }
        );

        $this->createReport()->addMessages($manager, [
            'deleted' => [],
            'rejected' => [],
            'skipped' => [8, 9],
            'moved' => 0,
        ]);

        self::assertSame([
            'Not processed (2): #8, #9. One request deletes at most 500 groups and moves at most 5000 customers; '
            . 'run the action again.'
        ], $notices);
    }

    private function createReport(): DeleteReport
    {
        $defaults = $this->createStub(DefaultGroups::class);
        $defaults->method('getName')->willReturn('General');

        return new DeleteReport(new ReassignmentText(), $defaults, new IdList());
    }
}
