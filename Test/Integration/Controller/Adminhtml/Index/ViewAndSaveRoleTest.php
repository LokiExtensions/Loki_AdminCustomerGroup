<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class ViewAndSaveRoleTest extends RoleControllerTestCase
{
    protected function grantedResources(): array
    {
        return [Resources::VIEW, Resources::SAVE];
    }

    protected function allowedEndpoints(): array
    {
        return ['index', 'edit', 'new', 'export', 'duplicate', 'inlineEdit', 'massTaxClass'];
    }

    public function testFormShowsSaveButNotDelete(): void
    {
        $this->dispatch('backend/loki_customer_group/index/edit/id/1');
        $body = (string)$this->getResponse()->getBody();
        self::assertStringContainsString('<span>Save Customer Group</span>', $body);
        self::assertStringContainsString('<span>Duplicate</span>', $body);
        self::assertStringNotContainsString('<span>Delete</span>', $body);
    }

    public function testGridShowsAddButtonButNoDeleteControls(): void
    {
        $this->dispatch('backend/loki_customer_group/index/index');
        $body = (string)$this->getResponse()->getBody();
        self::assertStringContainsString('Add New Customer Group', $body);
        self::assertStringContainsString('loki_customer_group/index/duplicate', $body);
        self::assertStringNotContainsString('loki_customer_group/index/massDelete', $body);
        self::assertStringNotContainsString('loki_customer_group/index/delete', $body);
    }
}
