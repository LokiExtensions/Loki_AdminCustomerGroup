<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Grid\CsvExport;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class Export extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Customer::group';

    public function __construct(
        Context $context,
        private readonly CsvExport $csvExport,
        private readonly FileFactory $fileFactory,
        private readonly Validator $formKeyValidator,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        if (!$this->formKeyValidator->validate($this->getRequest())) {
            $this->messageManager->addErrorMessage(__('Invalid Form Key. Please refresh the page.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/index');
        }
        try {
            return $this->fileFactory->create(
                'customer-groups.csv',
                $this->csvExport->export($this->getRequest()->getParams()),
                DirectoryList::VAR_DIR,
                'text/csv'
            );
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Throwable $exception) {
            $this->logger->error('Customer group CSV export failed.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The customer groups could not be exported.'));
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
