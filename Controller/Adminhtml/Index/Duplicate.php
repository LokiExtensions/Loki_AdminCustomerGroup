<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractPostAction;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Loki\AdminCustomerGroup\Group\GroupDuplicator;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Psr\Log\LoggerInterface;

class Duplicate extends AbstractPostAction implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = Resources::SAVE;

    public function __construct(
        Context $context,
        private readonly GroupDuplicator $groupDuplicator,
        private readonly SelectedIds $selectedIds,
        Validator $formKeyValidator,
        LoggerInterface $logger
    ) {
        parent::__construct($context, $formKeyValidator, $logger);
    }

    public function execute(): ResultInterface
    {
        return $this->runGuarded(
            function (): ?ResultInterface {
                $id = $this->selectedIds->single($this->getRequest()->getParam('id'));
                $copy = $this->groupDuplicator->duplicate($id);
                $this->messageManager->addSuccessMessage(
                    __('Customer group "%1" (ID %2) was created as a copy.', $copy->getCode(), $copy->getId())
                );
                if ($this->getRequest()->getParam('open') === '1') {
                    return $this->resultRedirectFactory->create()->setPath('*/*/edit', ['id' => $copy->getId()]);
                }
                return null;
            },
            'Customer group duplication failed.',
            __('The customer group could not be duplicated.')
        );
    }
}
