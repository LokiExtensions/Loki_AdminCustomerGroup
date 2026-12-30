<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractGroupAction;
use Loki\AdminCustomerGroup\Group\InlineEdit as InlineEditor;
use Loki\AdminCustomerGroup\Group\InlineEditInput;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\LocalizedException;

class InlineEdit extends AbstractGroupAction implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = Resources::SAVE;

    public function __construct(
        Context $context,
        private readonly JsonFactory $jsonFactory,
        private readonly InlineEditInput $input,
        private readonly InlineEditor $inlineEditor,
        private readonly Validator $formKeyValidator
    ) {
        parent::__construct($context);
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        if (!$this->formKeyValidator->validate($this->getRequest())) {
            return $result->setData([
                'messages' => [(string)__('Invalid Form Key. Please refresh the page.')],
                'error' => true,
            ]);
        }
        try {
            $changes = $this->input->parse($this->getRequest()->getParam('items'));
        } catch (LocalizedException $exception) {
            return $result->setData(['messages' => [$exception->getMessage()], 'error' => true]);
        }

        return $result->setData($this->inlineEditor->execute($changes));
    }
}
