<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Plugin;

use Loki\AdminComponents\Component\Grid\GridViewModel;
use Loki\AdminComponents\Grid\Column\Column;
use Loki\AdminComponents\UiComponent\ListingDefinitionReader;
use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\DataObject;

class GridInlineEditAccess
{
    private const DEFAULT_CELL_TEMPLATE = 'Loki_AdminComponents::grid/cell/default.phtml';

    public function __construct(private readonly AuthorizationInterface $authorization)
    {
    }

    public function afterGetCellTemplate(
        GridViewModel $subject,
        string $result,
        DataObject $item,
        Column $column
    ): string {
        if ($result !== ListingDefinitionReader::CELL_TEMPLATE_INLINE_EDIT
            || $subject->getNamespace() !== GridDeleteImpact::GRID_NAMESPACE
            || $this->authorization->isAllowed(Resources::SAVE)
        ) {
            return $result;
        }

        return $column->getData('options')
            ? ListingDefinitionReader::CELL_TEMPLATE_SELECT
            : self::DEFAULT_CELL_TEMPLATE;
    }
}
