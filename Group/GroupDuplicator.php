<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Group;

use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\State\InvalidTransitionException;
use Magento\Framework\Exception\LocalizedException;

class GroupDuplicator
{
    public const MAX_NAME_CLASHES = 10;

    public function __construct(
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly GroupSaver $groupSaver,
        private readonly DuplicateName $duplicateName
    ) {
    }

    /**
     * Copies the tax class and the excluded websites of a group under a new name; callers check the save permission.
     */
    public function duplicate(int $id): GroupInterface
    {
        $source = $this->groupRepository->getById($id);
        $websites = $id === 0 ? [] : ($source->getExtensionAttributes()?->getExcludeWebsiteIds() ?? []);
        $taken = [];
        for ($try = 0; $try < self::MAX_NAME_CLASHES; $try++) {
            $name = $this->duplicateName->generate((string)$source->getCode(), $taken);
            try {
                return $this->groupSaver->save(null, $name, $source->getTaxClassId(), $websites);
            } catch (InvalidTransitionException) {
                $taken[] = $name;
            }
        }

        throw new LocalizedException(__('A unique name for the copy could not be found.'));
    }
}
