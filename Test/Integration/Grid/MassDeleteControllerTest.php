<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\AppArea;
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
            self::equalTo(['Customer group #' . $id . ' was deleted.']),
            MessageInterface::TYPE_SUCCESS
        );
        $this->assertSessionMessages(
            self::equalTo(['Customer group #0: Cannot delete group.']),
            MessageInterface::TYPE_ERROR
        );
        $this->expectException(NoSuchEntityException::class);
        $this->_objectManager->get(GroupRepositoryInterface::class)->getById($id);
    }

    private function createGroup(): int
    {
        $group = $this->_objectManager->get(GroupInterfaceFactory::class)->create();
        $group->setCode('LokiGrid Controller Group');
        $group->setTaxClassId(3);
        return (int)$this->_objectManager->get(GroupRepositoryInterface::class)->save($group)->getId();
    }
}
