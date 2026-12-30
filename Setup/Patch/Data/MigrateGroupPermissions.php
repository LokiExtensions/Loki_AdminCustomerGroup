<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Setup\Patch\Data;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class MigrateGroupPermissions implements DataPatchInterface
{
    private const PARENT_RESOURCE = 'Magento_Customer::group';

    public function __construct(private readonly ModuleDataSetupInterface $moduleDataSetup)
    {
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }

    public function apply(): self
    {
        $this->moduleDataSetup->startSetup();
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('authorization_rule');
        foreach ([Resources::VIEW, Resources::SAVE, Resources::DELETE] as $resource) {
            $existing = $connection->select()
                ->from(['child' => $table], ['rule_id'])
                ->where('child.role_id = parent.role_id')
                ->where('child.resource_id = ?', $resource);
            $select = $connection->select()
                ->from(['parent' => $table], [
                    'role_id',
                    'resource_id' => new \Zend_Db_Expr($connection->quote($resource)),
                    'privileges',
                    'permission',
                ])
                ->where('parent.resource_id = ?', self::PARENT_RESOURCE)
                ->where('NOT EXISTS ?', $existing);
            $connection->query(
                $connection->insertFromSelect($select, $table, ['role_id', 'resource_id', 'privileges', 'permission'])
            );
        }
        $this->moduleDataSetup->endSetup();
        return $this;
    }
}
