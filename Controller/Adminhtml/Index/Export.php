<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractPostAction;
use Loki\AdminCustomerGroup\Grid\CsvExport;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Psr\Log\LoggerInterface;

class Export extends AbstractPostAction implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = Resources::VIEW;

    public function __construct(
        Context $context,
        private readonly CsvExport $csvExport,
        private readonly FileFactory $fileFactory,
        Validator $formKeyValidator,
        LoggerInterface $logger
    ) {
        parent::__construct($context, $formKeyValidator, $logger);
    }

    public function execute(): ResultInterface|ResponseInterface
    {
        return $this->runGuarded(
            fn (): ResponseInterface => $this->fileFactory->create(
                'customer-groups.csv',
                $this->csvExport->export($this->getRequest()->getParams()),
                DirectoryList::VAR_DIR,
                'text/csv'
            ),
            'Customer group CSV export failed.',
            __('The customer groups could not be exported.')
        );
    }
}
