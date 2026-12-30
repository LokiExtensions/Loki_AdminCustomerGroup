<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Grid\RequestBudget;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Customer\Test\Fixture\CustomerGroup as GroupFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class MassDeleteControllerTest extends AbstractBackendController
{
    protected $resource = Resources::DELETE;
    protected $uri = 'backend/loki_customer_group/index/massDelete';
    protected $httpMethod = 'POST';

    public function testInvalidFormKeyDoesNotDelete(): void
    {
        $id = $this->createGroup();
        $this->getRequest()->setMethod('POST')->setPostValue([
            'selected' => [$id],
            'form_key' => 'invalid'
        ]);
        $this->dispatch($this->uri);
        self::assertSame($id, (int)$this->_objectManager->get(GroupRepositoryInterface::class)->getById($id)->getId());
    }

    public function testGetCannotDelete(): void
    {
        $id = $this->createGroup();
        $this->getRequest()->setMethod('GET')->setParam('selected', [$id]);
        $this->dispatch($this->uri);
        self::assertSame($id, (int)$this->_objectManager->get(GroupRepositoryInterface::class)->getById($id)->getId());
    }

    public function testMixedSelectionReportsEachResult(): void
    {
        $id = $this->createGroup();
        $this->getRequest()->setMethod('POST')->setPostValue(['selected' => [0, $id]]);
        $this->dispatch($this->uri);
        $this->assertSessionMessages(
            self::equalTo(['Customer group #' . $id . ' was deleted.', 'No customers had to be moved.']),
            MessageInterface::TYPE_SUCCESS
        );
        $this->assertSessionMessages(
            self::equalTo(['Customer group #0: Cannot delete group.']),
            MessageInterface::TYPE_ERROR
        );
        $this->expectException(NoSuchEntityException::class);
        $this->_objectManager->get(GroupRepositoryInterface::class)->getById($id);
    }

    #[DataFixture(GroupFixture::class, as: 'first')]
    #[DataFixture(GroupFixture::class, as: 'second')]
    #[DataFixture(CustomerFixture::class, ['group_id' => '$first.id$'])]
    #[DataFixture(CustomerFixture::class, ['group_id' => '$first.id$'])]
    #[DataFixture(CustomerFixture::class, ['group_id' => '$second.id$'])]
    public function testResultSumsTheMovedCustomersOfEveryDeletedGroup(): void
    {
        $storage = DataFixtureStorageManager::getStorage();
        $ids = [(int)$storage->get('first')->getId(), (int)$storage->get('second')->getId()];
        $this->getRequest()->setMethod('POST')->setPostValue(['selected' => [...$ids, 1]]);
        $this->dispatch($this->uri);
        $this->assertSessionMessages(
            self::equalTo([
                'Customer group #' . $ids[0] . ' was deleted.',
                'Customer group #' . $ids[1] . ' was deleted.',
                '3 customers were moved to the default group &quot;General&quot;.',
            ]),
            MessageInterface::TYPE_SUCCESS
        );
        $this->assertSessionMessages(
            self::equalTo(['Customer group #1: Cannot delete group.']),
            MessageInterface::TYPE_ERROR
        );
    }

    public function testOneRequestDeletesAtMostTheGroupBudgetAndReportsTheRest(): void
    {
        $ids = $this->insertGroups(RequestBudget::MAX_GROUPS + 2);
        $this->getRequest()->setMethod('POST')->setPostValue(['selected' => $ids]);
        $this->dispatch($this->uri);

        $remaining = array_slice($ids, RequestBudget::MAX_GROUPS);
        $this->assertSessionMessages(
            self::equalTo([
                'Not processed (2): #' . implode(', #', $remaining)
                . '. One request deletes at most 500 groups and moves at most 5000 customers; run the action again.',
            ]),
            MessageInterface::TYPE_NOTICE
        );
        self::assertSame($remaining, $this->existingGroups($ids));
    }

    public function testAGroupWithMoreCustomersThanOneRequestMovesIsRefusedAndKept(): void
    {
        $id = $this->createGroup();
        $this->insertCustomers($id, RequestBudget::MAX_CUSTOMERS + 1);
        $this->getRequest()->setMethod('POST')->setPostValue(['selected' => [$id]]);
        $this->dispatch($this->uri);

        $this->assertSessionMessages(
            self::equalTo([
                'Customer group #' . $id . ': It has 5001 customers, more than the 5000 that one request can move '
                . 'to the default group. Move some of them to another group first.',
            ]),
            MessageInterface::TYPE_ERROR
        );
        self::assertSame($id, (int)$this->_objectManager->get(GroupRepositoryInterface::class)->getById($id)->getId());
    }

    private function insertGroups(int $count): array
    {
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();
        $rows = [];
        for ($index = 0; $index < $count; $index++) {
            $rows[] = ['customer_group_code' => sprintf('LokiBudget %04d', $index), 'tax_class_id' => 3];
        }
        $connection->insertMultiple($connection->getTableName('customer_group'), $rows);

        return array_map('intval', $connection->fetchCol(
            $connection->select()->from($connection->getTableName('customer_group'), 'customer_group_id')
                ->where('customer_group_code LIKE ?', 'LokiBudget %')->order('customer_group_id ASC')
        ));
    }

    private function insertCustomers(int $groupId, int $count): void
    {
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();
        $rows = [];
        for ($index = 0; $index < $count; $index++) {
            $rows[] = [
                'website_id' => 1,
                'email' => sprintf('lokibudget-%d-%d@example.com', $groupId, $index),
                'group_id' => $groupId,
                'store_id' => 1,
            ];
        }
        $connection->insertMultiple($connection->getTableName('customer_entity'), $rows);
    }

    private function existingGroups(array $ids): array
    {
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();

        return array_map('intval', $connection->fetchCol(
            $connection->select()->from($connection->getTableName('customer_group'), 'customer_group_id')
                ->where('customer_group_id IN (?)', $ids)->order('customer_group_id ASC')
        ));
    }

    private function createGroup(): int
    {
        $group = $this->_objectManager->get(GroupInterfaceFactory::class)->create();
        $group->setCode('LokiGrid Controller Group');
        $group->setTaxClassId(3);
        return (int)$this->_objectManager->get(GroupRepositoryInterface::class)->save($group)->getId();
    }
}
