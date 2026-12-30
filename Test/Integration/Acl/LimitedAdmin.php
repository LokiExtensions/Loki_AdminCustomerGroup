<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Acl;

use Magento\Authorization\Model\Acl\Role\Group;
use Magento\Authorization\Model\Role;
use Magento\Authorization\Model\RoleFactory;
use Magento\Authorization\Model\RulesFactory;
use Magento\Framework\Acl\Builder;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\User\Model\UserFactory;

class LimitedAdmin
{
    public const PASSWORD = 'LokiLimited123!x';
    public const PARENT_RESOURCES = ['Magento_Backend::admin', 'Magento_Customer::customer', 'Magento_Customer::group'];

    public static function createRole(array $resources, bool $legacy = false): int
    {
        $objectManager = Bootstrap::getObjectManager();
        $role = $objectManager->get(RoleFactory::class)->create();
        $role->setRoleName('Loki limited ' . bin2hex(random_bytes(4)))
            ->setUserType(\Magento\Authorization\Model\UserContextInterface::USER_TYPE_ADMIN)
            ->setUserId(0)
            ->setRoleType(Group::ROLE_TYPE)
            ->setPid(0);
        $role->save();
        $objectManager->get(RulesFactory::class)->create()
            ->setRoleId($role->getId())
            ->setResources($resources)
            ->saveRel();
        if ($legacy) {
            $connection = $objectManager->get(ResourceConnection::class)->getConnection();
            $connection->delete(
                $connection->getTableName('authorization_rule'),
                ['role_id = ?' => (int)$role->getId(), 'resource_id LIKE ?' => 'Loki_AdminCustomerGroup::%']
            );
        }
        $objectManager->get(Builder::class)->resetRuntimeAcl();
        return (int)$role->getId();
    }

    public static function createUser(int $roleId): string
    {
        $username = 'loki_limited_' . bin2hex(random_bytes(4));
        $user = Bootstrap::getObjectManager()->get(UserFactory::class)->create();
        $user->setData([
            'username' => $username,
            'firstname' => 'Loki',
            'lastname' => 'Limited',
            'email' => $username . '@example.com',
            'password' => self::PASSWORD,
            'is_active' => 1,
            'role_id' => $roleId,
        ]);
        $user->save();
        return $username;
    }

    public static function permission(int $roleId, string $resource): ?string
    {
        $connection = Bootstrap::getObjectManager()->get(ResourceConnection::class)->getConnection();
        $permission = $connection->fetchOne(
            $connection->select()
                ->from($connection->getTableName('authorization_rule'), 'permission')
                ->where('role_id = ?', $roleId)
                ->where('resource_id = ?', $resource)
        );
        return $permission === false ? null : (string)$permission;
    }

    public static function countRows(int $roleId, string $resource): int
    {
        $connection = Bootstrap::getObjectManager()->get(ResourceConnection::class)->getConnection();
        return (int)$connection->fetchOne(
            $connection->select()
                ->from($connection->getTableName('authorization_rule'), 'COUNT(*)')
                ->where('role_id = ?', $roleId)
                ->where('resource_id = ?', $resource)
        );
    }

    public static function isAllowed(int $roleId, string $resource): bool
    {
        return Bootstrap::getObjectManager()->get(Builder::class)->getAcl()->isAllowed((string)$roleId, $resource);
    }
}
