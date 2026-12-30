<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\Index;
use Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\ControllerTestCase;
use Magento\Framework\View\Page\Config as PageConfig;
use Magento\Framework\View\Page\Title;
use Magento\Backend\Model\View\Result\Page;

class IndexTest extends ControllerTestCase
{
    public function testRendersThePageWithTheGroupMenuAndTitle(): void
    {
        $title = $this->createMock(Title::class);
        $title->expects(self::once())->method('prepend')->with('Customer Groups');
        $config = $this->createStub(PageConfig::class);
        $config->method('getTitle')->willReturn($title);
        $page = $this->createMock(Page::class);
        $page->expects(self::once())->method('setActiveMenu')->with('Loki_AdminCustomerGroup::customer_groups');
        $page->method('getConfig')->willReturn($config);
        $this->resultFactory->expects(self::once())->method('create')->with('page')->willReturn($page);

        self::assertSame($page, (new Index($this->context()))->execute());
    }
}
