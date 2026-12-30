<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractGroupAction;
use Loki\AdminCustomerGroup\Form\GroupProvider;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Module\Manager;

class Edit extends AbstractGroupAction implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = Resources::VIEW;

    public function __construct(
        Context $context,
        private readonly GroupProvider $provider,
        private readonly Manager $moduleManager,
    ) {
        parent::__construct($context);
    }

    protected function _isAllowed(): bool
    {
        return parent::_isAllowed()
            && ($this->getRequest()->getParam('id') !== null || $this->_authorization->isAllowed(Resources::SAVE));
    }

    public function execute(): ResultInterface
    {
        if (!$this->moduleManager->isEnabled('Loki_AdminComponents')) {
            return $this->resultRedirectFactory->create()->setPath(
                'customer/group/edit',
                ['id' => $this->getRequest()->getParam('id')]
            );
        }
        try {
            $id = $this->provider->getRequestedId();
            if ($id !== null) {
                $this->provider->getItem($id);
            }
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
            return $this->resultRedirectFactory->create()->setPath('loki_customer_group/index/index');
        }
        $resultPage = $this->resultFactory->create('page');
        $resultPage->setActiveMenu('Loki_AdminCustomerGroup::customer_groups');
        $resultPage->getConfig()->getTitle()->prepend((string)__('Customer Group'));
        return $resultPage;
    }
}
