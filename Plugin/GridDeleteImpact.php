<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Plugin;

use Loki\AdminComponents\Component\Grid\GridViewModel;
use Loki\AdminComponents\UiComponent\MuiParamsBuilder;
use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Grid\DefaultGroups;
use Loki\AdminCustomerGroup\Grid\FilteredCollection;
use Loki\AdminCustomerGroup\Grid\ReassignmentText;
use Magento\Framework\AuthorizationInterface;
use Psr\Log\LoggerInterface;

class GridDeleteImpact
{
    public const GRID_NAMESPACE = 'customer_group_listing';
    public const COUNT_LIMIT = 1000;

    public function __construct(
        private readonly AuthorizationInterface $authorization,
        private readonly MuiParamsBuilder $paramsBuilder,
        private readonly FilteredCollection $filteredCollection,
        private readonly DefaultGroups $defaultGroups,
        private readonly ReassignmentText $reassignmentText,
        private readonly LoggerInterface $logger
    ) {
    }

    public function afterGetJsData(GridViewModel $subject, array $result): array
    {
        if ($subject->getNamespace() !== self::GRID_NAMESPACE || !$this->authorization->isAllowed(Resources::DELETE)) {
            return $result;
        }

        $counts = $this->loadCounts($subject);
        $result['deleteImpact'] = [
            'counts' => $counts === null ? null : (object)$counts,
            'protectedIds' => $this->defaultGroups->getProtectedIds(),
            'texts' => $this->reassignmentText->selectionTemplates($this->defaultGroups->getName()),
        ];
        return $result;
    }

    private function loadCounts(GridViewModel $grid): ?array
    {
        $items = $grid->getItems();
        $total = $grid->getState()->getTotalItems();
        if ($total > self::COUNT_LIMIT) {
            return null;
        }

        if (count($items) >= $total) {
            $counts = [];
            foreach ($items as $item) {
                $counts[(int)$item->getData('customer_group_id')] = (int)$item->getData('customer_count');
            }
            return $counts;
        }

        try {
            $params = $this->paramsBuilder->buildSelectionParams($grid->getState(), $grid->getUiDefinition());
            return $this->filteredCollection->get($params)->getBoundedCounts(self::COUNT_LIMIT);
        } catch (\Throwable $exception) {
            $this->logger->warning(
                'Customer counts of the grid selection are unavailable.',
                ['exception' => $exception]
            );
            return null;
        }
    }
}
