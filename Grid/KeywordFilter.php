<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\Api\Filter;
use Magento\Framework\Data\Collection;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\UiComponent\DataProvider\FilterApplierInterface;

class KeywordFilter implements FilterApplierInterface
{
    public function apply(Collection $collection, Filter $filter): void
    {
        $value = $filter->getValue();
        if (!is_string($value) || strlen($value) > 255) {
            throw new LocalizedException(__('Search must be text of at most 255 bytes.'));
        }
        if (!$collection instanceof AbstractDb) {
            throw new \InvalidArgumentException('A database collection is required.');
        }
        $value = trim($value, " \f\n\r\t\v\x00");
        if ($value === '') {
            return;
        }
        $pattern = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value) . '%';
        $collection->addFieldToFilter(
            ['main_table.customer_group_code', 'tax_class_table.class_name'],
            [['like' => $pattern], ['like' => $pattern]]
        );
    }
}
