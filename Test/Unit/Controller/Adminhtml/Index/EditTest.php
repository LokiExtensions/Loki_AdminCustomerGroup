<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\Edit;
use Loki\AdminCustomerGroup\Form\GroupProvider;
use Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\ControllerTestCase;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Module\Manager;
use Magento\Framework\View\Page\Config as PageConfig;
use Magento\Framework\View\Page\Title;
use Magento\Backend\Model\View\Result\Page;

class EditTest extends ControllerTestCase
{
    public function testFallsBackToTheCoreFormWhenTheGridFrameworkIsDisabled(): void
    {
        $this->params['id'] = '4';
        $provider = $this->createMock(GroupProvider::class);
        $provider->expects(self::never())->method('getItem');
        $this->resultFactory->expects(self::never())->method('create');

        $this->controller($provider, false)->execute();

        self::assertSame([['customer/group/edit', ['id' => '4']]], $this->redirects);
    }

    public function testChecksThatTheRequestedGroupExistsBeforeRenderingTheForm(): void
    {
        $provider = $this->createMock(GroupProvider::class);
        $provider->method('getRequestedId')->willReturn(4);
        $provider->expects(self::once())->method('getItem')->with(4);
        $page = $this->page('Customer Group');
        $this->resultFactory->expects(self::once())->method('create')->with('page')->willReturn($page);

        self::assertSame($page, $this->controller($provider)->execute());
    }

    public function testTheGuestGroupIsLoadedToo(): void
    {
        $provider = $this->createMock(GroupProvider::class);
        $provider->method('getRequestedId')->willReturn(0);
        $provider->expects(self::once())->method('getItem')->with(0);
        $this->resultFactory->method('create')->willReturn($this->page('Customer Group'));

        $this->controller($provider)->execute();
    }

    public function testANewGroupDoesNotLoadAnything(): void
    {
        $provider = $this->createMock(GroupProvider::class);
        $provider->method('getRequestedId')->willReturn(null);
        $provider->expects(self::never())->method('getItem');
        $this->resultFactory->method('create')->willReturn($this->page('Customer Group'));

        $this->controller($provider)->execute();
    }

    public function testAnUnknownOrInvalidGroupGoesBackToTheGridWithTheMessage(): void
    {
        $provider = $this->createMock(GroupProvider::class);
        $provider->method('getRequestedId')->willReturn(99);
        $provider->method('getItem')->willThrowException(new LocalizedException(__('No such group.')));
        $this->resultFactory->expects(self::never())->method('create');

        $this->controller($provider)->execute();

        self::assertSame(['No such group.'], $this->messages['error']);
        self::assertSame([['loki_customer_group/index/index', []]], $this->redirects);
    }

    private function controller(GroupProvider $provider, bool $frameworkEnabled = true): Edit
    {
        $manager = $this->createMock(Manager::class);
        $manager->method('isEnabled')->with('Loki_AdminComponents')->willReturn($frameworkEnabled);

        return new Edit($this->context(), $provider, $manager);
    }

    private function page(string $expectedTitle): Page
    {
        $title = $this->createMock(Title::class);
        $title->expects(self::once())->method('prepend')->with($expectedTitle);
        $config = $this->createStub(PageConfig::class);
        $config->method('getTitle')->willReturn($title);
        $page = $this->createMock(Page::class);
        $page->expects(self::once())->method('setActiveMenu')->with('Loki_AdminCustomerGroup::customer_groups');
        $page->method('getConfig')->willReturn($config);

        return $page;
    }
}
