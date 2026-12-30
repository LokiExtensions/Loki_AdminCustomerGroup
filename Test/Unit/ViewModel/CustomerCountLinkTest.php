<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\ViewModel;

use Loki\AdminCustomerGroup\ViewModel\CustomerCountLink;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

class CustomerCountLinkTest extends TestCase
{
    public function testLinksToTheCustomerFilterEndpointWhenCustomersMayBeManaged(): void
    {
        $url = $this->createMock(UrlInterface::class);
        $url->expects(self::once())->method('getUrl')
            ->with('loki_customer_group/index/customers', ['id' => 7])
            ->willReturn('https://example.test/customers/7');
        self::assertSame('https://example.test/customers/7', (new CustomerCountLink($url, $this->auth(true)))->getUrl(7, 3));
    }

    public function testNoLinkWithoutCustomers(): void
    {
        self::assertNull((new CustomerCountLink($this->url(), $this->auth(true)))->getUrl(7, 0));
    }

    public function testNoLinkWithoutPermissionToTheCustomerGrid(): void
    {
        self::assertNull((new CustomerCountLink($this->url(), $this->auth(false)))->getUrl(7, 3));
    }

    private function auth(bool $allowed): AuthorizationInterface
    {
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->with('Magento_Customer::manage')->willReturn($allowed);
        return $authorization;
    }

    public function testASingleCustomerIsLinked(): void
    {
        self::assertSame('https://example.test/c', (new CustomerCountLink($this->url(), $this->auth(true)))->getUrl(7, 1));
    }

    public function testNoCustomersAndNoPermissionGiveNoLink(): void
    {
        self::assertNull((new CustomerCountLink($this->url(), $this->auth(false)))->getUrl(7, 0));
    }

    private function url(): UrlInterface
    {
        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturn('https://example.test/c');

        return $url;
    }
}
