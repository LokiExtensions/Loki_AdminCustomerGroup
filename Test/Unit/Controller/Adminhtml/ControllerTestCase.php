<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

abstract class ControllerTestCase extends TestCase
{
    protected RequestInterface&MockObject $request;
    protected ResultFactory&MockObject $resultFactory;

    /** @var array<string, mixed> */
    protected array $params = [];
    /** @var list<string> */
    protected array $allowed = [];
    /** @var list<array{0: string, 1: array}> */
    protected array $redirects = [];
    /** @var array{error: list<string>, success: list<string>, notice: list<string>} */
    protected array $messages = ['error' => [], 'success' => [], 'notice' => []];
    private ManagerInterface&MockObject $messageManager;

    protected function setUp(): void
    {
        $this->params = [];
        $this->allowed = [];
        $this->redirects = [];
        $this->messages = ['error' => [], 'success' => [], 'notice' => []];
        $this->request = $this->createMock(RequestInterface::class);
        $this->request->method('getParam')->willReturnCallback(
            fn (string $name, mixed $default = null): mixed => $this->params[$name] ?? $default
        );
        $this->request->method('getParams')->willReturnCallback(fn (): array => $this->params);
        $this->messageManager = $this->createMock(ManagerInterface::class);
        foreach (['error' => 'addErrorMessage', 'success' => 'addSuccessMessage', 'notice' => 'addNoticeMessage'] as $type => $method) {
            $this->messageManager->method($method)->willReturnCallback(
                function (mixed $message) use ($type): ManagerInterface {
                    $this->messages[$type][] = (string)$message;
                    return $this->messageManager;
                }
            );
        }
        $this->resultFactory = $this->createMock(ResultFactory::class);
    }

    protected function messageManager(): ManagerInterface
    {
        return $this->messageManager;
    }

    protected function context(): Context
    {
        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnCallback(
            function (string $path, array $params = []) use ($redirect): Redirect {
                $this->redirects[] = [$path, $params];
                return $redirect;
            }
        );
        $redirectFactory = $this->createStub(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($redirect);
        $authorization = $this->createStub(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            fn (?string $resource = null): bool => in_array($resource, $this->allowed, true)
        );
        $context = $this->createStub(Context::class);
        $context->method('getRequest')->willReturn($this->request);
        $context->method('getResultRedirectFactory')->willReturn($redirectFactory);
        $context->method('getMessageManager')->willReturn($this->messageManager);
        $context->method('getResultFactory')->willReturn($this->resultFactory);
        $context->method('getAuthorization')->willReturn($authorization);

        return $context;
    }

    protected function formKey(bool $valid): Validator
    {
        $validator = $this->createStub(Validator::class);
        $validator->method('validate')->willReturn($valid);

        return $validator;
    }
}
