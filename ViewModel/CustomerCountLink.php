<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\ViewModel;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class CustomerCountLink implements ArgumentInterface
{
    public function __construct(
        private readonly UrlInterface $urlBuilder,
        private readonly AuthorizationInterface $authorization
    ) {
    }

    public function getUrl(int $groupId, int $customerCount): ?string
    {
        if ($customerCount < 1 || !$this->authorization->isAllowed('Magento_Customer::manage')) {
            return null;
        }
        return $this->urlBuilder->getUrl('loki_customer_group/index/customers', ['id' => $groupId]);
    }
}
