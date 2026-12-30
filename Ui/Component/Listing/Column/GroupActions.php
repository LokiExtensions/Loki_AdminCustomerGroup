<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Ui\Component\Listing\Column;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Customer\Ui\Component\Listing\Column\GroupActions as CoreGroupActions;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;

class GroupActions extends CoreGroupActions
{
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        Escaper $escaper,
        private readonly AuthorizationInterface $authorization,
        array $components = [],
        array $data = [],
        ?GroupManagementInterface $groupManagement = null
    ) {
        parent::__construct($context, $uiComponentFactory, $urlBuilder, $escaper, $components, $data, $groupManagement);
    }

    public function prepareDataSource(array $dataSource): array
    {
        $dataSource = parent::prepareDataSource($dataSource);
        if ($this->authorization->isAllowed(Resources::DELETE) || !isset($dataSource['data']['items'])) {
            return $dataSource;
        }
        $name = (string)$this->getData('name');
        foreach ($dataSource['data']['items'] as &$item) {
            unset($item[$name]['delete']);
        }
        return $dataSource;
    }
}
