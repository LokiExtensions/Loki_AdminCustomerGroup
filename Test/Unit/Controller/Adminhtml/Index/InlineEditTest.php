<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\InlineEdit;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Loki\AdminCustomerGroup\Group\InlineEdit as InlineEditor;
use Loki\AdminCustomerGroup\Group\InlineEditInput;
use Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\ControllerTestCase;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

class InlineEditTest extends ControllerTestCase
{
    private mixed $data = null;

    public function testAnInvalidFormKeyIsAnErrorInTheMessageFormatOfTheGrid(): void
    {
        $editor = $this->createMock(InlineEditor::class);
        $editor->expects(self::never())->method('execute');

        $this->controller($editor, false)->execute();

        self::assertSame(
            ['messages' => ['Invalid Form Key. Please refresh the page.'], 'error' => true],
            $this->data
        );
    }

    public function testMalformedItemsAreAnError(): void
    {
        $this->params['items'] = 'nonsense';
        $editor = $this->createMock(InlineEditor::class);
        $editor->expects(self::never())->method('execute');

        $this->controller($editor)->execute();

        self::assertTrue($this->data['error']);
        self::assertCount(1, $this->data['messages']);
    }

    public function testParsedChangesAreAppliedAndTheEditorResultIsReturned(): void
    {
        $this->params['items'] = ['3' => ['customer_group_code' => 'VIP', 'tax_class_id' => '4']];
        $outcome = ['messages' => [], 'error' => false];
        $editor = $this->createMock(InlineEditor::class);
        $editor->expects(self::once())->method('execute')
            ->with(self::callback(static fn (array $changes): bool => array_keys($changes) === [3]))
            ->willReturn($outcome);

        $this->controller($editor)->execute();

        self::assertSame($outcome, $this->data);
    }

    private function controller(InlineEditor $editor, bool $validKey = true): InlineEdit
    {
        $json = $this->createMock(Json::class);
        $json->method('setData')->willReturnCallback(function (mixed $data) use ($json): Json {
            $this->data = $data;
            return $json;
        });
        $factory = $this->createStub(JsonFactory::class);
        $factory->method('create')->willReturn($json);

        return new InlineEdit($this->context(), $factory, new InlineEditInput(new SelectedIds()), $editor, $this->formKey($validKey));
    }
}
