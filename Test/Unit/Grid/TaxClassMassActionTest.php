<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminComponents\Grid\MassAction\MassAction;
use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Grid\TaxClassMassAction;
use Magento\Framework\Url;
use Magento\Framework\UrlFactory;
use Magento\Tax\Model\TaxClass\Source\Customer as CustomerTaxOptions;
use PHPUnit\Framework\TestCase;

class TaxClassMassActionTest extends TestCase
{
    public function testIsGatedOnTheSavePermissionAndHasNoUrlOfItsOwn(): void
    {
        $action = $this->action();

        self::assertSame('Change Tax Class', $action->getLabel());
        self::assertSame(Resources::SAVE, $action->getAclResource());
        self::assertSame('', $action->getUrl());
    }

    public function testEveryCustomerTaxClassBecomesASubActionPostingItsId(): void
    {
        $subActions = $this->action()->getSubActions();

        self::assertCount(2, $subActions);
        self::assertContainsOnlyInstancesOf(MassAction::class, $subActions);
        self::assertSame('Retail Customer', $subActions[0]->getLabel());
        self::assertSame('loki_customer_group/index/massTaxClass?tax_class_id=3', $subActions[0]->getUrl());
        self::assertSame('loki_customer_group/index/massTaxClass?tax_class_id=4', $subActions[1]->getUrl());
        self::assertSame(
            'Set the tax class of the selected customer groups to "Wholesale"?',
            $subActions[1]->getConfirm()
        );
    }

    private function action(): TaxClassMassAction
    {
        $url = $this->createStub(Url::class);
        $url->method('getUrl')->willReturnCallback(
            static fn (string $path, array $params): string => $path . '?' . http_build_query($params)
        );
        $urlFactory = $this->createStub(UrlFactory::class);
        $urlFactory->method('create')->willReturn($url);
        $options = $this->createStub(CustomerTaxOptions::class);
        $options->method('toOptionArray')->willReturn([
            ['value' => '3', 'label' => 'Retail Customer'],
            ['value' => '4', 'label' => 'Wholesale'],
        ]);

        return new TaxClassMassAction($urlFactory, $options);
    }

    public function testSubActionsPostTheTaxClassAsAnInteger(): void
    {
        $posted = [];
        $url = $this->createStub(Url::class);
        $url->method('getUrl')->willReturnCallback(
            static function (string $path, array $params) use (&$posted): string {
                $posted[] = $params;
                return $path;
            }
        );
        $urlFactory = $this->createStub(UrlFactory::class);
        $urlFactory->method('create')->willReturn($url);
        $options = $this->createStub(CustomerTaxOptions::class);
        $options->method('toOptionArray')->willReturn([['value' => '3', 'label' => 'Retail Customer']]);

        (new TaxClassMassAction($urlFactory, $options))->getSubActions()[0]->getUrl();

        self::assertSame([['tax_class_id' => 3]], $posted);
    }
}
