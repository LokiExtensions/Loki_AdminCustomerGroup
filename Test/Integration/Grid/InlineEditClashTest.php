<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * A rejected save rolls back its own transaction, which poisons the outer transaction of DbIsolation.
 */
#[AppArea('adminhtml')]
#[DbIsolation(false)]
class InlineEditClashTest extends AbstractBackendController
{
    protected $resource = Resources::SAVE;
    protected $uri = 'backend/loki_customer_group/index/inlineEdit';
    protected $httpMethod = 'POST';

    protected function tearDown(): void
    {
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();
        $connection->delete($connection->getTableName('customer_group'), ['customer_group_code LIKE ?' => '%LokiInlineClash%']);
        parent::tearDown();
    }

    public function testRenamingToAnExistingNameIsReportedAndKeepsTheName(): void
    {
        $this->createGroup('LokiInlineClash Taken');
        $id = $this->createGroup('LokiInlineClash Other');
        $this->getRequest()->setMethod('POST')->setPostValue(['items' => [$id => ['customer_group_code' => 'LokiInlineClash Taken']]]);
        $this->dispatch($this->uri);

        $result = json_decode((string)$this->getResponse()->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($result['error']);
        self::assertSame(['[ID: ' . $id . '] Customer Group already exists.'], $result['messages']);
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();
        self::assertSame(
            'LokiInlineClash Other',
            $connection->fetchOne(
                $connection->select()->from($connection->getTableName('customer_group'), 'customer_group_code')
                    ->where('customer_group_id = ?', $id)
            )
        );
    }

    private function createGroup(string $code): int
    {
        $group = $this->_objectManager->get(GroupInterfaceFactory::class)->create();
        $group->setCode($code);
        $group->setTaxClassId(3);

        return (int)$this->_objectManager->get(GroupRepositoryInterface::class)->save($group)->getId();
    }
}
