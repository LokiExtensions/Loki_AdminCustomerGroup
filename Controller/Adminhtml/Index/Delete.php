<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractPostAction;
use Loki\AdminCustomerGroup\Grid\BulkDelete;
use Loki\AdminCustomerGroup\Grid\DeleteReport;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Psr\Log\LoggerInterface;

class Delete extends AbstractPostAction implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = Resources::DELETE;

    public function __construct(
        Context $context,
        private readonly BulkDelete $bulkDelete,
        private readonly DeleteReport $deleteReport,
        private readonly SelectedIds $selectedIds,
        Validator $formKeyValidator,
        LoggerInterface $logger
    ) {
        parent::__construct($context, $formKeyValidator, $logger);
    }

    public function execute(): ResultInterface
    {
        return $this->runGuarded(
            function (): null {
                $result = $this->bulkDelete->execute([$this->selectedIds->single($this->getRequest()->getParam('id'))]);
                $this->deleteReport->addMessages($this->messageManager, $result);
                return null;
            },
            'Customer group deletion failed.',
            __('The customer group could not be deleted.')
        );
    }
}
