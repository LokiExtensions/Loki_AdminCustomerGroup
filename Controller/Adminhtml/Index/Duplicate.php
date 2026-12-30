<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractGroupAction;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Loki\AdminCustomerGroup\Group\GroupDuplicator;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class Duplicate extends AbstractGroupAction implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = Resources::SAVE;

    public function __construct(
        Context $context,
        private readonly GroupDuplicator $groupDuplicator,
        private readonly SelectedIds $selectedIds,
        private readonly Validator $formKeyValidator,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect
    {
        $redirect = $this->resultRedirectFactory->create();
        if (!$this->formKeyValidator->validate($this->getRequest())) {
            $this->messageManager->addErrorMessage(__('Invalid Form Key. Please refresh the page.'));
            return $redirect->setPath('*/*/index');
        }
        try {
            $copy = $this->groupDuplicator->duplicate($this->selectedIds->single($this->getRequest()->getParam('id')));
            $this->messageManager->addSuccessMessage(
                __('Customer group "%1" (ID %2) was created as a copy.', $copy->getCode(), $copy->getId())
            );
            if ($this->getRequest()->getParam('open') === '1') {
                return $redirect->setPath('*/*/edit', ['id' => $copy->getId()]);
            }
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Throwable $exception) {
            $this->logger->error('Customer group duplication failed.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The customer group could not be duplicated.'));
        }

        return $redirect->setPath('*/*/index');
    }
}
