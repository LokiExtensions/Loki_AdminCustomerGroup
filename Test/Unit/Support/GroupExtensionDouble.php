<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Support;

use Magento\Customer\Api\Data\GroupExtensionInterface;

/**
 * Magento generates GroupExtensionInterface from the extension_attributes.xml files of the running environment.
 * Depending on generated/code and on the test dummies of the integration framework it has no methods at all or
 * more than the two used here, so neither a mock nor a hand-written class can implement it in every environment.
 */
class GroupExtensionDouble
{
    private const CLASS_NAME = 'Loki\AdminCustomerGroup\Test\Unit\Support\GeneratedGroupExtension';

    public static function create(?array $excludeWebsiteIds = null): GroupExtensionInterface
    {
        if (!class_exists(self::CLASS_NAME, false)) {
            $others = '';
            foreach ((new \ReflectionClass(GroupExtensionInterface::class))->getMethods() as $method) {
                if (!in_array($method->getName(), ['getExcludeWebsiteIds', 'setExcludeWebsiteIds'], true)) {
                    $others .= 'public function ' . $method->getName() . '(...$arguments) { return null; }';
                }
            }
            eval(
                'namespace Loki\AdminCustomerGroup\Test\Unit\Support;'
                . 'class GeneratedGroupExtension implements \\' . GroupExtensionInterface::class . ' {'
                . 'private ?array $ids;'
                . 'public function __construct(?array $ids = null) { $this->ids = $ids; }'
                . 'public function getExcludeWebsiteIds() { return $this->ids; }'
                . 'public function setExcludeWebsiteIds($excludeWebsiteIds) { $this->ids = $excludeWebsiteIds; return $this; }'
                . $others
                . '}'
            );
        }
        return (new \ReflectionClass(self::CLASS_NAME))->newInstance($excludeWebsiteIds);
    }
}
