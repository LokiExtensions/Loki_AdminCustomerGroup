<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Form;

use Loki\AdminComponents\Component\Form\FormRepository;
use Loki\AdminComponents\Component\Form\FormViewModel;
use Loki\AdminComponents\Form\Field\Field;
use Loki\AdminComponents\Form\Fieldset\Fieldset;
use Loki\AdminComponents\Form\Item\ItemResolver;
use Loki\AdminCustomerGroup\Component\Form\GroupViewModel;
use Loki\Components\Component\ComponentInterface;
use Loki\Components\Util\JsPropertyResolver;
use Magento\Framework\DataObject;
use Magento\Framework\Url;
use Magento\Framework\UrlFactory;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\TestCase;

class GroupViewModelTest extends TestCase
{
    public function testConfirmationIdentifiesLoadedGroupAndExplainsReassignment(): void
    {
        $repository = $this->createStub(FormRepository::class);
        $repository->method('getPrimaryKey')->willReturn('id');
        $component = $this->createStub(ComponentInterface::class);
        $component->method('getRepository')->willReturn($repository);
        $component->method('getJsPropertyResolver')->willReturn(new JsPropertyResolver());
        $block = (new \ReflectionClass(Template::class))->newInstanceWithoutConstructor();
        $block->setData('acl_resource', 'Loki_AdminCustomerGroup::group_view');
        $viewModel = $this->createPartialMock(GroupViewModel::class, ['getFieldsets', 'getIndexUrl']);
        $viewModel->setComponent($component);
        $viewModel->setBlock($block);
        $viewModel->method('getFieldsets')->willReturn([
            new Fieldset('base', 'Group Information', [new Field(null, ['code' => 'code'])]),
        ]);
        $viewModel->method('getIndexUrl')->willReturn('/admin/loki_customer_group/index/index');
        $resolver = $this->createStub(ItemResolver::class);
        $resolver->method('resolve')->willReturn(new DataObject(['id' => 42, 'code' => 'Wholesale <West>']));
        (new \ReflectionProperty(FormViewModel::class, 'itemResolver'))->setValue($viewModel, $resolver);
        $this->setUrlFactory($viewModel);

        $data = $viewModel->getJsData();

        $this->assertSame('LokiAdminCustomerGroupForm', $viewModel->getJsComponentName());
        $this->assertSame(
            'Delete customer group "Wholesale <West>" (ID 42)?'
                . ' Customers in this group will be reassigned to their default group.',
            $data['deleteConfirmationMessage']
        );
        $this->assertSame(['id' => 42, 'code' => 'Wholesale <West>'], $data['item']);
        $this->assertSame(
            'https://example.test/admin/loki_customer_group/index/duplicate/key/abc/',
            $data['duplicateUrl']
        );
    }

    public function testProviderConfirmationReplacesTheFallbackAndStaysOutOfTheItem(): void
    {
        $repository = $this->createStub(FormRepository::class);
        $repository->method('getPrimaryKey')->willReturn('id');
        $component = $this->createStub(ComponentInterface::class);
        $component->method('getRepository')->willReturn($repository);
        $component->method('getJsPropertyResolver')->willReturn(new JsPropertyResolver());
        $block = (new \ReflectionClass(Template::class))->newInstanceWithoutConstructor();
        $block->setData('additional_item_data', ['delete_confirmation']);
        $viewModel = $this->createPartialMock(GroupViewModel::class, ['getFieldsets', 'getIndexUrl']);
        $viewModel->setComponent($component);
        $viewModel->setBlock($block);
        $viewModel->method('getFieldsets')->willReturn([
            new Fieldset('base', 'Group Information', [new Field(null, ['code' => 'code'])]),
        ]);
        $resolver = $this->createStub(ItemResolver::class);
        $resolver->method('resolve')->willReturn(new DataObject([
            'id' => 42,
            'code' => 'Wholesale',
            'delete_confirmation' => 'Delete? 3 customers will be reassigned.',
        ]));
        (new \ReflectionProperty(FormViewModel::class, 'itemResolver'))->setValue($viewModel, $resolver);
        $this->setUrlFactory($viewModel);

        $data = $viewModel->getJsData();

        $this->assertSame('Delete? 3 customers will be reassigned.', $data['deleteConfirmationMessage']);
        $this->assertSame(['id' => 42, 'code' => 'Wholesale'], $data['item']);
    }

    private function setUrlFactory(GroupViewModel $viewModel): void
    {
        $url = $this->createStub(Url::class);
        $url->method('getUrl')->with('loki_customer_group/index/duplicate')
            ->willReturn('https://example.test/admin/loki_customer_group/index/duplicate/key/abc/');
        $factory = $this->createStub(UrlFactory::class);
        $factory->method('create')->willReturn($url);
        (new \ReflectionProperty(FormViewModel::class, 'urlFactory'))->setValue($viewModel, $factory);
    }
}
