<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\Message\ManagerInterface;

class TaxClassReport
{
    private const LISTED_IDS = 20;

    /**
     * @param array{changed: int[], unchanged: int[], failed: array<int, string>, taxClass: string} $result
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
                $this->listIds($result['changed'])
            ));
        }
        if ($result['unchanged'] !== []) {
            $messageManager->addNoticeMessage(__(
                'Already using the tax class "%1" and left as they are: %2.',
                $result['taxClass'],
                $this->listIds($result['unchanged'])
            ));
        }
        foreach ($result['failed'] as $id => $reason) {
            $messageManager->addErrorMessage(__('Customer group #%1: %2', $id, $reason));
        }
    }

    public function listIds(array $ids): string
    {
        $shown = array_map(static fn (int $id): string => '#' . $id, array_slice($ids, 0, self::LISTED_IDS));
        $list = implode(', ', $shown);
        $more = count($ids) - self::LISTED_IDS;

        return $more > 0 ? (string)__('%1 and %2 more', $list, $more) : $list;
    }
}
