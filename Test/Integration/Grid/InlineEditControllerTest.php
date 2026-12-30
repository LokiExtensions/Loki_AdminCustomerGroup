<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\Customer\Api\Data\GroupExtensionInterfaceFactory;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Tax\Api\Data\TaxClassInterfaceFactory;
use Magento\Tax\Api\TaxClassRepositoryInterface;
use Magento\Tax\Model\ClassModel;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class InlineEditControllerTest extends AbstractBackendController
{
    protected $resource = Resources::SAVE;
    protected $uri = 'backend/loki_customer_group/index/inlineEdit';
    protected $httpMethod = 'POST';

    public function testNameAndTaxClassAreSavedAndExclusionsStay(): void
    {
        $id = $this->createGroup('LokiInline Source', [1]);
        $taxClass = $this->createTaxClass('LokiInline tax');

        $result = $this->post(['items' => [$id => [
            'customer_group_code' => 'LokiInline Renamed',
            'tax_class_id' => (string)$taxClass,
            'customer_group_id' => (string)$id,
        ]]]);

        self::assertSame(['messages' => [], 'error' => false], $result);
        $group = $this->getRepository()->getById($id);
        self::assertSame('LokiInline Renamed', $group->getCode());
        self::assertSame($taxClass, (int)$group->getTaxClassId());
        self::assertEquals([1], $group->getExtensionAttributes()->getExcludeWebsiteIds());
    }

    public function testOnlyTheTaxClassCanBeSent(): void
    {
        $id = $this->createGroup('LokiInline Tax Only');
        $taxClass = $this->createTaxClass('LokiInline tax two');

        $result = $this->post(['items' => [$id => ['tax_class_id' => (string)$taxClass]]]);

        self::assertFalse($result['error']);
        $group = $this->getRepository()->getById($id);
        self::assertSame('LokiInline Tax Only', $group->getCode());
        self::assertSame($taxClass, (int)$group->getTaxClassId());
    }

    public function testGuestGroupNameIsRejectedButItsTaxClassCanChange(): void
    {
        $original = $this->getRepository()->getById(0);
        $taxClass = $this->createTaxClass('LokiInline guest tax');

        $renamed = $this->post(['items' => [0 => [
            'customer_group_code' => 'Visitors',
            'tax_class_id' => (string)$original->getTaxClassId(),
        ]]]);
        self::assertTrue($renamed['error']);
        self::assertSame(['[ID: 0] The name of the NOT LOGGED IN group cannot be changed.'], $renamed['messages']);
        self::assertSame('NOT LOGGED IN', $this->getRepository()->getById(0)->getCode());

        $this->resetRequest();
        $retaxed = $this->post(['items' => [0 => [
            'customer_group_code' => 'NOT LOGGED IN',
            'tax_class_id' => (string)$taxClass,
        ]]]);
        self::assertFalse($retaxed['error']);
        self::assertSame($taxClass, (int)$this->getRepository()->getById(0)->getTaxClassId());
    }

    public function testPartialFailureSavesTheValidRowsAndReportsTheOthers(): void
    {
        $good = $this->createGroup('LokiInline Good');
        $bad = $this->createGroup('LokiInline Bad');

        $result = $this->post(['items' => [
            $bad => ['customer_group_code' => str_repeat('x', 33), 'tax_class_id' => '3'],
            $good => ['customer_group_code' => 'LokiInline Good Saved', 'tax_class_id' => '3'],
            99999999 => ['customer_group_code' => 'Missing', 'tax_class_id' => '3'],
            ($good + 1000000) => ['customer_group_code' => 'Missing', 'tax_class_id' => '3'],
        ]]);

        self::assertTrue($result['error']);
        self::assertSame('LokiInline Good Saved', $this->getRepository()->getById($good)->getCode());
        self::assertSame('LokiInline Bad', $this->getRepository()->getById($bad)->getCode());
        self::assertStringStartsWith('[ID: ' . $bad . '] Enter a valid customer group name', $result['messages'][0]);
        self::assertCount(3, $result['messages']);
        self::assertSame('[ID: 99999999] The customer group does not exist.', $result['messages'][1]);
    }

    public function testInvalidTaxClassIsRejected(): void
    {
        $id = $this->createGroup('LokiInline Invalid Tax');
        $result = $this->post(['items' => [$id => ['tax_class_id' => '999999']]]);
        self::assertTrue($result['error']);
        self::assertSame(3, (int)$this->getRepository()->getById($id)->getTaxClassId());
    }

    public function testInvalidShapesAreRejectedWithoutChanges(): void
    {
        $id = $this->createGroup('LokiInline Shape');
        $shapes = [
            'no items' => [],
            'string items' => ['items' => 'x'],
            'unknown field' => ['items' => [$id => ['customer_group_code' => 'x', 'excluded_website_ids' => [1]]]],
            'array value' => ['items' => [$id => ['customer_group_code' => ['x']]]],
            'foreign index' => ['items' => [$id => ['customer_group_code' => 'x', 'customer_group_id' => '1']]],
            'padded id' => ['items' => ['0' . $id => ['customer_group_code' => 'x']]],
        ];
        foreach ($shapes as $name => $post) {
            $this->resetRequest();
            $result = $this->post($post);
            self::assertTrue($result['error'], $name);
            self::assertCount(1, $result['messages'], $name);
        }
        self::assertSame('LokiInline Shape', $this->getRepository()->getById($id)->getCode());
    }

    public function testInvalidFormKeyChangesNothing(): void
    {
        $id = $this->createGroup('LokiInline Key');
        $this->getRequest()->setMethod('POST')->setPostValue([
            'items' => [$id => ['customer_group_code' => 'Changed']],
            'form_key' => 'invalid',
        ]);
        $this->dispatch($this->uri);
        self::assertSame('LokiInline Key', $this->getRepository()->getById($id)->getCode());
    }

    public function testGetChangesNothing(): void
    {
        $id = $this->createGroup('LokiInline Get');
        $this->getRequest()->setMethod('GET')->setParam('items', [$id => ['customer_group_code' => 'Changed']]);
        $this->dispatch($this->uri);
        self::assertSame('LokiInline Get', $this->getRepository()->getById($id)->getCode());
    }

    private function post(array $data, ?string $formKey = null): array
    {
        if ($formKey !== null) {
            $data['form_key'] = $formKey;
        }
        $this->getRequest()->setMethod('POST')->setPostValue($data);
        $this->dispatch($this->uri);

        return json_decode((string)$this->getResponse()->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    private function getRepository(): GroupRepositoryInterface
    {
        return $this->_objectManager->get(GroupRepositoryInterface::class);
    }

    private function createTaxClass(string $name): int
    {
        $class = $this->_objectManager->get(TaxClassInterfaceFactory::class)->create();
        $class->setClassName($name);
        $class->setClassType(ClassModel::TAX_CLASS_TYPE_CUSTOMER);

        return (int)$this->_objectManager->get(TaxClassRepositoryInterface::class)->save($class);
    }

    private function createGroup(string $code, array $excludedWebsiteIds = []): int
    {
        $group = $this->_objectManager->get(GroupInterfaceFactory::class)->create();
        $group->setCode($code);
        $group->setTaxClassId(3);
        $extension = $this->_objectManager->get(GroupExtensionInterfaceFactory::class)->create();
        $extension->setExcludeWebsiteIds($excludedWebsiteIds);
        $group->setExtensionAttributes($extension);

        return (int)$this->getRepository()->save($group)->getId();
    }
}
