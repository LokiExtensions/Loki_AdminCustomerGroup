<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Loki\AdminCustomerGroup\Form\WebsiteOptions;

class WebsiteLabels
{
    public function __construct(private readonly WebsiteOptions $websiteOptions)
    {
    }

    public function format(string $websiteIds): string
    {
        $names = [];
        foreach ($this->websiteOptions->toOptionArray() as $option) {
            $names[(string)$option['value']] = (string)$option['label'];
        }
        $labels = [];
        foreach (explode(',', $websiteIds) as $websiteId) {
            $websiteId = trim($websiteId, " \f\n\r\t\v\x00");
            if ($websiteId !== '') {
                $labels[] = $names[$websiteId] ?? $websiteId;
            }
        }
        return implode(', ', $labels);
    }
}
