<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Loki\AdminCustomerGroup\Group\GroupSaver;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Tax\Model\TaxClass\Source\Customer as CustomerTaxOptions;
use Psr\Log\LoggerInterface;

class BulkTaxClass
{
    public function __construct(
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly GroupSaver $groupSaver,
        private readonly CustomerTaxOptions $taxOptions,
        private readonly RequestBudget $budget,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Sets the tax class of each group on its own; callers check the save permission.
     *
     * @param int[] $ids
     * @return array{changed: int[], unchanged: int[], failed: array<int, string>, skipped: int[], taxClass: string}
     */
    public function execute(array $ids, mixed $taxClassId): array
    {
        $taxClass = $this->findTaxClass($taxClassId);
        [$ids, $leftOver] = $this->budget->splitGroups($ids);
        $result = [
            'changed' => [],
            'unchanged' => [],
            'failed' => [],
            'skipped' => $leftOver,
            'taxClass' => $taxClass['label']
        ];
        foreach ($ids as $id) {
            try {
                $group = $this->groupRepository->getById($id);
                if ((string)$group->getTaxClassId() === $taxClass['value']) {
                    $result['unchanged'][] = $id;
                    continue;
                }
                $this->groupSaver->save($id, $group->getCode(), $taxClass['value']);
                $result['changed'][] = $id;
            } catch (NoSuchEntityException) {
                $result['failed'][$id] = (string)__('The customer group does not exist.');
            } catch (LocalizedException $exception) {
                $result['failed'][$id] = $exception->getMessage();
            } catch (\Throwable $exception) {
                $this->logger->error('Customer group bulk tax class failed.', ['exception' => $exception, 'id' => $id]);
                $result['failed'][$id] = (string)__('The customer group could not be saved.');
            }
        }

        return $result;
    }

    /**
     * @return array{value: string, label: string}
     */
    private function findTaxClass(mixed $taxClassId): array
    {
        if (is_int($taxClassId) || is_string($taxClassId)) {
            foreach ($this->taxOptions->toOptionArray() as $option) {
                if ((string)$option['value'] === (string)$taxClassId && (string)$taxClassId !== '') {
                    return ['value' => (string)$option['value'], 'label' => (string)$option['label']];
                }
            }
        }

        throw new LocalizedException(__('Select a valid customer tax class.'));
    }
}
