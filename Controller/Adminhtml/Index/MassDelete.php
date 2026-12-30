<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractGroupAction;
use Loki\AdminCustomerGroup\Grid\BulkDelete;
use Loki\AdminCustomerGroup\Grid\FilteredCollection;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class MassDelete extends AbstractGroupAction implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = Resources::DELETE;

    public function __construct(
        Context $context,
        private readonly BulkDelete $bulkDelete,
        private readonly SelectedIds $selectedIds,
        private readonly FilteredCollection $filteredCollection,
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
            $result = $this->bulkDelete->execute($this->getSelectedIds());
            foreach ($result['deleted'] as $id) {
                $this->messageManager->addSuccessMessage(__('Customer group #%1 was deleted.', $id));
            }
            foreach ($result['rejected'] as $id => $reason) {
                $this->messageManager->addErrorMessage(__('Customer group #%1: %2', $id, $reason));
            }
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Throwable $exception) {
            $this->logger->error('Customer group selection failed.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The customer group selection could not be processed.'));
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }

    private function getSelectedIds(): array
    {
        $selected = $this->getRequest()->getParam('selected');
        if ($selected !== null) {
            return $this->selectedIds->normalize($selected);
        }
        $excluded = $this->getRequest()->getParam('excluded');
        if ($excluded !== 'false' && !is_array($excluded)) {
            throw new LocalizedException(__('Select customer groups to delete.'));
        }
        $excludedIds = is_array($excluded) && $excluded !== [] ? $this->selectedIds->normalize($excluded) : [];
        $ids = $this->filteredCollection->getIds($this->getRequest()->getParams(), $excludedIds, 10001);
        return $this->selectedIds->normalize($ids);
    }
}
