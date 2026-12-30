<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class FullAccessRoleTest extends RoleControllerTestCase
{
    protected function grantedResources(): array
    {
        return [Resources::VIEW, Resources::SAVE, Resources::DELETE, 'Magento_Customer::manage'];
    }

    protected function allowedEndpoints(): array
    {
        return ['index', 'edit', 'new', 'customers', 'export', 'massDelete', 'delete', 'duplicate', 'inlineEdit', 'massTaxClass'];
    }

    public function testGridAndFormShowEveryControl(): void
    {
        $this->dispatch('backend/loki_customer_group/index/index');
        $body = (string)$this->getResponse()->getBody();
        self::assertStringContainsString('Add New Customer Group', $body);
        self::assertStringContainsString('loki_customer_group/index/massDelete', $body);
        self::assertStringContainsString('loki_customer_group/index/delete', $body);
        self::assertStringContainsString('x-data="LokiAdminInlineEditComponent"', $body);
        self::assertStringContainsString('loki_customer_group/index/massTaxClass', $body);
        self::assertStringContainsString('loki_customer_group/index/inlineEdit', html_entity_decode($body));
    }

    public function testFormShowsSaveAndDelete(): void
    {
        $this->dispatch('backend/loki_customer_group/index/edit/id/2');
        $body = (string)$this->getResponse()->getBody();
        self::assertStringContainsString('<span>Save Customer Group</span>', $body);
        self::assertStringContainsString('<span>Delete</span>', $body);
        self::assertStringContainsString('<span>Duplicate</span>', $body);
    }
}
