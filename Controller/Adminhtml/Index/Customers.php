<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractGroupAction;
use Loki\AdminCustomerGroup\Grid\CustomerGridFilter;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Backend\App\Action\Context;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Ui\Api\BookmarkManagementInterface;
use Magento\Ui\Api\BookmarkRepositoryInterface;
use Magento\Ui\Api\Data\BookmarkInterfaceFactory;
use Psr\Log\LoggerInterface;

class Customers extends AbstractGroupAction implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = Resources::VIEW;

    private const LISTING_NAMESPACE = 'customer_listing';
    private const IDENTIFIER = 'current';

    public function __construct(
        Context $context,
        private readonly SelectedIds $selectedIds,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly BookmarkManagementInterface $bookmarkManagement,
        private readonly BookmarkRepositoryInterface $bookmarkRepository,
        private readonly BookmarkInterfaceFactory $bookmarkFactory,
        private readonly UserContextInterface $userContext,
        private readonly CustomerGridFilter $customerGridFilter,
        private readonly Json $json,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    protected function _isAllowed(): bool
    {
        return parent::_isAllowed() && $this->_authorization->isAllowed('Magento_Customer::manage');
    }

    public function execute(): Redirect
    {
        $redirect = $this->resultRedirectFactory->create();
        try {
            $groupId = $this->selectedIds->single($this->getRequest()->getParam('id'));
            $this->groupRepository->getById($groupId);
            $this->filterCustomerGrid($groupId);
            return $redirect->setPath('customer/index/index');
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Throwable $exception) {
            $this->logger->error('Customer grid filter failed.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('The customer grid could not be filtered.'));
        }
        return $redirect->setPath('*/*/index');
    }

    private function filterCustomerGrid(int $groupId): void
    {
        $bookmark = $this->bookmarkManagement->getByIdentifierNamespace(self::IDENTIFIER, self::LISTING_NAMESPACE);
        if ($bookmark === null) {
            $bookmark = $this->bookmarkFactory->create()
                ->setUserId($this->userContext->getUserId())
                ->setNamespace(self::LISTING_NAMESPACE)
                ->setIdentifier(self::IDENTIFIER)
                ->setTitle('');
        }
        $config = $this->customerGridFilter->apply($bookmark->getConfig(), $groupId);
        $bookmark->setConfig($this->json->serialize($config));
        $this->bookmarkRepository->save($bookmark);
        if ($this->customerGridFilter->hasOtherConstraints($config)) {
            $this->messageManager->addNoticeMessage(
                __('The customer grid is filtered on this group. Your other active filters and search were kept.')
            );
        }
    }
}
