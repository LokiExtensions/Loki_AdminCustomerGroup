<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Group;

use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Customer\Model\ResourceModel\Group\CollectionFactory as GroupCollectionFactory;
use Magento\Framework\Exception\State\InvalidTransitionException;
use Magento\Framework\Exception\LocalizedException;

class GroupDuplicator
{
    public const MAX_RACE_RETRIES = 5;

    public function __construct(
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly GroupSaver $groupSaver,
        private readonly DuplicateName $duplicateName,
        private readonly GroupCollectionFactory $collectionFactory
    ) {
    }

    /**
     * Copies the tax class and the excluded websites of a group under a new name; callers check the save permission.
     */
    public function duplicate(int $id): GroupInterface
    {
        $source = $this->groupRepository->getById($id);
        $websites = $id === 0 ? [] : ($source->getExtensionAttributes()?->getExcludeWebsiteIds() ?? []);
        $taken = $this->takenNames((string)$source->getCode());
        for ($try = 0; $try < self::MAX_RACE_RETRIES; $try++) {
            $name = $this->duplicateName->generate((string)$source->getCode(), $taken);
            try {
                return $this->groupSaver->save(null, $name, $source->getTaxClassId(), $websites);
            } catch (InvalidTransitionException) {
                $taken[] = $name;
            }
        }

        throw new LocalizedException(__('A unique name for the copy could not be found.'));
    }

    /**
     * One bounded query for the names a copy of this group could get; the repository stays the authority on
     * uniqueness, so a name created in the meantime is still caught when saving.
     *
     * @return string[]
     */
    private function takenNames(string $code): array
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('customer_group_code', ['in' => $this->duplicateName->candidates($code)]);
        $collection->setPageSize(DuplicateName::MAX_ATTEMPTS);

        return array_map('strval', $collection->getColumnValues('customer_group_code'));
    }
}
