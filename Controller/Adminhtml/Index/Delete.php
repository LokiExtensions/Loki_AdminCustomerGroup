<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractGroupAction;
use Loki\AdminCustomerGroup\Grid\BulkDelete;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class Delete extends AbstractGroupAction implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = Resources::DELETE;

    public function __construct(
        Context $context,
        private readonly BulkDelete $bulkDelete,
        private readonly SelectedIds $selectedIds,
        private readonly Validator $formKeyValidator,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect
    {
        if (!$this->formKeyValidator->validate($this->getRequest())) {
            $this->messageManager->addErrorMessage(__('Invalid Form Key. Please refresh the page.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/index');
        }
        try {
            $result = $this->bulkDelete->execute($this->selectedIds->normalize([$this->getRequest()->getParam('id')]));
            foreach ($result['deleted'] as $id) {
                $this->messageManager->addSuccessMessage(__('Customer group #%1 was deleted.', $id));
            }
            foreach ($result['rejected'] as $id => $reason) {
                $this->messageManager->addErrorMessage(__('Customer group #%1: %2', $id, $reason));
            }
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Throwable $exception) {
            $this->logger->error('Customer group deletion failed.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The customer group could not be deleted.'));
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
