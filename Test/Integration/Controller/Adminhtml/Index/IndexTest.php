<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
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

    public function testGridShowsCustomerCountAsLinkAndExcludedWebsiteColumns(): void
    {
        $connection = $this->_objectManager->get(\Magento\Framework\App\ResourceConnection::class)->getConnection();
        foreach ([0, 1] as $index) {
            $connection->insert($connection->getTableName('customer_entity'), [
                'website_id' => 1,
                'email' => 'loki-index-' . $index . '@example.com',
                'group_id' => 1,
                'store_id' => 1,
            ]);
        }
        $this->dispatch($this->uri);

        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('Customers', $body);
        $this->assertStringContainsString('Excluded Website(s)', $body);
        $this->assertStringContainsString('loki_customer_group/index/customers/id/1/', $body);
        $this->assertStringContainsString(
            'aria-label="' . str_replace(' ', '&#x20;', 'Show 2 customers of group General') . '"',
            $body
        );
        $this->assertStringNotContainsString('loki_customer_group/index/customers/id/0/', $body);
    }

    public function testTheCustomerCountLinkOfOneCustomerIsSingular(): void
    {
        $connection = $this->_objectManager->get(\Magento\Framework\App\ResourceConnection::class)->getConnection();
        $connection->insert($connection->getTableName('customer_entity'), [
            'website_id' => 1,
            'email' => 'loki-singular@example.com',
            'group_id' => 1,
            'store_id' => 1,
        ]);
        $this->dispatch($this->uri);

        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString(
            'aria-label="' . str_replace(' ', '&#x20;', 'Show 1 customer of group General') . '"',
            $body
        );
        $this->assertStringNotContainsString('Show&#x20;1&#x20;customers', $body);
    }

    public function testGridCarriesTheDeleteImpactForTheMassDeleteConfirmation(): void
    {
        $connection = $this->_objectManager->get(\Magento\Framework\App\ResourceConnection::class)->getConnection();
        $connection->insert($connection->getTableName('customer_entity'), [
            'website_id' => 1,
            'email' => 'loki-impact@example.com',
            'group_id' => 1,
            'store_id' => 1,
        ]);
        $this->dispatch($this->uri);

        $body = html_entity_decode((string)$this->getResponse()->getBody());
        $this->assertStringContainsString('"deleteImpact"', $body);
        $this->assertStringContainsString('{count} customers will be reassigned to the default group', $body);
        $this->assertStringContainsString('"protectedIds":[0,1]', $body);
        $this->assertMatchesRegularExpression('/"counts":\{[^}]*"1":1/', $body);
    }

    public function testGridOffersOneTaxClassSubActionPerCustomerTaxClass(): void
    {
        $this->dispatch($this->uri);

        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('>Change Tax Class</button>', $body);
        $this->assertStringContainsString('loki_customer_group/index/massTaxClass/tax_class_id/3/', $body);
        $this->assertStringContainsString('action-submenu"', $body);
        $this->assertStringContainsString('Retail Customer', $body);
    }
}
