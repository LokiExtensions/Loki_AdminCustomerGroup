<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractGroupAction;
use Loki\AdminCustomerGroup\Grid\BulkTaxClass;
use Loki\AdminCustomerGroup\Grid\MassSelection;
use Loki\AdminCustomerGroup\Grid\TaxClassReport;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class MassTaxClass extends AbstractGroupAction implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = Resources::SAVE;

    public function __construct(
        Context $context,
        private readonly BulkTaxClass $bulkTaxClass,
        private readonly TaxClassReport $report,
        private readonly MassSelection $massSelection,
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
            $result = $this->bulkTaxClass->execute(
                $this->massSelection->getIds($this->getRequest()),
                $this->getRequest()->getParam('tax_class_id')
            );
            $this->report->addMessages($this->messageManager, $result);
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Throwable $exception) {
            $this->logger->error('Customer group tax class change failed.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The customer group selection could not be processed.'));
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
