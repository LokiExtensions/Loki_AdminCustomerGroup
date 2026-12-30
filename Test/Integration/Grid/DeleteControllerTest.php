<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Loki\AdminCustomerGroup\Acl\Resources;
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
class DeleteControllerTest extends AbstractBackendController
{
    protected $resource = Resources::DELETE;
    protected $uri = 'backend/loki_customer_group/index/delete';
    protected $httpMethod = 'POST';

    public function testInvalidFormKeyDoesNotDelete(): void
    {
        $id = $this->createGroup();
        $this->getRequest()->setMethod('POST')->setPostValue(['id' => $id, 'form_key' => 'invalid']);
        $this->dispatch($this->uri);
        self::assertSame($id, (int)$this->getRepository()->getById($id)->getId());
    }

    public function testGetCannotDelete(): void
    {
        $id = $this->createGroup();
        $this->getRequest()->setMethod('GET')->setParam('id', $id);
        $this->dispatch($this->uri);
        self::assertSame($id, (int)$this->getRepository()->getById($id)->getId());
    }

    public function testPostDeletesTheGroupAndReportsIt(): void
    {
        $id = $this->createGroup();
        $this->getRequest()->setMethod('POST')->setPostValue(['id' => $id]);
        $this->dispatch($this->uri);
        $this->assertSessionMessages(
            self::equalTo([
                'Customer group #' . $id . ' was deleted.',
                'No customers had to be moved.',
            ]),
            MessageInterface::TYPE_SUCCESS
        );
        $this->expectException(NoSuchEntityException::class);
        $this->getRepository()->getById($id);
    }

    #[DataFixture(GroupFixture::class, as: 'group')]
    #[DataFixture(CustomerFixture::class, ['group_id' => '$group.id$'], as: 'first')]
    #[DataFixture(CustomerFixture::class, ['group_id' => '$group.id$'], as: 'second')]
    public function testResultStatesHowManyCustomersWereMovedToTheDefaultGroup(): void
    {
        $storage = DataFixtureStorageManager::getStorage();
        $id = (int)$storage->get('group')->getId();
        $this->getRequest()->setMethod('POST')->setPostValue(['id' => $id]);
        $this->dispatch($this->uri);
        $this->assertSessionMessages(
            self::equalTo([
                'Customer group #' . $id . ' was deleted.',
                '2 customers were moved to the default group &quot;General&quot;.',
            ]),
            MessageInterface::TYPE_SUCCESS
        );
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();
        self::assertSame(
            ['1', '1'],
            $connection->fetchCol(
                $connection->select()->from($connection->getTableName('customer_entity'), 'group_id')
                    ->where('entity_id IN (?)', [(int)$storage->get('first')->getId(), (int)$storage->get('second')->getId()])
            )
        );
    }

    public function testProtectedGroupIsRejected(): void
    {
        $this->getRequest()->setMethod('POST')->setPostValue(['id' => 0]);
        $this->dispatch($this->uri);
        $this->assertSessionMessages(
            self::equalTo(['Customer group #0: Cannot delete group.']),
            MessageInterface::TYPE_ERROR
        );
        self::assertSame(0, (int)$this->getRepository()->getById(0)->getId());
    }

    public function testInvalidIdentifierIsRejected(): void
    {
        $this->getRequest()->setMethod('POST')->setPostValue(['id' => ['1', '2']]);
        $this->dispatch($this->uri);
        $this->assertSessionMessages(
            self::equalTo(['Invalid customer group identifier.']),
            MessageInterface::TYPE_ERROR
        );
    }

    private function getRepository(): GroupRepositoryInterface
    {
        return $this->_objectManager->get(GroupRepositoryInterface::class);
    }

    private function createGroup(): int
    {
        $group = $this->_objectManager->get(GroupInterfaceFactory::class)->create();
        $group->setCode('LokiGrid Delete Group');
        $group->setTaxClassId(3);
        return (int)$this->getRepository()->save($group)->getId();
    }
}
