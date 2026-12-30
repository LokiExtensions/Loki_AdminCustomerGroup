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
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @return array{deleted: int[], rejected: array<int, string>, moved: int}
     */
    public function execute(array $ids): array
    {
        $customers = $this->customerCounter->countByGroup($ids);
        $result = ['deleted' => [], 'rejected' => [], 'moved' => 0];
        foreach ($ids as $id) {
            try {
                if (!$this->groupRepository->deleteById($id)) {
                    throw new LocalizedException(__('The customer group could not be deleted.'));
                }
                $result['deleted'][] = $id;
                $result['moved'] += $customers[$id] ?? 0;
            } catch (LocalizedException $exception) {
                $result['rejected'][$id] = $exception->getMessage();
            } catch (\Throwable $exception) {
                $this->logger->error('Customer group bulk deletion failed.', ['exception' => $exception, 'id' => $id]);
                $result['rejected'][$id] = (string)__('The customer group could not be deleted.');
            }
        }
        return $result;
    }
}
