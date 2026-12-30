<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class ViewOnlyRoleTest extends RoleControllerTestCase
{
    protected function grantedResources(): array
    {
        return [Resources::VIEW];
    }

    protected function allowedEndpoints(): array
    {
        return ['index', 'edit', 'export'];
    }

    public function testGridAndFormHideWriteControls(): void
    {
        $this->dispatch('backend/loki_customer_group/index/index');
        $body = (string)$this->getResponse()->getBody();
        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertStringContainsString('Retail', $body);
        self::assertStringNotContainsString('Add New Customer Group', $body);
        self::assertStringNotContainsString('loki_customer_group/index/massDelete', $body);
        self::assertStringNotContainsString('loki_customer_group/index/delete', $body);
        self::assertStringNotContainsString('loki_customer_group/index/duplicate', $body);
        self::assertStringNotContainsString('x-data="LokiAdminInlineEditComponent"', $body);
        self::assertStringNotContainsString('loki_customer_group/index/massTaxClass', $body);
        self::assertStringContainsString('Retail', $body);
    }

    public function testFormHidesSaveAndDelete(): void
    {
        $this->dispatch('backend/loki_customer_group/index/edit/id/1');
        $body = (string)$this->getResponse()->getBody();
        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertStringContainsString('Group Information', $body);
        self::assertStringNotContainsString('<span>Save Customer Group</span>', $body);
        self::assertStringNotContainsString('<span>Delete</span>', $body);
        self::assertStringNotContainsString('<span>Duplicate</span>', $body);
    }
}
