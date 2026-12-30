<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Form;

use Loki\AdminCustomerGroup\Form\WebsiteOptions;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class WebsiteOptionsTest extends TestCase
{
    public function testListsEveryWebsiteWithIntegerValueAndName(): void
    {
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getWebsites')->willReturn([
            $this->website('1', 'Main Website'),
            $this->website('4', 'Wholesale'),
        ]);

        self::assertSame(
            [['value' => 1, 'label' => 'Main Website'], ['value' => 4, 'label' => 'Wholesale']],
            (new WebsiteOptions($storeManager))->toOptionArray()
        );
    }

    public function testNoWebsitesGiveNoOptions(): void
    {
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getWebsites')->willReturn([]);

        self::assertSame([], (new WebsiteOptions($storeManager))->toOptionArray());
    }

    private function website(string $id, string $name): WebsiteInterface
    {
        $website = $this->createStub(WebsiteInterface::class);
        $website->method('getId')->willReturn($id);
        $website->method('getName')->willReturn($name);

        return $website;
    }
}
