<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Group\GroupDuplicator;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * A rejected save rolls back its own transaction, which poisons the outer transaction of DbIsolation.
 */
#[AppArea('adminhtml')]
#[DbIsolation(false)]
class DuplicateClashTest extends AbstractBackendController
{
    protected $resource = Resources::SAVE;
    protected $uri = 'backend/loki_customer_group/index/duplicate';
    protected $httpMethod = 'POST';

    protected function tearDown(): void
    {
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();
        $connection->delete($connection->getTableName('customer_group'), ['customer_group_code LIKE ?' => '%LokiClash%']);
        parent::tearDown();
    }

    public function testClashWithTheFirstNameGivesTheNumberedName(): void
    {
        $id = $this->createGroup('LokiClash Source');
        $this->createGroup('Copy of LokiClash Source');
        $this->getRequest()->setMethod('POST')->setPostValue(['id' => $id]);
        $this->dispatch($this->uri);

        $copy = $this->findByCode('Copy of LokiClash Source (2)');
        self::assertNotNull($copy);
        $this->assertSessionMessages(
            self::equalTo(['Customer group &quot;Copy of LokiClash Source (2)&quot; (ID ' . $copy . ') was created as a copy.']),
            MessageInterface::TYPE_SUCCESS
        );
    }

    public function testClashesAreRetriedUpToTheBound(): void
    {
        $id = $this->createGroup('LokiClash Bounded');
        $this->createGroup('Copy of LokiClash Bounded');
        for ($number = 2; $number <= GroupDuplicator::MAX_NAME_CLASHES; $number++) {
            $this->createGroup('Copy of LokiClash Bounded (' . $number . ')');
        }
        $this->getRequest()->setMethod('POST')->setPostValue(['id' => $id]);
        $this->dispatch($this->uri);

        self::assertNull($this->findByCode('Copy of LokiClash Bounded (' . (GroupDuplicator::MAX_NAME_CLASHES + 1) . ')'));
        $this->assertSessionMessages(
            self::equalTo(['A unique name for the copy could not be found.']),
            MessageInterface::TYPE_ERROR
        );
    }

    private function findByCode(string $code): ?int
    {
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();
        $id = $connection->fetchOne(
            $connection->select()->from($connection->getTableName('customer_group'), 'customer_group_id')
                ->where('customer_group_code = ?', $code)
        );
        return $id === false ? null : (int)$id;
    }

    private function createGroup(string $code): int
    {
        $group = $this->_objectManager->get(GroupInterfaceFactory::class)->create();
        $group->setCode($code);
        $group->setTaxClassId(3);
        return (int)$this->_objectManager->get(GroupRepositoryInterface::class)->save($group)->getId();
    }
}
