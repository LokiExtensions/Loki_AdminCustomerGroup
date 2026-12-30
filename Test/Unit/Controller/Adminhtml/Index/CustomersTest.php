<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\Index;

use Loki\AdminCustomerGroup\Controller\Adminhtml\Index\Customers;
use Loki\AdminCustomerGroup\Grid\CustomerGridFilter;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Loki\AdminCustomerGroup\Test\Unit\Controller\Adminhtml\ControllerTestCase;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Ui\Api\BookmarkManagementInterface;
use Magento\Ui\Api\BookmarkRepositoryInterface;
use Magento\Ui\Api\Data\BookmarkInterface;
use Magento\Ui\Api\Data\BookmarkInterfaceFactory;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;

class CustomersTest extends ControllerTestCase
{
    private GroupRepositoryInterface&MockObject $groups;
    private BookmarkManagementInterface&MockObject $bookmarks;
    private BookmarkRepositoryInterface&MockObject $bookmarkRepository;
    private BookmarkInterfaceFactory&MockObject $bookmarkFactory;
    private LoggerInterface&MockObject $logger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->groups = $this->createMock(GroupRepositoryInterface::class);
        $this->bookmarks = $this->createMock(BookmarkManagementInterface::class);
        $this->bookmarkRepository = $this->createMock(BookmarkRepositoryInterface::class);
        $this->bookmarkFactory = $this->createMock(BookmarkInterfaceFactory::class);
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    public function testFiltersTheExistingBookmarkOfTheCustomerGridAndOpensIt(): void
    {
        $this->params['id'] = '6';
        $bookmark = $this->createMock(BookmarkInterface::class);
        $bookmark->method('getConfig')->willReturn([
            'current' => ['filters' => ['applied' => ['email' => 'a@b.c']], 'paging' => ['current' => 4]],
        ]);
        $this->groups->expects(self::once())->method('getById')->with(6)->willReturn($this->createStub(GroupInterface::class));
        $this->bookmarks->expects(self::once())->method('getByIdentifierNamespace')
            ->with('current', 'customer_listing')->willReturn($bookmark);
        $this->bookmarkFactory->expects(self::never())->method('create');
        $saved = null;
        $bookmark->expects(self::once())->method('setConfig')->willReturnCallback(
            function (string $config) use (&$saved, $bookmark): BookmarkInterface {
                $saved = json_decode($config, true);
                return $bookmark;
            }
        );
        $this->bookmarkRepository->expects(self::once())->method('save')->with($bookmark);

        $this->controller()->execute();

        self::assertSame('6', $saved['current']['filters']['applied']['group_id']);
        self::assertSame('a@b.c', $saved['current']['filters']['applied']['email']);
        self::assertSame(1, $saved['current']['paging']['current']);
        self::assertSame([['customer/index/index', []]], $this->redirects);
        self::assertCount(1, $this->messages['notice']);
    }

    public function testCreatesTheBookmarkOfTheAdminWhenNoneExistsAndStaysQuietWithoutOtherFilters(): void
    {
        $this->params['id'] = '0';
        $this->groups->method('getById')->with(0)->willReturn($this->createStub(GroupInterface::class));
        $this->bookmarks->method('getByIdentifierNamespace')->willReturn(null);
        $bookmark = $this->createMock(BookmarkInterface::class);
        $bookmark->expects(self::once())->method('setUserId')->with(15)->willReturnSelf();
        $bookmark->expects(self::once())->method('setNamespace')->with('customer_listing')->willReturnSelf();
        $bookmark->expects(self::once())->method('setIdentifier')->with('current')->willReturnSelf();
        $bookmark->expects(self::once())->method('setTitle')->with('')->willReturnSelf();
        $bookmark->method('getConfig')->willReturn([]);
        $bookmark->method('setConfig')->willReturnSelf();
        $this->bookmarkFactory->expects(self::once())->method('create')->willReturn($bookmark);
        $this->bookmarkRepository->expects(self::once())->method('save')->with($bookmark);

        $this->controller()->execute();

        self::assertSame([['customer/index/index', []]], $this->redirects);
        self::assertSame([], $this->messages['notice']);
    }

    public function testAnUnknownGroupGoesBackToTheGridWithTheMessageAndSavesNothing(): void
    {
        $this->params['id'] = '99';
        $this->groups->method('getById')->willThrowException(new NoSuchEntityException(__('No such group.')));
        $this->bookmarkRepository->expects(self::never())->method('save');

        $this->controller()->execute();

        self::assertSame(['No such group.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testAMalformedIdentifierIsRejectedBeforeAnyLookup(): void
    {
        $this->params['id'] = 'x';
        $this->groups->expects(self::never())->method('getById');

        $this->controller()->execute();

        self::assertCount(1, $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    public function testLogsUnexpectedFailuresAndShowsAGenericMessage(): void
    {
        $this->params['id'] = '6';
        $this->groups->method('getById')->willThrowException(new \RuntimeException('SQL secret'));
        $this->logger->expects(self::once())->method('error')->with(
            'Customer grid filter failed.',
            self::callback(static fn (array $context): bool => $context['exception'] instanceof \RuntimeException)
        );

        $this->controller()->execute();

        self::assertSame(['The customer grid could not be filtered.'], $this->messages['error']);
        self::assertSame([['*/*/index', []]], $this->redirects);
    }

    private function controller(): Customers
    {
        $userContext = $this->createStub(UserContextInterface::class);
        $userContext->method('getUserId')->willReturn(15);

        return new Customers(
            $this->context(),
            new SelectedIds(),
            $this->groups,
            $this->bookmarks,
            $this->bookmarkRepository,
            $this->bookmarkFactory,
            $userContext,
            new CustomerGridFilter(),
            new Json(),
            $this->logger
        );
    }
}
