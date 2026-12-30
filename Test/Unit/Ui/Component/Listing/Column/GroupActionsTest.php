<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Ui\Component\Listing\Column;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Ui\Component\Listing\Column\GroupActions;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponent\Processor;
use Magento\Framework\View\Element\UiComponentFactory;
use PHPUnit\Framework\TestCase;

class GroupActionsTest extends TestCase
{
    public function testDeleteActionIsRemovedWithoutDeletePermission(): void
    {
        $items = $this->prepare(false, false)['data']['items'];
        self::assertSame(['edit'], array_keys($items[0]['actions']));
        self::assertSame(['edit'], array_keys($items[1]['actions']));
    }

    public function testDeleteActionIsKeptWithDeletePermission(): void
    {
        $items = $this->prepare(true, false)['data']['items'];
        self::assertSame(['edit', 'delete'], array_keys($items[1]['actions']));
    }

    public function testDuplicateActionFollowsTheSavePermissionAndPostsToTheModuleEndpoint(): void
    {
        $items = $this->prepare(false, true)['data']['items'];
        self::assertSame(['edit', 'duplicate'], array_keys($items[1]['actions']));
        self::assertSame(['edit', 'duplicate'], array_keys($items[0]['actions']));
        self::assertTrue($items[1]['actions']['duplicate']['post']);
        self::assertSame('http://example.test/loki_customer_group/index/duplicate?id=5', $items[1]['actions']['duplicate']['href']);
        self::assertSame('Duplicate', (string)$items[1]['actions']['duplicate']['label']);
    }

    public function testActionsAreKeptInOrderWithBothPermissions(): void
    {
        $items = $this->prepare(true, true)['data']['items'];
        self::assertSame(['edit', 'duplicate', 'delete'], array_keys($items[1]['actions']));
    }

    public function testDataSourceWithoutItemsIsReturnedUntouched(): void
    {
        self::assertSame(['data' => []], $this->createColumn(false)->prepareDataSource(['data' => []]));
    }

    private function prepare(bool $canDelete, bool $canSave): array
    {
        return $this->createColumn($canDelete, $canSave)->prepareDataSource(['data' => ['items' => [
            ['customer_group_id' => 0, 'customer_group_code' => 'NOT LOGGED IN'],
            ['customer_group_id' => 5, 'customer_group_code' => 'Wholesale'],
        ]]]);
    }

    private function createColumn(bool $canDelete, bool $canSave = false): GroupActions
    {
        $context = $this->createStub(ContextInterface::class);
        $context->method('getProcessor')->willReturn($this->createStub(Processor::class));
        $urlBuilder = $this->createStub(UrlInterface::class);
        $urlBuilder->method('getUrl')->willReturnCallback(
            static fn (string $path, array $params = []): string => 'http://example.test/' . $path
                . ($params === [] ? '' : '?' . http_build_query($params))
        );
        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeHtml')->willReturnArgument(0);
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            static fn (string $resource): bool => ($canDelete && $resource === Resources::DELETE)
                || ($canSave && $resource === Resources::SAVE)
        );
        $groupManagement = $this->createStub(GroupManagementInterface::class);
        $groupManagement->method('isReadonly')->willReturnCallback(static fn ($id): bool => (int)$id === 0);

        return new GroupActions(
            $context,
            $this->createStub(UiComponentFactory::class),
            $urlBuilder,
            $escaper,
            $authorization,
            [],
            ['name' => 'actions'],
            $groupManagement
        );
    }

    public function testOtherPartsOfTheDataSourceSurvive(): void
    {
        $result = $this->createColumn(true, true)->prepareDataSource([
            'data' => ['items' => [['customer_group_id' => 5, 'customer_group_code' => 'Wholesale', 'actions' => ['edit' => []]]]],
            'config' => ['x' => 1],
        ]);

        self::assertSame(['x' => 1], $result['config']);
        self::assertSame(['data', 'config'], array_keys($result));
        self::assertSame(['data' => [], 'config' => ['x' => 1]], $this->createColumn(false)->prepareDataSource(['data' => [], 'config' => ['x' => 1]]));
    }
}
