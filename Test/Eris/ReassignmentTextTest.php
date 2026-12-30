<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Loki\AdminCustomerGroup\Grid\ReassignmentText;
use PHPUnit\Framework\TestCase;

class ReassignmentTextTest extends TestCase
{
    use TestTrait;

    public function testEveryMessageStatesTheCountAndNamesTheDefaultGroup(): void
    {
        $this->forAll(Generators::choose(2, 1000000), Generators::elements(['General', 'Retail "VIP"', '%1 {count}']))
            ->then(function (int $customers, string $name): void {
                $text = new ReassignmentText();
                foreach ([
                    $text->confirmGroup('Group', 9, $customers, $name),
                    $text->confirmSelection($customers, $name),
                    $text->moved($customers, $name),
                ] as $message) {
                    self::assertStringContainsString((string)$customers, $message);
                    self::assertStringContainsString($name, $message);
                }
            });
    }

    public function testTemplateWithSubstitutedCountEqualsTheDirectMessage(): void
    {
        $this->forAll(Generators::choose(2, 1000000))->then(function (int $customers): void {
            $text = new ReassignmentText();
            $many = $text->selectionTemplates('General')['many'];
            self::assertSame(
                $text->confirmSelection($customers, 'General'),
                str_replace(ReassignmentText::COUNT_PLACEHOLDER, (string)$customers, $many)
            );
        });
    }
}
