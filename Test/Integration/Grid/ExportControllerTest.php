<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\TestCase\AbstractBackendController;

#[AppArea('adminhtml')]
class ExportControllerTest extends AbstractBackendController
{
    protected $resource = Resources::VIEW;
    protected $uri = 'backend/loki_customer_group/index/export';
    protected $httpMethod = 'POST';

    public function testAclHasAccess()
    {
        $this->getRequest()->setPostValue(['search' => ['invalid']]);
        parent::testAclHasAccess();
        $this->assertSessionMessages(
            self::equalTo(['Invalid search text.']),
            MessageInterface::TYPE_ERROR
        );
    }

    public function testInvalidFormKeyCannotExport(): void
    {
        $this->getRequest()->setMethod('POST')->setPostValue(['form_key' => 'invalid']);
        $this->dispatch($this->uri);
        self::assertStringNotContainsString('Group Name,Tax Class Name', $this->getResponse()->getBody());
        self::assertNotFalse($this->getResponse()->getHeader('Location'));
    }

    public function testGetCannotExport(): void
    {
        $this->getRequest()->setMethod('GET');
        $this->dispatch($this->uri);
        self::assertStringNotContainsString('Group Name,Tax Class Name', $this->getResponse()->getBody());
    }
}
