<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class IndexTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = Resources::VIEW;
        $this->uri = 'backend/loki_customer_group/index/index';
    }

    public function testGridRendersTheCustomerGroupListing(): void
    {
        $this->dispatch($this->uri);

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('Add New Customer Group', $body);
        $this->assertStringContainsString('Retail', $body);
        $this->assertStringContainsString('/loki_customer_group/index/edit', $body);
        $this->assertStringNotContainsString('/customer/group/new/', $body);
    }
}
