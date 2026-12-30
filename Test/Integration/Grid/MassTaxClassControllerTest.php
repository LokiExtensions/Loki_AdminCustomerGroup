<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Grid;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Grid\RequestBudget;
use Magento\Customer\Api\Data\GroupExtensionInterfaceFactory;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Message\MessageInterface;
use Magento\Tax\Api\Data\TaxClassInterfaceFactory;
use Magento\Tax\Api\TaxClassRepositoryInterface;
use Magento\Tax\Model\ClassModel;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class MassTaxClassControllerTest extends AbstractBackendController
{
    protected $resource = Resources::SAVE;
    protected $uri = 'backend/loki_customer_group/index/massTaxClass';
    protected $httpMethod = 'POST';

    public function testSelectedGroupsGetTheTaxClassAndKeepTheirNameAndExclusions(): void
    {
        $taxClass = $this->createTaxClass('LokiBulkTax wholesale');
        $first = $this->createGroup('LokiBulkTax One', [1]);
        $second = $this->createGroup('LokiBulkTax Two');
        $this->post(['selected' => [$first, $second], 'tax_class_id' => $taxClass]);

        foreach ([$first => 'LokiBulkTax One', $second => 'LokiBulkTax Two'] as $id => $code) {
            $group = $this->getRepository()->getById($id);
            self::assertSame($taxClass, (int)$group->getTaxClassId());
            self::assertSame($code, $group->getCode());
        }
        self::assertEquals([1], $this->getRepository()->getById($first)->getExtensionAttributes()->getExcludeWebsiteIds());
        $this->assertSessionMessages(
            self::equalTo([
                '2 customer groups now use the tax class &quot;LokiBulkTax wholesale&quot;: #' . $first . ', #' . $second . '.',
            ]),
            MessageInterface::TYPE_SUCCESS
        );
    }

    public function testPartialSuccessReportsUnchangedAndMissingGroupsSeparately(): void
    {
        $taxClass = $this->createTaxClass('LokiBulkTax partial');
        $changed = $this->createGroup('LokiBulkTax Changed');
        $unchanged = $this->createGroup('LokiBulkTax Unchanged', [], $taxClass);

        $this->post(['selected' => [$changed, $unchanged, 99999999], 'tax_class_id' => $taxClass]);

        $this->assertSessionMessages(
            self::equalTo(['Customer group #' . $changed . ' now uses the tax class &quot;LokiBulkTax partial&quot;.']),
            MessageInterface::TYPE_SUCCESS
        );
        $this->assertSessionMessages(
            self::equalTo(['Already using the tax class &quot;LokiBulkTax partial&quot; and left as they are: #' . $unchanged . '.']),
            MessageInterface::TYPE_NOTICE
        );
        $this->assertSessionMessages(
            self::equalTo(['Customer group #99999999: The customer group does not exist.']),
            MessageInterface::TYPE_ERROR
        );
    }

    public function testSelectAllWithExclusionsAndSearchTouchesOnlyTheFilteredRest(): void
    {
        $taxClass = $this->createTaxClass('LokiBulkTax all');
        $ids = [];
        foreach (['A', 'B', 'C'] as $suffix) {
            $ids[$suffix] = $this->createGroup('LokiBulkAll ' . $suffix);
        }
        $other = $this->createGroup('LokiBulkOther');

        $this->post([
            'excluded' => [$ids['B']],
            'search' => 'LokiBulkAll',
            'tax_class_id' => $taxClass,
            'namespace' => 'customer_group_listing',
        ]);

        self::assertSame($taxClass, (int)$this->getRepository()->getById($ids['A'])->getTaxClassId());
        self::assertSame($taxClass, (int)$this->getRepository()->getById($ids['C'])->getTaxClassId());
        self::assertSame(3, (int)$this->getRepository()->getById($ids['B'])->getTaxClassId());
        self::assertSame(3, (int)$this->getRepository()->getById($other)->getTaxClassId());
    }

    public function testSelectAllWithoutExclusionsUsesTheWholeFilteredSet(): void
    {
        $taxClass = $this->createTaxClass('LokiBulkTax whole');
        $first = $this->createGroup('LokiBulkWhole One');
        $second = $this->createGroup('LokiBulkWhole Two');
        $this->post(['excluded' => 'false', 'search' => 'LokiBulkWhole', 'tax_class_id' => $taxClass]);

        self::assertSame($taxClass, (int)$this->getRepository()->getById($first)->getTaxClassId());
        self::assertSame($taxClass, (int)$this->getRepository()->getById($second)->getTaxClassId());
    }

    public function testGuestGroupKeepsItsNameWhileTheTaxClassChanges(): void
    {
        $taxClass = $this->createTaxClass('LokiBulkTax guest');
        $this->post(['selected' => [0], 'tax_class_id' => $taxClass]);

        $guest = $this->getRepository()->getById(0);
        self::assertSame('NOT LOGGED IN', $guest->getCode());
        self::assertSame($taxClass, (int)$guest->getTaxClassId());
    }

    public function testInvalidTaxClassesAreRejectedWithoutChanges(): void
    {
        $group = $this->createGroup('LokiBulkTax Invalid');
        $propertyTaxClass = $this->createTaxClass('LokiBulkTax property', ClassModel::TAX_CLASS_TYPE_PRODUCT);
        $invalidValues = [999999, 'abc', '', $propertyTaxClass, null];
        foreach ($invalidValues as $invalid) {
            $this->resetRequest();
            $this->post(['selected' => [$group], 'tax_class_id' => $invalid]);
            self::assertSame(3, (int)$this->getRepository()->getById($group)->getTaxClassId());
        }
        $this->assertSessionMessages(
            self::equalTo(array_fill(0, count($invalidValues), 'Select a valid customer tax class.')),
            MessageInterface::TYPE_ERROR
        );
    }

    public function testInvalidSelectionsAreRejected(): void
    {
        $taxClass = $this->createTaxClass('LokiBulkTax selection');
        foreach ([[], ['selected' => []], ['selected' => ['1 OR 1=1']], ['selected' => 'x'], ['excluded' => 'true']] as $post) {
            $this->resetRequest();
            $this->post($post + ['tax_class_id' => $taxClass]);
        }
        self::assertSame(
            3,
            (int)$this->getRepository()->getById(1)->getTaxClassId()
        );
        $this->assertSessionMessages(
            self::logicalNot(self::equalTo([])),
            MessageInterface::TYPE_ERROR
        );
    }

    public function testInvalidFormKeyChangesNothing(): void
    {
        $taxClass = $this->createTaxClass('LokiBulkTax key');
        $group = $this->createGroup('LokiBulkTax Key');
        $this->post(['selected' => [$group], 'tax_class_id' => $taxClass, 'form_key' => 'invalid']);
        self::assertSame(3, (int)$this->getRepository()->getById($group)->getTaxClassId());
    }

    public function testGetChangesNothing(): void
    {
        $taxClass = $this->createTaxClass('LokiBulkTax get');
        $group = $this->createGroup('LokiBulkTax Get');
        $this->getRequest()->setMethod('GET')->setParams(['selected' => [$group], 'tax_class_id' => $taxClass]);
        $this->dispatch($this->uri);
        self::assertSame(3, (int)$this->getRepository()->getById($group)->getTaxClassId());
    }

    public function testOneRequestChangesAtMostTheGroupBudgetAndReportsTheRest(): void
    {
        $taxClass = $this->createTaxClass('LokiBulkTax budget');
        $connection = $this->_objectManager->get(ResourceConnection::class)->getConnection();
        $rows = [];
        for ($index = 0; $index < RequestBudget::MAX_GROUPS + 2; $index++) {
            $rows[] = ['customer_group_code' => sprintf('LokiBudget %04d', $index), 'tax_class_id' => 3];
        }
        $connection->insertMultiple($connection->getTableName('customer_group'), $rows);
        $ids = array_map('intval', $connection->fetchCol(
            $connection->select()->from($connection->getTableName('customer_group'), 'customer_group_id')
                ->where('customer_group_code LIKE ?', 'LokiBudget %')->order('customer_group_id ASC')
        ));

        $this->post(['selected' => $ids, 'tax_class_id' => $taxClass]);

        $remaining = array_slice($ids, RequestBudget::MAX_GROUPS);
        $this->assertSessionMessages(
            self::equalTo([
                'Not processed (2): #' . implode(', #', $remaining)
                . '. One request changes at most 500 groups; run the action again.',
            ]),
            MessageInterface::TYPE_NOTICE
        );
        self::assertSame($taxClass, (int)$this->getRepository()->getById($ids[RequestBudget::MAX_GROUPS - 1])->getTaxClassId());
        self::assertSame(3, (int)$this->getRepository()->getById($remaining[0])->getTaxClassId());
    }

    private function post(array $data): void
    {
        $this->getRequest()->setMethod('POST')->setPostValue($data);
        $this->dispatch($this->uri);
    }

    private function getRepository(): GroupRepositoryInterface
    {
        return $this->_objectManager->get(GroupRepositoryInterface::class);
    }

    private function createTaxClass(string $name, string $type = ClassModel::TAX_CLASS_TYPE_CUSTOMER): int
    {
        $class = $this->_objectManager->get(TaxClassInterfaceFactory::class)->create();
        $class->setClassName($name);
        $class->setClassType($type);

        return (int)$this->_objectManager->get(TaxClassRepositoryInterface::class)->save($class);
    }

    private function createGroup(string $code, array $excludedWebsiteIds = [], int $taxClass = 3): int
    {
        $group = $this->_objectManager->get(GroupInterfaceFactory::class)->create();
        $group->setCode($code);
        $group->setTaxClassId($taxClass);
        $extension = $this->_objectManager->get(GroupExtensionInterfaceFactory::class)->create();
        $extension->setExcludeWebsiteIds($excludedWebsiteIds);
        $group->setExtensionAttributes($extension);

        return (int)$this->getRepository()->save($group)->getId();
    }
}
