<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\Customer\Api\Data\GroupExtensionInterfaceFactory;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Message\MessageInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class DuplicateControllerTest extends AbstractBackendController
{
    protected $resource = Resources::SAVE;
    protected $uri = 'backend/loki_customer_group/index/duplicate';
    protected $httpMethod = 'POST';

    public function testInvalidFormKeyCreatesNothing(): void
    {
        $id = $this->createGroup('LokiDup Source');
        $before = $this->countGroups();
        $this->getRequest()->setMethod('POST')->setPostValue(['id' => $id, 'form_key' => 'invalid']);
        $this->dispatch($this->uri);
        self::assertSame($before, $this->countGroups());
    }

    public function testGetCreatesNothing(): void
    {
        $id = $this->createGroup('LokiDup Source');
        $before = $this->countGroups();
        $this->getRequest()->setMethod('GET')->setParam('id', $id);
        $this->dispatch($this->uri);
        self::assertSame($before, $this->countGroups());
    }

    public function testPostCopiesTaxClassAndExcludedWebsitesAndReportsTheNewGroup(): void
    {
        $id = $this->createGroup('LokiDup Source', [1]);
        $this->getRequest()->setMethod('POST')->setPostValue(['id' => $id]);
        $this->dispatch($this->uri);

        $copy = $this->findByCode('Copy of LokiDup Source');
        self::assertNotNull($copy);
        self::assertSame(3, (int)$copy->getTaxClassId());
        self::assertEquals([1], $copy->getExtensionAttributes()->getExcludeWebsiteIds());
        $this->assertSessionMessages(
            self::equalTo(['Customer group &quot;Copy of LokiDup Source&quot; (ID ' . $copy->getId() . ') was created as a copy.']),
            MessageInterface::TYPE_SUCCESS
        );
        $this->assertRedirect(self::stringContains('loki_customer_group/index/index'));
        self::assertSame('LokiDup Source', $this->getRepository()->getById($id)->getCode());
    }

    public function testOpenFlagRedirectsToTheEditPageOfTheCopy(): void
    {
        $id = $this->createGroup('LokiDup Source');
        $this->getRequest()->setMethod('POST')->setPostValue(['id' => $id, 'open' => '1']);
        $this->dispatch($this->uri);
        $copy = $this->findByCode('Copy of LokiDup Source');
        $this->assertRedirect(self::stringContains('loki_customer_group/index/edit/id/' . $copy->getId()));
    }

    public function testLongNamesAreShortenedToTheGroupCodeLength(): void
    {
        $code = str_repeat('x', 32);
        $id = $this->createGroup($code);
        $this->getRequest()->setMethod('POST')->setPostValue(['id' => $id]);
        $this->dispatch($this->uri);
        self::assertNotNull($this->findByCode('Copy of ' . str_repeat('x', 24)));
    }

    public function testGuestGroupIsCopiedAsANormalGroup(): void
    {
        $this->getRequest()->setMethod('POST')->setPostValue(['id' => 0]);
        $this->dispatch($this->uri);
        $copy = $this->findByCode('Copy of NOT LOGGED IN');
        self::assertNotNull($copy);
        self::assertGreaterThan(0, (int)$copy->getId());
    }

    public function testUnknownAndMalformedIdentifiersAreReported(): void
    {
        $before = $this->countGroups();
        foreach ([['id' => 987654], ['id' => ['1', '2']], ['id' => '1 OR 1=1'], []] as $post) {
            $this->getRequest()->setMethod('POST')->setPostValue($post);
            $this->dispatch($this->uri);
            $this->resetRequest();
        }
        self::assertSame($before, $this->countGroups());
    }

    private function findByCode(string $code): ?\Magento\Customer\Api\Data\GroupInterface
    {
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();
        $id = $connection->fetchOne(
            $connection->select()->from($connection->getTableName('customer_group'), 'customer_group_id')
                ->where('customer_group_code = ?', $code)
        );
        try {
            return $id === false ? null : $this->getRepository()->getById((int)$id);
        } catch (NoSuchEntityException) {
            return null;
        }
    }

    private function countGroups(): int
    {
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();
        return (int)$connection->fetchOne(
            $connection->select()->from($connection->getTableName('customer_group'), 'COUNT(*)')
        );
    }

    private function getRepository(): GroupRepositoryInterface
    {
        return $this->_objectManager->get(GroupRepositoryInterface::class);
    }

    private function createGroup(string $code, array $excludedWebsiteIds = []): int
    {
        $group = $this->_objectManager->get(GroupInterfaceFactory::class)->create();
        $group->setCode($code);
        $group->setTaxClassId(3);
        $extension = $this->_objectManager->get(GroupExtensionInterfaceFactory::class)->create();
        $extension->setExcludeWebsiteIds($excludedWebsiteIds);
        $group->setExtensionAttributes($extension);
        return (int)$this->getRepository()->save($group)->getId();
    }
}
