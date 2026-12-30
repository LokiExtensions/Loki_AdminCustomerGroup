<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractGroupAction;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\Page;

class Index extends AbstractGroupAction implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = Resources::VIEW;

    public function execute(): Page
    {
        /** @var Page $resultPage */
        $resultPage = $this->resultFactory->create('page');
        $resultPage->setActiveMenu('Loki_AdminCustomerGroup::customer_groups');
        $resultPage->getConfig()->getTitle()->prepend((string)__('Customer Groups'));

        return $resultPage;
    }
}
