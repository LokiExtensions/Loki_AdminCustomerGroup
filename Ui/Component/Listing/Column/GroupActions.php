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
        private readonly UrlInterface $urlBuilder,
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
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }
        $canSave = $this->authorization->isAllowed(Resources::SAVE);
        $canDelete = $this->authorization->isAllowed(Resources::DELETE);
        $name = (string)$this->getData('name');
        foreach ($dataSource['data']['items'] as &$item) {
            if (!isset($item[$name])) {
                continue;
            }
            $actions = [];
            foreach ($item[$name] as $code => $action) {
                if ($code === 'delete' && !$canDelete) {
                    continue;
                }
                $actions[$code] = $action;
                if ($code === 'edit' && $canSave) {
                    $actions['duplicate'] = $this->getDuplicateAction((int)$item['customer_group_id']);
                }
            }
            $item[$name] = $actions;
        }
        return $dataSource;
    }

    private function getDuplicateAction(int $id): array
    {
        return [
            'href' => $this->urlBuilder->getUrl('loki_customer_group/index/duplicate', ['id' => $id]),
            'label' => __('Duplicate'),
            'post' => true,
        ];
    }
}
