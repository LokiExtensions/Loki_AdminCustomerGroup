<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Form;

use Loki\AdminComponents\Form\Form;
use Loki\AdminComponents\Form\FormBuilder;
use Loki\AdminComponents\Provider\FormProviderInterface;
use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Grid\CustomerCounter;
use Loki\AdminCustomerGroup\Grid\DefaultGroups;
use Loki\AdminCustomerGroup\Grid\ReassignmentText;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Loki\AdminCustomerGroup\Group\GroupSaver;
use Magento\Customer\Api\GroupExcludedWebsiteRepositoryInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Customer\Model\GroupManagement;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Tax\Helper\Data as TaxHelper;
use Magento\Tax\Model\TaxClass\Source\Customer as CustomerTaxOptions;

class GroupProvider implements FormProviderInterface
{
    public function __construct(
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly GroupExcludedWebsiteRepositoryInterface $excludedWebsites,
        private readonly AuthorizationInterface $authorization,
        private readonly RequestInterface $request,
        private readonly FormBuilder $formBuilder,
        private readonly CustomerTaxOptions $taxOptions,
        private readonly WebsiteOptions $websiteOptions,
        private readonly GroupSaver $groupSaver,
        private readonly TaxHelper $taxHelper,
        private readonly CustomerCounter $customerCounter,
        private readonly DefaultGroups $defaultGroups,
        private readonly ReassignmentText $reassignmentText,
        private readonly MessageManager $messageManager,
        private readonly SelectedIds $selectedIds,
    ) {
    }

    public function getForm(): Form
    {
        $this->authorize(Resources::VIEW);
        $form = $this->formBuilder->createForm('customer_group');
        $name = $this->formBuilder->createField(
            'code',
            (string)__('Group Name'),
            true,
            fieldAttributes: ['maxlength' => GroupManagement::GROUP_CODE_MAX_LENGTH]
        );
        if ($this->getRequestedId() === 0) {
            $name->setData('editable', false);
            $name->setData('field_attributes', ['disabled' => 'disabled']);
        }
        $form->addFieldset($this->formBuilder->createFieldset('base', (string)__('Group Information'), [
            $name,
            $this->formBuilder->createField(
                'tax_class_id',
                (string)__('Tax Class'),
                true,
                'select',
                options: $this->taxOptions
            ),
            $this->formBuilder->createField(
                'excluded_website_ids',
                (string)__('Excluded Website(s)'),
                false,
                'multiselect',
                options: $this->websiteOptions
            ),
        ]));
        $form->addButton($this->formBuilder->createButton('closeAction', (string)__('Back'), id: 'back'));
        if ($this->getRequestedId() !== null && $this->authorization->isAllowed(Resources::SAVE)) {
            $form->addButton($this->formBuilder->createButton(
                'duplicateAction',
                (string)__('Duplicate'),
                id: 'duplicate'
            ));
        }
        $requestedId = $this->getRequestedId();
        if ($requestedId !== null && !in_array($requestedId, $this->defaultGroups->getProtectedIds(), true)) {
            $form->addButton($this->formBuilder->createButton('deleteAction', (string)__('Delete'), id: 'delete'));
        }
        $form->addButton($this->formBuilder->createButton(
            'saveAndCloseAction',
            (string)__('Save Customer Group'),
            primary: true,
            id: 'save'
        ));
        return $form;
    }

    public function getRequestedId(): ?int
    {
        $value = $this->request->getParam('id');
        return $value === null ? null : $this->validateId($value);
    }

    public function validateId(mixed $value): int
    {
        return $this->selectedIds->single($value);
    }

    public function getItem(int|string $identifier): DataObject
    {
        $this->authorize(Resources::VIEW);
        $id = $this->validateId($identifier);
        $group = $this->groupRepository->getById($id);
        return new DataObject([
            'id' => $id,
            'code' => $group->getCode(),
            'tax_class_id' => $group->getTaxClassId(),
            'excluded_website_ids' => $this->excludedWebsites->getCustomerGroupExcludedWebsites($id),
            'delete_confirmation' => $this->reassignmentText->confirmGroup(
                (string)$group->getCode(),
                $id,
                $this->customerCounter->countByGroup([$id])[$id] ?? 0,
                $this->defaultGroups->getName()
            ),
        ]);
    }

    public function createItem(): DataObject
    {
        $this->authorize(Resources::SAVE);
        return new DataObject([
            'id' => null,
            'code' => '',
            'tax_class_id' => $this->taxHelper->getDefaultCustomerTaxClass(),
            'excluded_website_ids' => [],
        ]);
    }

    public function saveItem(DataObject $item): void
    {
        $this->authorize(Resources::SAVE);
        $id = $item->getId() === null ? null : $this->validateId($item->getId());
        $saved = $this->groupSaver->save(
            $id,
            $item->getData('code'),
            $item->getData('tax_class_id'),
            $item->getData('excluded_website_ids') ?? []
        );
        $item->setId($saved->getId());
    }

    public function deleteItem(DataObject $item): void
    {
        $this->authorize(Resources::DELETE);
        $id = $this->validateId($item->getId());
        $customers = $this->customerCounter->countByGroup([$id])[$id] ?? 0;
        $this->groupRepository->deleteById($id);
        $this->messageManager->addSuccessMessage(
            $this->reassignmentText->moved($customers, $this->defaultGroups->getName())
        );
    }

    private function authorize(string $resource): void
    {
        if (!$this->authorization->isAllowed($resource)) {
            throw new LocalizedException(__('You are not allowed to perform this customer group action.'));
        }
    }
}
