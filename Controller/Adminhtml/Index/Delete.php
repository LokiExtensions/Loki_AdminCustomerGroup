<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractGroupAction;
use Loki\AdminCustomerGroup\Grid\BulkDelete;
use Loki\AdminCustomerGroup\Grid\DeleteReport;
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
        private readonly DeleteReport $deleteReport,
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
            $this->deleteReport->addMessages($this->messageManager, $result);
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Throwable $exception) {
            $this->logger->error('Customer group deletion failed.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The customer group could not be deleted.'));
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
