<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractGroupAction;
use Loki\AdminCustomerGroup\Controller\Adminhtml\AbstractPostAction;
use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\Customers;
use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\Delete;
use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\Duplicate;
use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\Edit;
use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\Export;
use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\Index;
use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\InlineEdit;
use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\MassDelete;
use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\MassTaxClass;
use Magento\Backend\App\Action\Context;
use PHPUnit\Framework\Attributes\DataProvider;

class ControllerAccessTest extends ControllerTestCase
{
    public static function controllers(): array
    {
        return [
            'index' => [Index::class, Resources::VIEW],
            'export' => [Export::class, Resources::VIEW],
            'inline edit' => [InlineEdit::class, Resources::SAVE],
            'duplicate' => [Duplicate::class, Resources::SAVE],
            'mass tax class' => [MassTaxClass::class, Resources::SAVE],
            'delete' => [Delete::class, Resources::DELETE],
            'mass delete' => [MassDelete::class, Resources::DELETE],
        ];
    }

    #[DataProvider('controllers')]
    public function testNeedsTheViewPermissionAndItsOwnPermission(string $class, string $resource): void
    {
        $this->allowed = [Resources::VIEW, $resource];
        self::assertTrue($this->isAllowed($class));

        $this->allowed = [$resource];
        self::assertSame($resource === Resources::VIEW, $this->isAllowed($class));

        $this->allowed = array_values(array_diff([Resources::VIEW, Resources::SAVE, Resources::DELETE], [$resource]));
        self::assertFalse($this->isAllowed($class));

        $this->allowed = [];
        self::assertFalse($this->isAllowed($class));
    }

    #[DataProvider('controllers')]
    public function testDeclaresTheResourceTheCoreAclCheckUses(string $class, string $resource): void
    {
        self::assertSame($resource, $class::ADMIN_RESOURCE);
    }

    public function testEveryConcreteControllerDeclaresItsOwnResource(): void
    {
        $files = glob(dirname(__DIR__, 4) . '/Controller/Adminhtml/Index/*.php');
        self::assertNotEmpty($files);
        foreach ($files as $file) {
            $class = 'Loki\\AdminCustomerGroup\\Controller\\Adminhtml\\Index\\' . basename($file, '.php');
            $constant = (new \ReflectionClass($class))->getReflectionConstant('ADMIN_RESOURCE');
            self::assertNotFalse($constant, $class);
            self::assertSame($class, $constant->getDeclaringClass()->getName(), $class . ' inherits its resource');
            self::assertContains($constant->getValue(), [Resources::VIEW, Resources::SAVE, Resources::DELETE], $class);
        }
    }

    public function testTheAbstractActionsDoNotProvideAResource(): void
    {
        foreach ([AbstractGroupAction::class, AbstractPostAction::class] as $class) {
            $constant = (new \ReflectionClass($class))->getReflectionConstant('ADMIN_RESOURCE');
            self::assertSame('Magento\\Backend\\App\\AbstractAction', $constant->getDeclaringClass()->getName());
        }
    }

    public function testOpeningAnExistingGroupNeedsOnlyTheViewPermission(): void
    {
        $this->params['id'] = '4';
        $this->allowed = [Resources::VIEW];

        self::assertTrue($this->isAllowed(Edit::class));
    }

    public function testCreatingAGroupNeedsTheSavePermissionToo(): void
    {
        $this->allowed = [Resources::VIEW];
        self::assertFalse($this->isAllowed(Edit::class));

        $this->allowed = [Resources::VIEW, Resources::SAVE];
        self::assertTrue($this->isAllowed(Edit::class));
    }

    public function testEditingNeedsTheViewPermissionEvenWithSave(): void
    {
        $this->params['id'] = '4';
        $this->allowed = [Resources::SAVE];

        self::assertFalse($this->isAllowed(Edit::class));
    }

    public function testShowingTheCustomersOfAGroupNeedsTheCustomerManagementPermissionToo(): void
    {
        $this->allowed = [Resources::VIEW];
        self::assertFalse($this->isAllowed(Customers::class));

        $this->allowed = [Resources::VIEW, 'Magento_Customer::manage'];
        self::assertTrue($this->isAllowed(Customers::class));

        $this->allowed = ['Magento_Customer::manage'];
        self::assertFalse($this->isAllowed(Customers::class));
    }

    private function isAllowed(string $class): bool
    {
        $arguments = [];
        foreach ((new \ReflectionClass($class))->getConstructor()->getParameters() as $parameter) {
            $type = $parameter->getType()->getName();
            $arguments[] = $type === Context::class ? $this->context() : $this->createStub($type);
        }
        $controller = new $class(...$arguments);

        return (new \ReflectionMethod($controller, '_isAllowed'))->invoke($controller);
    }
}
