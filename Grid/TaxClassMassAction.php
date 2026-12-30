<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Loki\AdminComponents\Grid\MassAction\MassAction;
use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\Framework\UrlFactory;
use Magento\Tax\Model\TaxClass\Source\Customer as CustomerTaxOptions;

class TaxClassMassAction extends MassAction
{
    public function __construct(UrlFactory $urlFactory, private readonly CustomerTaxOptions $taxOptions)
    {
        parent::__construct($urlFactory, (string)__('Change Tax Class'), '', [], [
            'acl_resource' => Resources::SAVE,
        ]);
    }

    public function getSubActions(): array
    {
        $subActions = [];
        foreach ($this->taxOptions->toOptionArray() as $option) {
            $subActions[] = new MassAction(
                $this->urlFactory,
                (string)$option['label'],
                'loki_customer_group/index/massTaxClass',
                ['tax_class_id' => (int)$option['value']],
                ['confirm' => (string)__(
                    'Set the tax class of the selected customer groups to "%1"?',
                    (string)$option['label']
                )]
            );
        }

        return $subActions;
    }
}
