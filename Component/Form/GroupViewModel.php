<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Component\Form;

use Loki\AdminComponents\Component\Form\FormViewModel;

class GroupViewModel extends FormViewModel
{
    public function getJsComponentName(): ?string
    {
        return 'LokiAdminCustomerGroupForm';
    }

    public function getJsData(): array
    {
        $data = parent::getJsData();
        $message = $data['item']['delete_confirmation'] ?? '';
        unset($data['item']['delete_confirmation']);
        $data['deleteConfirmationMessage'] = is_string($message) && $message !== '' ? $message : (string)__(
            'Delete customer group "%1" (ID %2)? Customers in this group will be reassigned to their default group.',
            (string)($data['item']['code'] ?? ''),
            (string)($data['item']['id'] ?? '')
        );
        $data['duplicateUrl'] = $this->urlFactory->create()->getUrl('loki_customer_group/index/duplicate');
        return $data;
    }
}
