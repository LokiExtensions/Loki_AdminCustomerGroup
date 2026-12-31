<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use Psr\Log\LoggerInterface;

abstract class AbstractPostAction extends AbstractGroupAction
{
    public function __construct(
        Context $context,
        private readonly Validator $formKeyValidator,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    /**
     * Checks the form key, then runs the action; every failure ends as a message on the grid.
     *
     * @param callable(): (ResultInterface|ResponseInterface|null) $action null falls back to the grid
     */
    protected function runGuarded(
        callable $action,
        string $logMessage,
        Phrase $failureMessage
    ): ResultInterface|ResponseInterface {
        if (!$this->formKeyValidator->validate($this->getRequest())) {
            $this->messageManager->addErrorMessage(__('Invalid Form Key. Please refresh the page.'));
            return $this->redirectToGrid();
        }
        try {
            return $action() ?? $this->redirectToGrid();
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Throwable $exception) {
            $this->logger->error($logMessage, ['exception' => $exception]);
            $this->messageManager->addErrorMessage($failureMessage);
        }

        return $this->redirectToGrid();
    }

    private function redirectToGrid(): ResultInterface
    {
        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
