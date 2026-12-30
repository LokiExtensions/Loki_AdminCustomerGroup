<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Setup\Patch\Data;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Setup\Patch\Data\MigrateGroupPermissions;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use PHPUnit\Framework\TestCase;

class MigrateGroupPermissionsTest extends TestCase
{
    public function testHasNoDependenciesAndNoAliases(): void
    {
        $patch = new MigrateGroupPermissions($this->createStub(ModuleDataSetupInterface::class));

        self::assertSame([], MigrateGroupPermissions::getDependencies());
        self::assertSame([], $patch->getAliases());
    }

    public function testCopiesTheLegacyGroupRuleToEachNewResourceInsideASetupBracket(): void
    {
        $events = [];
        $wheres = [];
        $froms = [];
        $selectFactory = function (string $name) use (&$wheres, &$froms): Select {
            $select = $this->createMock(Select::class);
            $select->method('from')->willReturnCallback(
                function (mixed $table, mixed $columns) use (&$froms, $name, $select) {
                    $froms[$name] = [$table, $columns];
                    return $select;
                }
            );
            $select->method('where')->willReturnCallback(
                function (string $condition, mixed $value = null) use (&$wheres, $name, $select) {
                    $wheres[$name][] = [$condition, $value];
                    return $select;
                }
            );
            return $select;
        };
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('quote')->willReturnCallback(static fn (string $value): string => "'" . $value . "'");
        $selects = [];
        $connection->method('select')->willReturnCallback(
            function () use (&$selects, $selectFactory) {
                $name = 'select' . count($selects);
                return $selects[] = $selectFactory($name);
            }
        );
        $connection->expects(self::exactly(3))->method('insertFromSelect')->willReturnCallback(
            static function (Select $select, string $table, array $columns) use (&$events): string {
                self::assertSame('authorization_rule_prefixed', $table);
                self::assertSame(['role_id', 'resource_id', 'privileges', 'permission'], $columns);
                $events[] = 'insert';
                return 'INSERT';
            }
        );
        $queries = [];
        $connection->expects(self::exactly(3))->method('query')->willReturnCallback(
            function (string $sql) use (&$queries, &$events) {
                $queries[] = $sql;
                $events[] = 'query';
                return $this->createStub(\Zend_Db_Statement_Interface::class);
            }
        );
        $setup = $this->createMock(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->with('authorization_rule')->willReturn('authorization_rule_prefixed');
        $setup->expects(self::once())->method('startSetup')->willReturnCallback(function () use (&$events) {
            $events[] = 'start';
        });
        $setup->expects(self::once())->method('endSetup')->willReturnCallback(function () use (&$events) {
            $events[] = 'end';
        });

        $patch = new MigrateGroupPermissions($setup);
        self::assertSame($patch, $patch->apply());

        self::assertSame(['INSERT', 'INSERT', 'INSERT'], $queries);
        self::assertSame(
            ['start', 'insert', 'query', 'insert', 'query', 'insert', 'query', 'end'],
            $events
        );
        $resources = [Resources::VIEW, Resources::SAVE, Resources::DELETE];
        foreach ($resources as $index => $resource) {
            $existing = $wheres['select' . ($index * 2)];
            $copy = $wheres['select' . ($index * 2 + 1)];
            self::assertSame([['child' => 'authorization_rule_prefixed'], ['rule_id']], $froms['select' . ($index * 2)]);
            [$parentTable, $parentColumns] = $froms['select' . ($index * 2 + 1)];
            self::assertSame(['parent' => 'authorization_rule_prefixed'], $parentTable);
            self::assertSame(['role_id', 'privileges', 'permission'], array_values(array_filter($parentColumns, 'is_string')));
            self::assertSame(3, count(array_filter($parentColumns, 'is_string')));
            self::assertSame("'" . $resource . "'", (string)$parentColumns['resource_id']);
            self::assertContains(['child.resource_id = ?', $resource], $existing);
            self::assertContains(['child.role_id = parent.role_id', null], $existing);
            self::assertContains(['parent.resource_id = ?', 'Magento_Customer::group'], $copy);
            self::assertSame('NOT EXISTS ?', $copy[1][0]);
        }
    }
}
