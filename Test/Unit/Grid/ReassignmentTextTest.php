<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\ReassignmentText;
use PHPUnit\Framework\TestCase;

class ReassignmentTextTest extends TestCase
{
    public function testGroupConfirmationNamesTheGroupTheCountAndTheDefaultGroup(): void
    {
        $text = new ReassignmentText();
        self::assertSame(
            'Delete customer group "Wholesale" (ID 5)? 3 customers will be reassigned to the default group "General".',
            $text->confirmGroup('Wholesale', 5, 3, 'General')
        );
        self::assertSame(
            'Delete customer group "Wholesale" (ID 5)? 1 customer will be reassigned to the default group "General".',
            $text->confirmGroup('Wholesale', '5', 1, 'General')
        );
        self::assertSame(
            'Delete customer group "Wholesale" (ID 5)? No customers need to be reassigned.',
            $text->confirmGroup('Wholesale', 5, 0, 'General')
        );
    }

    public function testSelectionConfirmationKeepsTheProtectedGroupsNote(): void
    {
        $text = new ReassignmentText();
        self::assertSame(
            'Delete the selected customer groups? 12 customers will be reassigned to the default group "General".'
                . ' Protected groups will be kept.',
            $text->confirmSelection(12, 'General')
        );
    }

    public function testSelectionTemplatesCoverNoneOneAndManyWithAPlaceholder(): void
    {
        $templates = (new ReassignmentText())->selectionTemplates('General');
        self::assertSame(['none', 'one', 'many'], array_keys($templates));
        self::assertStringContainsString('No customers need to be reassigned.', $templates['none']);
        self::assertStringContainsString('1 customer will be reassigned', $templates['one']);
        self::assertStringContainsString('{count} customers will be reassigned', $templates['many']);
        self::assertSame(
            (new ReassignmentText())->confirmSelection(7, 'General'),
            str_replace(ReassignmentText::COUNT_PLACEHOLDER, '7', $templates['many'])
        );
    }

    public function testMovedMessagesStateTheNumberOfCustomers(): void
    {
        $text = new ReassignmentText();
        self::assertSame('No customers had to be moved.', $text->moved(0, 'General'));
        self::assertSame('1 customer was moved to the default group "General".', $text->moved(1, 'General'));
        self::assertSame('25 customers were moved to the default group "General".', $text->moved(25, 'General'));
    }
}
