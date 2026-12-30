<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Loki\AdminComponents\UiComponent\ListingLoader;
use Magento\Customer\Model\ResourceModel\Group\Grid\Collection;
use Magento\Framework\DB\Select;

class FilteredCollection
{
    public function __construct(
        private readonly ListingLoader $listingLoader,
        private readonly QueryParameters $queryParameters
    ) {
    }

    public function get(array $params): Collection
    {
        $listing = $this->listingLoader->load(
            'loki_customer_group_listing',
            $this->queryParameters->normalize($params),
            'loki_customer_group/index'
        );
        $collection = $listing->getContext()->getDataProvider()->getSearchResult();
        if (!$collection instanceof Collection) {
            throw new \UnexpectedValueException('Unexpected customer group collection.');
        }
        return $collection;
    }

    public function getIds(array $params, array $excludedIds, int $limit): array
    {
        $collection = $this->get($params);
        if ($excludedIds !== []) {
            $collection->addFieldToFilter('main_table.customer_group_id', ['nin' => $excludedIds]);
        }

        $select = clone $collection->getSelect();
        $select->reset(Select::ORDER);
        $select->reset(Select::LIMIT_COUNT);
        $select->reset(Select::LIMIT_OFFSET);
        $select->reset(Select::COLUMNS);
        $select->columns('customer_group_id', 'main_table');
        $select->limit($limit);

        return $collection->getConnection()->fetchCol($select);
    }
}
