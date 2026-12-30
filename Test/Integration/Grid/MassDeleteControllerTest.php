<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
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

    private function createGroup(): int
    {
        $group = $this->_objectManager->get(GroupInterfaceFactory::class)->create();
        $group->setCode('LokiGrid Controller Group');
        $group->setTaxClassId(3);
        return (int)$this->_objectManager->get(GroupRepositoryInterface::class)->save($group)->getId();
    }
}
