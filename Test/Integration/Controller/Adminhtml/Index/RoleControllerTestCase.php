<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Test\Integration\Acl\LimitedAdmin;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\AbstractBackendController;

abstract class RoleControllerTestCase extends AbstractBackendController
{
    private const GET_ROUTES = [
        'index' => 'backend/loki_customer_group/index/index',
        'edit' => 'backend/loki_customer_group/index/edit/id/1',
        'new' => 'backend/loki_customer_group/index/edit',
        'customers' => 'backend/loki_customer_group/index/customers/id/1',
    ];
    private const POST_ROUTES = [
        'export' => 'backend/loki_customer_group/index/export',
        'massDelete' => 'backend/loki_customer_group/index/massDelete',
        'delete' => 'backend/loki_customer_group/index/delete',
        'duplicate' => 'backend/loki_customer_group/index/duplicate',
        'inlineEdit' => 'backend/loki_customer_group/index/inlineEdit',
        'massTaxClass' => 'backend/loki_customer_group/index/massTaxClass',
    ];

    abstract protected function grantedResources(): array;

    abstract protected function allowedEndpoints(): array;

    protected function _getAdminCredentials()
    {
        self::assertGreaterThan(
            0,
            Bootstrap::getObjectManager()->get(ResourceConnection::class)->getConnection()->getTransactionLevel(),
            'Role tests must run inside DbIsolation: put the attributes on the concrete test class, they are not inherited'
        );
        $roleId = LimitedAdmin::createRole([...LimitedAdmin::PARENT_RESOURCES, ...$this->grantedResources()]);
        return ['user' => LimitedAdmin::createUser($roleId), 'password' => LimitedAdmin::PASSWORD];
    }

    public static function endpointProvider(): array
    {
        $names = [...array_keys(self::GET_ROUTES), ...array_keys(self::POST_ROUTES)];
        return array_combine($names, array_map(static fn (string $name): array => [$name], $names));
    }

    /**
     * @dataProvider endpointProvider
     */
    public function testEndpointChecksItsOwnPermission(string $name): void
    {
        if (isset(self::GET_ROUTES[$name])) {
            $this->getRequest()->setMethod('GET');
            $this->dispatch(self::GET_ROUTES[$name]);
        } else {
            $this->getRequest()->setMethod('POST')->setPostValue(['search' => ['invalid']]);
            $this->dispatch(self::POST_ROUTES[$name]);
        }
        $code = $this->getResponse()->getHttpResponseCode();
        if (in_array($name, $this->allowedEndpoints(), true)) {
            self::assertNotSame(403, $code, $name);
            self::assertNotSame(404, $code, $name);
        } else {
            self::assertSame(403, $code, $name);
        }
    }
}
