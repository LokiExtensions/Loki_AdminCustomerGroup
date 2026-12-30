<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;

class WithoutViewRoleTest extends RoleControllerTestCase
{
    protected function grantedResources(): array
    {
        return [Resources::SAVE, Resources::DELETE];
    }

    protected function allowedEndpoints(): array
    {
        return [];
    }
}
