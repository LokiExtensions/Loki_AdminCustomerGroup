<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Support;

use Magento\Customer\Api\Data\GroupExtensionInterface;

/**
 * Magento generates GroupExtensionInterface from the merged extension_attributes.xml. A unit-test bootstrap
 * generates it empty when generated/code has no copy, so a mock cannot configure the methods of this one.
 */
class GroupExtensionDouble implements GroupExtensionInterface
{
    /** @var int[]|null */
    public ?array $excludeWebsiteIds = null;

    public function __construct(?array $excludeWebsiteIds = null)
    {
        $this->excludeWebsiteIds = $excludeWebsiteIds;
    }

    public function getExcludeWebsiteIds()
    {
        return $this->excludeWebsiteIds;
    }

    public function setExcludeWebsiteIds($excludeWebsiteIds)
    {
        $this->excludeWebsiteIds = $excludeWebsiteIds;

        return $this;
    }
}
