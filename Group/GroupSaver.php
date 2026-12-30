<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Group;

use Loki\AdminCustomerGroup\Form\WebsiteOptions;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Magento\Customer\Api\Data\GroupExtensionInterfaceFactory;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Customer\Model\GroupManagement;
use Magento\Framework\Exception\LocalizedException;

class GroupSaver
{
    public function __construct(
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly GroupInterfaceFactory $groupFactory,
        private readonly GroupExtensionInterfaceFactory $extensionFactory,
        private readonly WebsiteOptions $websiteOptions,
        private readonly SelectedIds $selectedIds
    ) {
    }

    /**
     * Validates and saves a group; callers check the save permission.
     *
     * @param int|null $id null creates a group; the name of group 0 is never changed
     * @param mixed $websites excluded website IDs; null leaves the exclusions of an existing group as they are
     */
    public function save(?int $id, mixed $code, mixed $taxClassId, mixed $websites = null): GroupInterface
    {
        $group = $id === null ? $this->groupFactory->create() : $this->groupRepository->getById($id);
        $code = $id === 0 ? $group->getCode() : $code;
        $trimmedCode = is_string($code) ? trim($code, " \f\n\r\t\v\x00") : '';
        if ($trimmedCode === '' || mb_strlen($trimmedCode) > GroupManagement::GROUP_CODE_MAX_LENGTH) {
            throw new LocalizedException(__(
                'Enter a valid customer group name of at most %1 characters.',
                GroupManagement::GROUP_CODE_MAX_LENGTH
            ));
        }
        $taxClass = $this->selectedIds->parse($taxClassId);
        if ($taxClass === null || $taxClass === 0) {
            throw new LocalizedException(__('Select a customer tax class.'));
        }
        if ($websites !== null) {
            $extension = $group->getExtensionAttributes() ?? $this->extensionFactory->create();
            $extension->setExcludeWebsiteIds($this->validateWebsites($websites));
            $group->setExtensionAttributes($extension);
        }
        $group->setCode($trimmedCode);
        $group->setTaxClassId($taxClass);

        return $this->groupRepository->save($group);
    }

    private function validateWebsites(mixed $websites): array
    {
        if (!is_array($websites)) {
            throw new LocalizedException(__('Invalid excluded websites.'));
        }
        $allowed = array_column($this->websiteOptions->toOptionArray(), 'value');
        $ids = [];
        foreach ($websites as $website) {
            $websiteId = $this->selectedIds->parse($website);
            if ($websiteId === null || !in_array($websiteId, $allowed, true)) {
                throw new LocalizedException(__('Invalid excluded website.'));
            }
            $ids[] = $websiteId;
        }

        return array_values(array_unique($ids));
    }
}
