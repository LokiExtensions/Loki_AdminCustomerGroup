<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Plugin;

use Loki\AdminComponents\Component\Grid\GridViewModel;
use Loki\AdminComponents\Grid\Column\Column;
use Loki\AdminComponents\UiComponent\ListingDefinitionReader;
use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Plugin\GridInlineEditAccess;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\DataObject;
use PHPUnit\Framework\TestCase;

class GridInlineEditAccessTest extends TestCase
{
    private const INLINE = ListingDefinitionReader::CELL_TEMPLATE_INLINE_EDIT;

    public function testWithoutSavePermissionTheEditorFallsBackToTheReadOnlyCell(): void
    {
        $plugin = $this->plugin(false);
        $grid = $this->grid('customer_group_listing');

        self::assertSame(
            ListingDefinitionReader::CELL_TEMPLATE_SELECT,
            $plugin->afterGetCellTemplate($grid, self::INLINE, new DataObject(), new Column(['options' => [['value' => 1]]]))
        );
        self::assertSame(
            'Loki_AdminComponents::grid/cell/default.phtml',
            $plugin->afterGetCellTemplate($grid, self::INLINE, new DataObject(), new Column(['options' => []]))
        );
    }

    public function testWithSavePermissionOtherTemplatesAndOtherGridsStayAsTheyAre(): void
    {
        $column = new Column([]);
        self::assertSame(
            self::INLINE,
            $this->plugin(true)->afterGetCellTemplate($this->grid('customer_group_listing'), self::INLINE, new DataObject(), $column)
        );
        self::assertSame(
            self::INLINE,
            $this->plugin(false)->afterGetCellTemplate($this->grid('cms_page_listing'), self::INLINE, new DataObject(), $column)
        );
        self::assertSame(
            'x.phtml',
            $this->plugin(false)->afterGetCellTemplate($this->grid('customer_group_listing'), 'x.phtml', new DataObject(), $column)
        );
    }

    private function grid(string $namespace): GridViewModel
    {
        $grid = $this->createStub(GridViewModel::class);
        $grid->method('getNamespace')->willReturn($namespace);

        return $grid;
    }

    private function plugin(bool $canSave): GridInlineEditAccess
    {
        $authorization = $this->createStub(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            static fn (string $resource): bool => $canSave && $resource === Resources::SAVE
        );

        return new GridInlineEditAccess($authorization);
    }
}
