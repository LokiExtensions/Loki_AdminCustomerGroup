<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Acl;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class AclSplitTest extends TestCase
{
    public function testChildrenAreNestedUnderTheNativeCustomerGroupResource(): void
    {
        $tree = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()
            ->get(\Magento\Framework\Acl\AclResource\ProviderInterface::class)->getAclResources();
        $path = $this->findPath($tree, Resources::SAVE);
        self::assertSame(
            ['Magento_Backend::admin', 'Magento_Customer::customer', 'Magento_Customer::group', Resources::SAVE],
            $path
        );
        self::assertSame(array_slice($path, 0, 3), array_slice($this->findPath($tree, Resources::VIEW), 0, 3));
        self::assertSame(array_slice($path, 0, 3), array_slice($this->findPath($tree, Resources::DELETE), 0, 3));
    }

    public function testPartialRoleStoredBeforeTheSplitLosesTheChildrenUntilMigrated(): void
    {
        $roleId = LimitedAdmin::createRole(LimitedAdmin::PARENT_RESOURCES, true);
        foreach ([Resources::VIEW, Resources::SAVE, Resources::DELETE] as $resource) {
            self::assertNull(LimitedAdmin::permission($roleId, $resource));
            self::assertFalse(LimitedAdmin::isAllowed($roleId, $resource), $resource);
        }
        self::assertTrue(LimitedAdmin::isAllowed($roleId, 'Magento_Customer::group'));
    }

    public function testMigrationGrantsEveryChildToRolesAllowedTheNativeResource(): void
    {
        $roleId = LimitedAdmin::createRole(LimitedAdmin::PARENT_RESOURCES, true);
        $deniedRoleId = LimitedAdmin::createRole(['Magento_Backend::admin', 'Magento_Customer::customer'], true);
        $this->applyMigration();
        foreach ([Resources::VIEW, Resources::SAVE, Resources::DELETE] as $resource) {
            self::assertSame('allow', LimitedAdmin::permission($roleId, $resource));
            self::assertTrue(LimitedAdmin::isAllowed($roleId, $resource), $resource);
            self::assertSame('deny', LimitedAdmin::permission($deniedRoleId, $resource));
            self::assertFalse(LimitedAdmin::isAllowed($deniedRoleId, $resource), $resource);
        }
    }

    public function testMigrationKeepsExplicitChildRowsAndIsIdempotent(): void
    {
        $roleId = LimitedAdmin::createRole([...LimitedAdmin::PARENT_RESOURCES, Resources::VIEW]);
        $this->applyMigration();
        $this->applyMigration();
        self::assertSame('allow', LimitedAdmin::permission($roleId, Resources::VIEW));
        self::assertSame('deny', LimitedAdmin::permission($roleId, Resources::SAVE));
        self::assertSame('deny', LimitedAdmin::permission($roleId, Resources::DELETE));
        self::assertSame(1, LimitedAdmin::countRows($roleId, Resources::VIEW));
        self::assertSame(1, LimitedAdmin::countRows($roleId, Resources::SAVE));
    }

    public function testRoleWithoutTheParentResourceHasNoChild(): void
    {
        $roleId = LimitedAdmin::createRole(['Magento_Backend::admin', 'Magento_Customer::customer'], true);
        foreach ([Resources::VIEW, Resources::SAVE, Resources::DELETE] as $resource) {
            self::assertFalse(LimitedAdmin::isAllowed($roleId, $resource), $resource);
        }
    }

    public function testExplicitDenyRowsRestrictTheChildrenDespiteTheParent(): void
    {
        $roleId = LimitedAdmin::createRole([...LimitedAdmin::PARENT_RESOURCES, Resources::VIEW]);
        self::assertSame('deny', LimitedAdmin::permission($roleId, Resources::SAVE));
        self::assertSame('deny', LimitedAdmin::permission($roleId, Resources::DELETE));
        self::assertTrue(LimitedAdmin::isAllowed($roleId, 'Magento_Customer::group'));
        self::assertTrue(LimitedAdmin::isAllowed($roleId, Resources::VIEW));
        self::assertFalse(LimitedAdmin::isAllowed($roleId, Resources::SAVE));
        self::assertFalse(LimitedAdmin::isAllowed($roleId, Resources::DELETE));
    }

    public function testDeleteCanBeGrantedWithoutSave(): void
    {
        $roleId = LimitedAdmin::createRole([...LimitedAdmin::PARENT_RESOURCES, Resources::VIEW, Resources::DELETE]);
        self::assertFalse(LimitedAdmin::isAllowed($roleId, Resources::SAVE));
        self::assertTrue(LimitedAdmin::isAllowed($roleId, Resources::DELETE));
    }

    private function applyMigration(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $objectManager->create(\Loki\AdminCustomerGroup\Setup\Patch\Data\MigrateGroupPermissions::class)->apply();
        $objectManager->get(\Magento\Framework\Acl\Builder::class)->resetRuntimeAcl();
        $objectManager->get(\Magento\Framework\Acl\Data\CacheInterface::class)->clean();
    }

    private function findPath(array $nodes, string $id, array $path = []): array
    {
        foreach ($nodes as $node) {
            $current = [...$path, $node['id']];
            if ($node['id'] === $id) {
                return $current;
            }
            $found = $this->findPath($node['children'] ?? [], $id, $current);
            if ($found !== []) {
                return $found;
            }
        }
        return [];
    }
}
