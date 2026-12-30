<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class BulkDelete
{
    public function __construct(
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly CustomerCounter $customerCounter,
        private readonly DefaultGroups $defaultGroups,
        private readonly RequestBudget $budget,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Deletes the groups within the budget of one request; what does not fit is reported as skipped.
     *
     * @return array{deleted: int[], rejected: array<int, string>, skipped: int[], moved: int}
     */
    public function execute(array $ids): array
    {
        [$ids, $leftOver] = $this->budget->splitGroups($ids);
        $customers = $this->customerCounter->countByGroup($ids);
        $protected = $this->defaultGroups->getProtectedIds();
        $result = ['deleted' => [], 'rejected' => [], 'skipped' => [], 'moved' => 0];
        foreach ($ids as $id) {
            $count = $customers[$id] ?? 0;
            if (!in_array($id, $protected, true)) {
                if ($this->budget->isTooLargeForARequest($count)) {
                    $result['rejected'][$id] = (string)$this->budget->tooManyCustomers($count);
                    continue;
                }
                if (!$this->budget->fits($result['moved'], $count)) {
                    $result['skipped'][] = $id;
                    continue;
                }
            }
            try {
                if (!$this->groupRepository->deleteById($id)) {
                    throw new LocalizedException(__('The customer group could not be deleted.'));
                }
                $result['deleted'][] = $id;
                $result['moved'] += $count;
            } catch (LocalizedException $exception) {
                $result['rejected'][$id] = $exception->getMessage();
            } catch (\Throwable $exception) {
                $this->logger->error('Customer group bulk deletion failed.', ['exception' => $exception, 'id' => $id]);
                $result['rejected'][$id] = (string)__('The customer group could not be deleted.');
            }
        }
        $result['skipped'] = [...$result['skipped'], ...$leftOver];

        return $result;
    }
}
