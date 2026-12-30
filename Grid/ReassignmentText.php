<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

class ReassignmentText
{
    public const COUNT_PLACEHOLDER = '{count}';

    public function confirmGroup(string $code, int|string $id, int $customers, string $defaultGroup): string
    {
        return (string)__(
            'Delete customer group "%1" (ID %2)? %3',
            $code,
            $id,
            $this->willReassign($customers, $defaultGroup)
        );
    }

    public function confirmSelection(int $customers, string $defaultGroup, int|string|null $shown = null): string
    {
        return (string)__(
            'Delete the selected customer groups? %1 Protected groups will be kept.',
            $this->willReassign($customers, $defaultGroup, $shown)
        );
    }

    /**
     * @return array{none: string, one: string, many: string} the "many" text holds COUNT_PLACEHOLDER
     */
    public function selectionTemplates(string $defaultGroup): array
    {
        return [
            'none' => $this->confirmSelection(0, $defaultGroup),
            'one' => $this->confirmSelection(1, $defaultGroup),
            'many' => $this->confirmSelection(2, $defaultGroup, self::COUNT_PLACEHOLDER),
        ];
    }

    public function moved(int $customers, string $defaultGroup): string
    {
        if ($customers === 0) {
            return (string)__('No customers had to be moved.');
        }
        if ($customers === 1) {
            return (string)__('1 customer was moved to the default group "%1".', $defaultGroup);
        }
        return (string)__('%1 customers were moved to the default group "%2".', $customers, $defaultGroup);
    }

    private function willReassign(int $customers, string $defaultGroup, int|string|null $shown = null): string
    {
        if ($customers === 0) {
            return (string)__('No customers need to be reassigned.');
        }
        if ($customers === 1) {
            return (string)__('1 customer will be reassigned to the default group "%1".', $defaultGroup);
        }
        return (string)__(
            '%1 customers will be reassigned to the default group "%2".',
            $shown ?? $customers,
            $defaultGroup
        );
    }
}
