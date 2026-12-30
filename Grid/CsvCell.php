<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

class CsvCell
{
    public function sanitize(string $value): string
    {
        return preg_match('/^(?:[\x00-\x20]*[=+\-@]|[\t\r\n])/', $value) === 1 ? "'" . $value : $value;
    }
}
