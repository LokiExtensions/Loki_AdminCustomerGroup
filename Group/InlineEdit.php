<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Group;

use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;

class InlineEdit
{
    public function __construct(
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly GroupSaver $groupSaver,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Applies each change on its own; callers check the save permission.
     *
     * @param array<int, array{code: ?string, tax_class_id: ?string}> $changes
     * @return array{messages: string[], error: bool} in the shape of the core inline editor
     */
    public function execute(array $changes): array
    {
        $messages = [];
        foreach ($changes as $id => $change) {
            try {
                $this->apply($id, $change);
            } catch (NoSuchEntityException) {
                $messages[] = $this->label($id, (string)__('The customer group does not exist.'));
            } catch (LocalizedException $exception) {
                $messages[] = $this->label($id, $exception->getMessage());
            } catch (\Throwable $exception) {
                $this->logger->error('Customer group inline edit failed.', ['exception' => $exception, 'id' => $id]);
                $messages[] = $this->label($id, (string)__('The customer group could not be saved.'));
            }
        }

        return ['messages' => $messages, 'error' => $messages !== []];
    }

    private function apply(int $id, array $change): void
    {
        $group = $this->groupRepository->getById($id);
        $code = $change['code'] === null ? (string)$group->getCode() : $change['code'];
        $taxClassId = $change['tax_class_id'] ?? (string)$group->getTaxClassId();
        if ($id === 0 && trim($code, " \f\n\r\t\v\x00") !== $group->getCode()) {
            throw new LocalizedException(__('The name of the NOT LOGGED IN group cannot be changed.'));
        }
        if ($code === $group->getCode() && $taxClassId === (string)$group->getTaxClassId()) {
            return;
        }

        $this->groupSaver->save($id, $code, $taxClassId);
    }

    private function label(int $id, string $message): string
    {
        return '[ID: ' . $id . '] ' . $message;
    }
}
