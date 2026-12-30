<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class CustomersControllerTest extends AbstractBackendController
{
    protected $resource = 'Magento_Customer::manage';
    protected $uri = 'backend/loki_customer_group/index/customers/id/1';

    public function testCreatesTheCurrentCustomerGridStateAndRedirectsToIt(): void
    {
        $this->dispatch($this->uri);
        self::assertSame(302, $this->getResponse()->getHttpResponseCode());
        self::assertStringContainsString('customer/index/index', (string)$this->getResponse()->getHeader('Location'));
        $config = $this->readBookmark();
        self::assertSame(
            ['placeholder' => true, 'group_id' => '1'],
            $config['current']['filters']['applied']
        );
    }

    public function testAddsOnlyTheGroupFilterAndKeepsOtherFiltersSearchColumnsAndViews(): void
    {
        $this->writeBookmark(['current' => [
            'columns' => ['email' => ['visible' => false]],
            'filters' => ['applied' => ['placeholder' => true, 'website_id' => '1']],
            'search' => ['value' => 'old'],
        ], 'views' => ['default' => ['label' => 'Mine']]]);
        $this->dispatch('backend/loki_customer_group/index/customers/id/3');
        $config = $this->readBookmark();
        self::assertSame(
            ['placeholder' => true, 'website_id' => '1', 'group_id' => '3'],
            $config['current']['filters']['applied']
        );
        self::assertSame('old', $config['current']['search']['value']);
        $this->assertSessionMessages(self::isType('array'), MessageInterface::TYPE_NOTICE);
        self::assertSame(['email' => ['visible' => false]], $config['current']['columns']);
        self::assertSame(['default' => ['label' => 'Mine']], $config['views']);
    }

    public function testUnknownGroupIsReportedWithoutTouchingTheCustomerGrid(): void
    {
        $this->dispatch('backend/loki_customer_group/index/customers/id/99999999');
        $this->assertSessionMessages(self::isType('array'), MessageInterface::TYPE_ERROR);
        self::assertStringContainsString(
            'loki_customer_group/index/index',
            (string)$this->getResponse()->getHeader('Location')
        );
        self::assertNull($this->readBookmark());
    }

    public function testInvalidIdentifierIsRejected(): void
    {
        $this->dispatch('backend/loki_customer_group/index/customers/id/1x');
        $this->assertSessionMessages(
            self::equalTo(['Invalid customer group identifier.']),
            MessageInterface::TYPE_ERROR
        );
        self::assertNull($this->readBookmark());
    }

    private function readBookmark(): ?array
    {
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();
        $config = $connection->fetchOne(
            $connection->select()
                ->from($connection->getTableName('ui_bookmark'), 'config')
                ->where('user_id = ?', (int)$this->_auth->getUser()->getId())
                ->where('namespace = ?', 'customer_listing')
                ->where('identifier = ?', 'current')
        );
        return $config === false ? null : json_decode($config, true, 512, JSON_THROW_ON_ERROR);
    }

    private function writeBookmark(array $config): void
    {
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();
        $connection->insert($connection->getTableName('ui_bookmark'), [
            'user_id' => (int)$this->_auth->getUser()->getId(),
            'namespace' => 'customer_listing',
            'identifier' => 'current',
            'current' => 0,
            'title' => '',
            'config' => json_encode($config),
        ]);
    }
}
