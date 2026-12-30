<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Customer\Api\GroupManagementInterface;
use Magento\Customer\Model\GroupManagement;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoresConfig;

class DefaultGroups
{
    public function __construct(
        private readonly GroupManagementInterface $groupManagement,
        private readonly StoresConfig $storesConfig
    ) {
    }

    public function getName(): string
    {
        try {
            return (string)$this->groupManagement->getDefaultGroup()->getCode();
        } catch (NoSuchEntityException) {
            return (string)__('(not configured)');
        }
    }

    /**
     * @return int[] groups that core refuses to delete: NOT LOGGED IN and the default group of any store
     */
    public function getProtectedIds(): array
    {
        $configured = $this->storesConfig->getStoresConfigByPath(GroupManagement::XML_PATH_DEFAULT_ID);
        $ids = array_map('intval', array_values($configured));
        $ids[] = GroupManagement::NOT_LOGGED_IN_ID;
        sort($ids);
        return array_values(array_unique($ids));
    }
}
