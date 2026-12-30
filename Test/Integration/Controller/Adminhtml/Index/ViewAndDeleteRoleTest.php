<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class ViewAndDeleteRoleTest extends RoleControllerTestCase
{
    protected function grantedResources(): array
    {
        return [Resources::VIEW, Resources::DELETE];
    }

    protected function allowedEndpoints(): array
    {
        return ['index', 'edit', 'export', 'massDelete', 'delete'];
    }

    public function testGridShowsDeleteControlsButNoAddButton(): void
    {
        $this->dispatch('backend/loki_customer_group/index/index');
        $body = (string)$this->getResponse()->getBody();
        self::assertStringNotContainsString('Add New Customer Group', $body);
        self::assertStringContainsString('loki_customer_group/index/massDelete', $body);
        self::assertStringContainsString('loki_customer_group/index/delete', $body);
        self::assertStringNotContainsString('x-data="LokiAdminInlineEditComponent"', $body);
        self::assertStringNotContainsString('loki_customer_group/index/massTaxClass', $body);
    }

    public function testFormShowsDeleteButNotSave(): void
    {
        $this->dispatch('backend/loki_customer_group/index/edit/id/2');
        $body = (string)$this->getResponse()->getBody();
        self::assertStringContainsString('<span>Delete</span>', $body);
        self::assertStringNotContainsString('<span>Save Customer Group</span>', $body);
    }
}
