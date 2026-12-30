<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Component\Form;

use Loki\AdminComponents\Component\Form\FormRepository;
use Loki\AdminCustomerGroup\Form\GroupProvider;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;

class GroupRepository extends FormRepository
{
    public function getItem(): ?DataObject
    {
        $provider = $this->getGroupProvider();
        $id = $provider->getRequestedId();
        return $id === null ? $provider->createItem() : $provider->getItem($id);
    }

    public function getItemFromData(array $data): DataObject
    {
        $provider = $this->getGroupProvider();
        $submitted = $data['item']['id'] ?? null;
        $id = $submitted === null ? null : $provider->validateId($submitted);
        if ($id !== $provider->getRequestedId()) {
            throw new LocalizedException(__('The submitted customer group does not match the group being edited.'));
        }
        return $id === null ? $provider->createItem() : $provider->getItem($id);
    }

    public function saveValue(mixed $value): void
    {
        try {
            if (!is_array($value)
                || !is_array($value['item'] ?? null)
                || !in_array($value['actions'] ?? null, [['save'], ['delete']], true)
            ) {
                throw new LocalizedException(__('Invalid customer group action.'));
            }
            $value['redirect'] = $this->getComponent()->getViewModel()->getIndexUrl();
            parent::saveValue($value);
        } catch (LocalizedException $exception) {
            $this->getContext()->getMessageManager()->addErrorMessage($exception->getMessage());
        }
    }

    private function getGroupProvider(): GroupProvider
    {
        $provider = $this->getProvider();
        if (!$provider instanceof GroupProvider) {
            throw new LocalizedException(__('Invalid customer group form provider.'));
        }
        return $provider;
    }
}
