<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\Message\ManagerInterface;

class TaxClassReport
{
    public function __construct(private readonly IdList $idList)
    {
    }

    /**
     * @param array{
     *     changed: int[],
     *     unchanged: int[],
     *     failed: array<int, string>,
     *     skipped: int[],
     *     taxClass: string
     * } $result
     */
    public function addMessages(ManagerInterface $messageManager, array $result): void
    {
        $changed = count($result['changed']);
        if ($changed === 1) {
            $messageManager->addSuccessMessage(__(
                'Customer group #%1 now uses the tax class "%2".',
                $result['changed'][0],
                $result['taxClass']
            ));
        } elseif ($changed > 1) {
            $messageManager->addSuccessMessage(__(
                '%1 customer groups now use the tax class "%2": %3.',
                $changed,
                $result['taxClass'],
                $this->idList->format($result['changed'])
            ));
        }
        if ($result['unchanged'] !== []) {
            $messageManager->addNoticeMessage(__(
                'Already using the tax class "%1" and left as they are: %2.',
                $result['taxClass'],
                $this->idList->format($result['unchanged'])
            ));
        }
        foreach ($result['failed'] as $id => $reason) {
            $messageManager->addErrorMessage(__('Customer group #%1: %2', $id, $reason));
        }
        if ($result['skipped'] !== []) {
            $messageManager->addNoticeMessage(__(
                'Not processed (%1): %2. One request changes at most %3 groups; run the action again.',
                count($result['skipped']),
                $this->idList->format($result['skipped']),
                RequestBudget::MAX_GROUPS
            ));
        }
    }
}
