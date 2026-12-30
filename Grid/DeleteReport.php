<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\Message\ManagerInterface;

class DeleteReport
{
    public function __construct(
        private readonly ReassignmentText $reassignmentText,
        private readonly DefaultGroups $defaultGroups
    ) {
    }

    /**
     * @param array{deleted: int[], rejected: array<int, string>, moved: int} $result
     */
    public function addMessages(ManagerInterface $messageManager, array $result): void
    {
        foreach ($result['deleted'] as $id) {
            $messageManager->addSuccessMessage(__('Customer group #%1 was deleted.', $id));
        }
        foreach ($result['rejected'] as $id => $reason) {
            $messageManager->addErrorMessage(__('Customer group #%1: %2', $id, $reason));
        }
        if ($result['deleted'] !== []) {
            $messageManager->addSuccessMessage(
                $this->reassignmentText->moved($result['moved'], $this->defaultGroups->getName())
            );
        }
    }
}
