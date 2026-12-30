<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractPostAction;
use Loki\AdminCustomerGroup\Grid\BulkTaxClass;
use Loki\AdminCustomerGroup\Grid\MassSelection;
use Loki\AdminCustomerGroup\Grid\TaxClassReport;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Psr\Log\LoggerInterface;

class MassTaxClass extends AbstractPostAction implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = Resources::SAVE;

    public function __construct(
        Context $context,
        private readonly BulkTaxClass $bulkTaxClass,
        private readonly TaxClassReport $report,
        private readonly MassSelection $massSelection,
        Validator $formKeyValidator,
        LoggerInterface $logger
    ) {
        parent::__construct($context, $formKeyValidator, $logger);
    }

    public function execute(): ResultInterface
    {
        return $this->runGuarded(
            function (): null {
                $result = $this->bulkTaxClass->execute(
                    $this->massSelection->getIds($this->getRequest()),
                    $this->getRequest()->getParam('tax_class_id')
                );
                $this->report->addMessages($this->messageManager, $result);
                return null;
            },
            'Customer group tax class change failed.',
            __('The customer group selection could not be processed.')
        );
    }
}
