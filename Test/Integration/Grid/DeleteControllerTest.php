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
            self::equalTo(['Customer group #' . $id . ' was deleted.']),
            MessageInterface::TYPE_SUCCESS
        );
        $this->expectException(NoSuchEntityException::class);
        $this->getRepository()->getById($id);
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
            self::equalTo(['Invalid customer group selection.']),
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
