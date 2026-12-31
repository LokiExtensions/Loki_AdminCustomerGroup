<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Form;

use Loki\AdminComponents\Form\Field\Field;
use Loki\AdminComponents\Form\Field\FieldFactory;
use Loki\AdminComponents\Form\Fieldset\Fieldset;
use Loki\AdminComponents\Form\Fieldset\FieldsetFactory;
use Loki\AdminComponents\Form\Form;
use Loki\AdminComponents\Form\FormBuilder;
use Loki\AdminComponents\Ui\Button\Button;
use Loki\AdminComponents\Ui\Button\ButtonFactory;
use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Form\GroupProvider;
use Loki\AdminCustomerGroup\Form\WebsiteOptions;
use Loki\AdminCustomerGroup\Grid\BulkDelete;
use Loki\AdminCustomerGroup\Grid\CustomerCounter;
use Loki\AdminCustomerGroup\Grid\DefaultGroups;
use Loki\AdminCustomerGroup\Grid\ReassignmentText;
use Loki\AdminCustomerGroup\Grid\RequestBudget;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Loki\AdminCustomerGroup\Group\GroupSaver;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupExcludedWebsiteRepositoryInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Customer\Model\GroupManagement;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Psr\Log\LoggerInterface;
use Magento\Tax\Helper\Data as TaxHelper;
use Magento\Tax\Model\TaxClass\Source\Customer as CustomerTaxOptions;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class GroupProviderTest extends TestCase
{
    private GroupRepositoryInterface&MockObject $groups;
    private GroupExcludedWebsiteRepositoryInterface&MockObject $excludedWebsites;
    private RequestInterface&MockObject $request;
    private GroupSaver&MockObject $saver;
    private TaxHelper&MockObject $taxHelper;
    private CustomerCounter&MockObject $counter;
    private DefaultGroups&MockObject $defaultGroups;
    private MessageManager&MockObject $messages;
    /** @var list<string> */
    private array $allowed = [Resources::VIEW, Resources::SAVE, Resources::DELETE];
    /** @var array<string, mixed> */
    private array $params = [];
    /** @var array<string, Field> */
    private array $createdFields = [];
    /** @var array<string, bool> */
    private array $primaryButtons = [];

    protected function setUp(): void
    {
        $this->allowed = [Resources::VIEW, Resources::SAVE, Resources::DELETE];
        $this->params = [];
        $this->createdFields = [];
        $this->primaryButtons = [];
        $this->groups = $this->createMock(GroupRepositoryInterface::class);
        $this->excludedWebsites = $this->createMock(GroupExcludedWebsiteRepositoryInterface::class);
        $this->request = $this->createMock(RequestInterface::class);
        $this->request->method('getParam')->willReturnCallback(fn (string $name): mixed => $this->params[$name] ?? null);
        $this->saver = $this->createMock(GroupSaver::class);
        $this->taxHelper = $this->createMock(TaxHelper::class);
        $this->counter = $this->createMock(CustomerCounter::class);
        $this->defaultGroups = $this->createMock(DefaultGroups::class);
        $this->defaultGroups->method('getName')->willReturn('General');
        $this->defaultGroups->method('getProtectedIds')->willReturn([0, 1]);
        $this->messages = $this->createMock(MessageManager::class);
    }

    public function testViewingTheFormNeedsTheViewPermission(): void
    {
        $this->allowed = [Resources::SAVE, Resources::DELETE];

        $this->expectException(LocalizedException::class);
        $this->provider()->getForm();
    }

    public function testBuildsTheFormWithNameTaxClassAndExcludedWebsites(): void
    {
        $form = $this->provider()->getForm();

        $fieldsets = $form->getFieldsets();
        self::assertSame(['base'], array_keys($fieldsets));
        $codes = array_map(static fn (Field $field): string => $field->getCode(), $fieldsets['base']->getFields());
        self::assertSame(['code', 'tax_class_id', 'excluded_website_ids'], array_values($codes));
        $name = $this->createdFields['code'];
        self::assertTrue($name->getData('required'));
        self::assertSame('input', $name->getData('field_type'));
        self::assertSame(['maxlength' => GroupManagement::GROUP_CODE_MAX_LENGTH], $name->getData('field_attributes'));
        self::assertTrue($this->createdFields['tax_class_id']->getData('required'));
        self::assertSame('select', $this->createdFields['tax_class_id']->getData('field_type'));
        self::assertInstanceOf(CustomerTaxOptions::class, $this->createdFields['tax_class_id']->getData('options'));
        self::assertFalse($this->createdFields['excluded_website_ids']->getData('required'));
        self::assertSame('multiselect', $this->createdFields['excluded_website_ids']->getData('field_type'));
        self::assertInstanceOf(WebsiteOptions::class, $this->createdFields['excluded_website_ids']->getData('options'));
    }

    public function testTheNameOfTheGuestGroupIsReadOnly(): void
    {
        $this->params['id'] = '0';

        $this->provider()->getForm();

        self::assertFalse($this->createdFields['code']->getData('editable'));
        self::assertSame(
            ['maxlength' => GroupManagement::GROUP_CODE_MAX_LENGTH, 'disabled' => 'disabled'],
            $this->createdFields['code']->getData('field_attributes')
        );
        self::assertNull($this->createdFields['tax_class_id']->getData('editable'));
        self::assertArrayNotHasKey('disabled', $this->createdFields['tax_class_id']->getData('field_attributes'));
    }

    public function testEveryFieldIsReadOnlyWithoutTheSavePermission(): void
    {
        $this->params['id'] = '3';
        $this->allowed = [Resources::VIEW, Resources::DELETE];

        $this->provider()->getForm();

        foreach (['code', 'tax_class_id', 'excluded_website_ids'] as $code) {
            self::assertFalse($this->createdFields[$code]->getData('editable'), $code);
            self::assertSame('disabled', $this->createdFields[$code]->getData('field_attributes')['disabled'], $code);
        }
        self::assertSame(
            GroupManagement::GROUP_CODE_MAX_LENGTH,
            $this->createdFields['code']->getData('field_attributes')['maxlength']
        );
    }

    public function testNoFieldIsReadOnlyWithTheSavePermission(): void
    {
        $this->params['id'] = '3';

        $this->provider()->getForm();

        foreach (['tax_class_id', 'excluded_website_ids'] as $code) {
            self::assertNull($this->createdFields[$code]->getData('editable'), $code);
            self::assertArrayNotHasKey('disabled', $this->createdFields[$code]->getData('field_attributes'), $code);
        }
    }

    public function testTheNameOfOtherGroupsStaysEditable(): void
    {
        $this->params['id'] = '3';

        $this->provider()->getForm();

        self::assertNull($this->createdFields['code']->getData('editable'));
        self::assertArrayNotHasKey('disabled', $this->createdFields['code']->getData('field_attributes'));
    }

    public function testANewGroupOffersOnlyBackAndSave(): void
    {
        self::assertSame(['back', 'save'], $this->buttons($this->provider()->getForm()));
        self::assertTrue($this->primaryButtons['save']);
        self::assertArrayNotHasKey('back', $this->primaryButtons);
    }

    public function testAnExistingGroupOffersDuplicateAndDeleteInAdditionToBackAndSave(): void
    {
        $this->params['id'] = '5';

        self::assertSame(['back', 'duplicate', 'delete', 'save'], $this->buttons($this->provider()->getForm()));
    }

    public function testDuplicateIsHiddenWithoutTheSavePermission(): void
    {
        $this->params['id'] = '5';
        $this->allowed = [Resources::VIEW, Resources::DELETE];

        self::assertSame(['back', 'delete', 'save'], $this->buttons($this->provider()->getForm()));
    }

    public function testTheGuestGroupCanBeDuplicatedButNotDeleted(): void
    {
        $this->params['id'] = '0';

        self::assertSame(['back', 'duplicate', 'save'], $this->buttons($this->provider()->getForm()));
    }

    public function testTheDefaultGroupCanBeDuplicatedButNotDeleted(): void
    {
        $this->params['id'] = '1';

        self::assertSame(['back', 'duplicate', 'save'], $this->buttons($this->provider()->getForm()));
    }

    public function testReadsTheRequestedIdentifierStrictly(): void
    {
        self::assertNull($this->provider()->getRequestedId());

        $this->params['id'] = '0';
        self::assertSame(0, $this->provider()->getRequestedId());

        $this->params['id'] = '12';
        self::assertSame(12, $this->provider()->getRequestedId());

        $this->params['id'] = '12abc';
        $this->expectException(LocalizedException::class);
        $this->provider()->getRequestedId();
    }

    public function testLoadsTheGroupWithItsExclusionsAndTheDeleteImpactText(): void
    {
        $group = $this->createStub(GroupInterface::class);
        $group->method('getCode')->willReturn('Wholesale');
        $group->method('getTaxClassId')->willReturn(4);
        $this->groups->expects(self::once())->method('getById')->with(7)->willReturn($group);
        $this->excludedWebsites->method('getCustomerGroupExcludedWebsites')->with(7)->willReturn([2, 3]);
        $this->counter->expects(self::once())->method('countByGroup')->with([7])->willReturn([7 => 5]);

        $item = $this->provider()->getItem('7');

        self::assertSame(7, $item->getData('id'));
        self::assertSame('Wholesale', $item->getData('code'));
        self::assertSame(4, $item->getData('tax_class_id'));
        self::assertSame([2, 3], $item->getData('excluded_website_ids'));
        self::assertSame(
            'Delete customer group "Wholesale" (ID 7)? 5 customers will be reassigned to the default group "General".',
            $item->getData('delete_confirmation')
        );
    }

    public function testIdentifiersAreValidatedThroughThePublicMethodForTheFormRepository(): void
    {
        self::assertSame(5, $this->provider()->validateId('5'));

        $this->expectException(LocalizedException::class);
        $this->provider()->validateId('5x');
    }

    public function testNoCustomersAreCountedForGroupsThatCannotBeDeleted(): void
    {
        $group = $this->createStub(GroupInterface::class);
        $group->method('getCode')->willReturn('General');
        $this->groups->method('getById')->willReturn($group);
        $this->excludedWebsites->method('getCustomerGroupExcludedWebsites')->willReturn([]);
        $this->counter->expects(self::never())->method('countByGroup');

        self::assertNull($this->provider()->getItem(1)->getData('delete_confirmation'));
        self::assertNull($this->provider()->getItem(0)->getData('delete_confirmation'));
    }

    public function testNoCustomersAreCountedWithoutTheDeletePermission(): void
    {
        $group = $this->createStub(GroupInterface::class);
        $group->method('getCode')->willReturn('Wholesale');
        $this->groups->method('getById')->willReturn($group);
        $this->excludedWebsites->method('getCustomerGroupExcludedWebsites')->willReturn([]);
        $this->allowed = [Resources::VIEW, Resources::SAVE];
        $this->counter->expects(self::never())->method('countByGroup');

        self::assertNull($this->provider()->getItem(7)->getData('delete_confirmation'));
    }

    public function testAGroupWithoutCustomersReportsNothingToReassign(): void
    {
        $group = $this->createStub(GroupInterface::class);
        $group->method('getCode')->willReturn('Empty');
        $this->groups->method('getById')->willReturn($group);
        $this->counter->method('countByGroup')->willReturn([]);

        $item = $this->provider()->getItem(9);

        self::assertStringContainsString('No customers need to be reassigned.', $item->getData('delete_confirmation'));
    }

    public function testLoadingNeedsTheViewPermissionAndAValidIdentifier(): void
    {
        $this->groups->expects(self::never())->method('getById');
        $this->allowed = [Resources::SAVE];
        try {
            $this->provider()->getItem(1);
            self::fail('The view permission must be required.');
        } catch (LocalizedException) {
            $this->allowed = [Resources::VIEW];
        }

        $this->expectException(LocalizedException::class);
        $this->provider()->getItem('1.5');
    }

    public function testANewItemStartsEmptyWithTheDefaultCustomerTaxClass(): void
    {
        $this->taxHelper->method('getDefaultCustomerTaxClass')->willReturn(3);

        $item = $this->provider()->createItem();

        self::assertSame(
            ['id' => null, 'code' => '', 'tax_class_id' => 3, 'excluded_website_ids' => []],
            $item->getData()
        );
    }

    public function testANewItemNeedsTheSavePermission(): void
    {
        $this->allowed = [Resources::VIEW, Resources::DELETE];

        $this->expectException(LocalizedException::class);
        $this->provider()->createItem();
    }

    public function testSavingANewGroupPassesTheFormValuesAndStoresTheNewId(): void
    {
        $saved = $this->createStub(GroupInterface::class);
        $saved->method('getId')->willReturn('21');
        $this->saver->expects(self::once())->method('save')->with(null, 'VIP', '3', ['2'])->willReturn($saved);
        $item = new DataObject(['code' => 'VIP', 'tax_class_id' => '3', 'excluded_website_ids' => ['2']]);

        $this->provider()->saveItem($item);

        self::assertSame('21', $item->getId());
    }

    public function testSavingAnExistingGroupWithoutWebsitesClearsTheExclusions(): void
    {
        $saved = $this->createStub(GroupInterface::class);
        $this->saver->expects(self::once())->method('save')->with(5, 'VIP', '3', [])->willReturn($saved);

        $this->provider()->saveItem(new DataObject(['id' => '5', 'code' => 'VIP', 'tax_class_id' => '3']));
    }

    public function testSavingNeedsTheSavePermissionAndAValidIdentifier(): void
    {
        $this->saver->expects(self::never())->method('save');
        $this->allowed = [Resources::VIEW, Resources::DELETE];
        try {
            $this->provider()->saveItem(new DataObject(['code' => 'VIP', 'tax_class_id' => '3']));
            self::fail('The save permission must be required.');
        } catch (LocalizedException) {
            $this->allowed = [Resources::SAVE];
        }

        $this->expectException(LocalizedException::class);
        $this->provider()->saveItem(new DataObject(['id' => '5x', 'code' => 'VIP', 'tax_class_id' => '3']));
    }

    public function testDeletingReportsHowManyCustomersWereMoved(): void
    {
        $this->counter->expects(self::once())->method('countByGroup')->with([7])->willReturn([7 => 2]);
        $this->groups->expects(self::once())->method('deleteById')->with(7)->willReturn(true);
        $this->messages->expects(self::once())->method('addSuccessMessage')
            ->with('2 customers were moved to the default group "General".');

        $this->provider()->deleteItem(new DataObject(['id' => '7']));
    }

    public function testAGroupWithMoreCustomersThanOneRequestMovesIsRefusedBeforeDeleting(): void
    {
        $this->counter->method('countByGroup')->willReturn([7 => RequestBudget::MAX_CUSTOMERS + 1]);
        $this->groups->expects(self::never())->method('deleteById');
        $this->messages->expects(self::never())->method('addSuccessMessage');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('It has 5001 customers, more than the 5000 that one request can move');
        $this->provider()->deleteItem(new DataObject(['id' => '7']));
    }

    public function testAGroupThatCoreRefusesToDeleteReportsTheCoreMessage(): void
    {
        $this->counter->method('countByGroup')->willReturn([]);
        $this->groups->method('deleteById')->willThrowException(new LocalizedException(__('Cannot delete group.')));
        $this->messages->expects(self::never())->method('addSuccessMessage');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Cannot delete group.');
        $this->provider()->deleteItem(new DataObject(['id' => '7']));
    }

    public function testDeletingNeedsTheDeletePermission(): void
    {
        $this->allowed = [Resources::VIEW, Resources::SAVE];
        $this->groups->expects(self::never())->method('deleteById');

        $this->expectException(LocalizedException::class);
        $this->provider()->deleteItem(new DataObject(['id' => '7']));
    }

    public function testDeletingRejectsAMalformedIdentifier(): void
    {
        $this->groups->expects(self::never())->method('deleteById');

        $this->expectException(LocalizedException::class);
        $this->provider()->deleteItem(new DataObject(['id' => '-1']));
    }

    /**
     * @return list<string>
     */
    private function buttons(Form $form): array
    {
        return array_values(array_map(static fn (Button $button): string => $button->getId(), $form->getButtons()));
    }

    private function provider(): GroupProvider
    {
        $authorization = $this->createStub(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            fn (?string $resource = null): bool => in_array($resource, $this->allowed, true)
        );

        return new GroupProvider(
            $this->groups,
            $this->excludedWebsites,
            $authorization,
            $this->request,
            $this->formBuilder(),
            $this->createStub(CustomerTaxOptions::class),
            $this->createStub(WebsiteOptions::class),
            $this->saver,
            $this->taxHelper,
            $this->counter,
            $this->defaultGroups,
            new ReassignmentText(),
            $this->messages,
            new SelectedIds(),
            new BulkDelete(
                $this->groups,
                $this->counter,
                $this->defaultGroups,
                new RequestBudget(),
                $this->createStub(LoggerInterface::class)
            )
        );
    }

    private function formBuilder(): FormBuilder
    {
        $builder = $this->createStub(FormBuilder::class);
        $builder->method('createForm')->willReturnCallback(
            fn (string $code): Form => new Form(
                $this->createStub(FieldFactory::class),
                $this->createStub(FieldsetFactory::class),
                $this->createStub(ButtonFactory::class)
            )
        );
        $builder->method('createField')->willReturnCallback(
            function (
                string $name,
                string $label = '',
                bool $required = false,
                string $fieldType = 'input',
                array $fieldAttributes = [],
                $options = null
            ): Field {
                $data = [
                    'code' => $name,
                    'label' => $label,
                    'required' => $required,
                    'field_type' => $fieldType,
                    'field_attributes' => $fieldAttributes,
                    'options' => $options,
                ];

                return $this->createdFields[$name] = new Field(null, $data);
            }
        );
        $builder->method('createFieldset')->willReturnCallback(
            fn (string $name, string $label = '', array $fields = []): Fieldset => new Fieldset($name, $label, $fields)
        );
        $builder->method('createButton')->willReturnCallback(
            function (
                string $method,
                string $label,
                string $cssClass = '',
                string $url = '',
                array $subButtons = [],
                bool $primary = false,
                string $id = ''
            ): Button {
                if ($primary) {
                    $this->primaryButtons[$id] = true;
                }

                return new Button($id, $method, $label);
            }
        );

        return $builder;
    }

    public function testDeletingAGroupWithoutCustomersSaysNoneWereMoved(): void
    {
        $this->counter->method('countByGroup')->willReturn([]);
        $this->groups->method('deleteById')->willReturn(true);
        $this->messages->expects(self::once())->method('addSuccessMessage')->with('No customers had to be moved.');

        $this->provider()->deleteItem(new DataObject(['id' => '7']));
    }
}
