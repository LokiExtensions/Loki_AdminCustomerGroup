<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\Message\ManagerInterface;

class DeleteReport
{
    public function __construct(
        private readonly ReassignmentText $reassignmentText,
        private readonly DefaultGroups $defaultGroups,
        private readonly IdList $idList
    ) {
    }

    /**
     * @param array{deleted: int[], rejected: array<int, string>, skipped: int[], moved: int} $result
     */
    public function addMessages(ManagerInterface $messageManager, array $result): void
    {
        foreach ($result['deleted'] as $id) {
            $messageManager->addSuccessMessage(__('Customer group #%1 was deleted.', $id));
        }
        foreach ($result['rejected'] as $id => $reason) {
            $messageManager->addErrorMessage(__('Customer group #%1: %2', $id, $reason));
        }
        if ($result['skipped'] !== []) {
            $messageManager->addNoticeMessage(__(
                'Not processed (%1): %2. One request deletes at most %3 groups and moves at most %4 customers; '
                . 'run the action again.',
                count($result['skipped']),
                $this->idList->format($result['skipped']),
                RequestBudget::MAX_GROUPS,
                RequestBudget::MAX_CUSTOMERS
            ));
        }
        if ($result['deleted'] !== []) {
            $messageManager->addSuccessMessage(
                $this->reassignmentText->moved($result['moved'], $this->defaultGroups->getName())
            );
        }
    }
}
