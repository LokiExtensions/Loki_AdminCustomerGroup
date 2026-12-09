<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration;

use Magento\Framework\Module\ModuleList;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class ModuleTest extends TestCase
{
    public function testIfModuleIsEnabled(): void
    {
        $this->assertTrue(Bootstrap::getObjectManager()->get(ModuleList::class)->has('Loki_AdminCustomerGroup'));
    }
}
