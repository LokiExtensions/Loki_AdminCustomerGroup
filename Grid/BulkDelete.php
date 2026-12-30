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
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(array $ids): array
    {
        $result = ['deleted' => [], 'rejected' => []];
        foreach ($ids as $id) {
            try {
                if (!$this->groupRepository->deleteById($id)) {
                    throw new LocalizedException(__('The customer group could not be deleted.'));
                }
                $result['deleted'][] = $id;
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
