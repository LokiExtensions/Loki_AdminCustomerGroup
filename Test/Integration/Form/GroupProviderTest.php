<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Form;

use Loki\AdminCustomerGroup\Acl\Resources;
use Loki\AdminCustomerGroup\Form\GroupProvider;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class GroupProviderTest extends TestCase
{
    private function getProvider(bool|array $allowed = true): GroupProvider
    {
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            static fn (string $resource): bool => is_array($allowed) ? in_array($resource, $allowed, true) : $allowed
        );
        return Bootstrap::getObjectManager()->create(GroupProvider::class, ['authorization' => $authorization]);
    }

    public function testCreateUpdateAndDeleteUseMagentoRepository(): void
    {
        $provider = $this->getProvider();
        $item = new DataObject([
            'code' => 'Loki form integration group',
            'tax_class_id' => 3,
            'excluded_website_ids' => [],
        ]);
        $provider->saveItem($item);
        $id = (int)$item->getId();
        $this->assertGreaterThan(0, $id);
        $item = $provider->getItem($id);
        $this->assertSame('Loki form integration group', $item->getData('code'));
        $item->setData('code', 'Loki updated group');
        $provider->saveItem($item);
        $repository = Bootstrap::getObjectManager()->get(GroupRepositoryInterface::class);
        $this->assertSame('Loki updated group', $repository->getById($id)->getCode());
        $provider->deleteItem($item);
        $this->expectException(\Magento\Framework\Exception\NoSuchEntityException::class);
        $repository->getById($id);
    }

    public function testGuestGroupCannotBeDeleted(): void
    {
        $provider = $this->getProvider();
        $this->expectException(LocalizedException::class);
        $provider->deleteItem($provider->getItem(0));
    }

    public function testGuestGroupNameCannotBeChanged(): void
    {
        $provider = $this->getProvider();
        $item = $provider->getItem(0);
        $original = $item->getData('code');
        $item->setData('code', 'Changed guest group');
        $provider->saveItem($item);
        $this->assertSame($original, $provider->getItem(0)->getData('code'));
    }

    public function testArrayCodeIsRejected(): void
    {
        $this->expectException(LocalizedException::class);
        $this->getProvider()->saveItem(new DataObject(['code' => ['invalid'], 'tax_class_id' => 3]));
    }

    public function testUnknownWebsiteIsRejected(): void
    {
        $this->expectException(LocalizedException::class);
        $this->getProvider()->saveItem(new DataObject([
            'code' => 'Invalid website group',
            'tax_class_id' => 3,
            'excluded_website_ids' => [99999999],
        ]));
    }

    public function testReadRequiresViewAcl(): void
    {
        $this->expectException(LocalizedException::class);
        $this->getProvider(false)->getItem(0);
    }

    public function testSaveRequiresSaveAcl(): void
    {
        $this->expectException(LocalizedException::class);
        $this->getProvider(false)->saveItem(new DataObject(['code' => 'Denied', 'tax_class_id' => 3]));
    }

    public function testViewOnlyRoleCanReadButNeitherSaveNorDelete(): void
    {
        $writer = $this->getProvider();
        $item = new DataObject(['code' => 'Loki view only group', 'tax_class_id' => 3]);
        $writer->saveItem($item);
        $viewer = $this->getProvider([Resources::VIEW]);
        self::assertSame('Loki view only group', $viewer->getItem((int)$item->getId())->getData('code'));
        $viewer->getForm();
        foreach ([
            fn () => $viewer->saveItem($item),
            fn () => $viewer->deleteItem($item),
            fn () => $viewer->createItem(),
        ] as $denied) {
            try {
                $denied();
                self::fail('A view-only role performed a write action.');
            } catch (LocalizedException $exception) {
                self::assertSame('You are not allowed to perform this customer group action.', $exception->getMessage());
            }
        }
        self::assertSame('Loki view only group', $writer->getItem((int)$item->getId())->getData('code'));
    }

    public function testSaveWithoutDeleteAndDeleteWithoutSaveAreSeparated(): void
    {
        $saver = $this->getProvider([Resources::VIEW, Resources::SAVE]);
        $item = new DataObject(['code' => 'Loki save only group', 'tax_class_id' => 3]);
        $saver->saveItem($item);
        try {
            $saver->deleteItem($item);
            self::fail('A role without delete permission deleted a group.');
        } catch (LocalizedException) {
            self::assertSame('Loki save only group', $saver->getItem((int)$item->getId())->getData('code'));
        }
        $deleter = $this->getProvider([Resources::VIEW, Resources::DELETE]);
        try {
            $deleter->saveItem($item);
            self::fail('A role without save permission saved a group.');
        } catch (LocalizedException $exception) {
            self::assertSame('You are not allowed to perform this customer group action.', $exception->getMessage());
        }
        $deleter->deleteItem($item);
        $this->expectException(\Magento\Framework\Exception\NoSuchEntityException::class);
        $saver->getItem((int)$item->getId());
    }

    public function testWebsiteExclusionsRoundTripAndClear(): void
    {
        $provider = $this->getProvider();
        $websites = Bootstrap::getObjectManager()->get(\Magento\Store\Model\StoreManagerInterface::class)->getWebsites();
        $website = reset($websites);
        $this->assertNotFalse($website);
        $websiteId = (int)$website->getId();
        $item = new DataObject([
            'code' => 'Loki excluded website group',
            'tax_class_id' => 3,
            'excluded_website_ids' => [$websiteId],
        ]);
        $provider->saveItem($item);
        $item = $provider->getItem((int)$item->getId());
        $this->assertSame([$websiteId], array_map('intval', $item->getData('excluded_website_ids')));
        $item->setData('excluded_website_ids', []);
        $provider->saveItem($item);
        $this->assertSame([], $provider->getItem((int)$item->getId())->getData('excluded_website_ids'));
    }

    public function testDuplicateGroupNameIsRejectedByCore(): void
    {
        $provider = $this->getProvider();
        $data = ['code' => 'Loki duplicate group', 'tax_class_id' => 3];
        $provider->saveItem(new DataObject($data));
        $this->expectException(LocalizedException::class);
        $provider->saveItem(new DataObject($data));
    }

    public function testMissingGroupCannotBeReadAsNew(): void
    {
        $this->expectException(\Magento\Framework\Exception\NoSuchEntityException::class);
        $this->getProvider()->getItem(99999999);
    }

    public function testItemCarriesTheDeleteConfirmationNamingCustomersAndDefaultGroup(): void
    {
        $provider = $this->getProvider();
        $item = new DataObject(['code' => 'Loki confirm group', 'tax_class_id' => 3]);
        $provider->saveItem($item);
        $id = (int)$item->getId();
        $connection = Bootstrap::getObjectManager()->get(\Magento\Framework\App\ResourceConnection::class)->getConnection();
        foreach ([0, 1] as $index) {
            $connection->insert($connection->getTableName('customer_entity'), [
                'website_id' => 1,
                'email' => 'loki-confirm-' . $index . '@example.com',
                'group_id' => $id,
                'store_id' => 1,
            ]);
        }

        self::assertSame(
            'Delete customer group "Loki confirm group" (ID ' . $id . ')?'
                . ' 2 customers will be reassigned to the default group "General".',
            $provider->getItem($id)->getData('delete_confirmation')
        );
    }

    public function testDeletingReportsTheMovedCustomers(): void
    {
        $provider = $this->getProvider();
        $item = new DataObject(['code' => 'Loki delete report group', 'tax_class_id' => 3]);
        $provider->saveItem($item);
        $provider->deleteItem($item);

        $messages = Bootstrap::getObjectManager()->get(\Magento\Framework\Message\ManagerInterface::class)
            ->getMessages(true)->getItems();
        self::assertSame('No customers had to be moved.', end($messages)->getText());
    }

    public function testDuplicateButtonNeedsTheSavePermissionAndAnExistingGroup(): void
    {
        $request = Bootstrap::getObjectManager()->get(\Magento\Framework\App\RequestInterface::class);
        $ids = static fn (GroupProvider $provider): array => array_map(
            static fn ($button): string => (string)$button->getId(),
            $provider->getForm()->getButtons()
        );

        $request->setParam('id', 1);
        self::assertContains('duplicate', $ids($this->getProvider()));
        self::assertNotContains('duplicate', $ids($this->getProvider([Resources::VIEW, Resources::DELETE])));
        $request->setParam('id', 0);
        self::assertContains('duplicate', $ids($this->getProvider()));
        $request->setParam('id', null);
        self::assertNotContains('duplicate', $ids($this->getProvider()));
    }

    public function testDeleteButtonIsNotOfferedForProtectedGroups(): void
    {
        $request = Bootstrap::getObjectManager()->get(\Magento\Framework\App\RequestInterface::class);
        $ids = static fn (GroupProvider $provider): array => array_map(
            static fn ($button): string => (string)$button->getId(),
            $provider->getForm()->getButtons()
        );
        $defaultId = (int)Bootstrap::getObjectManager()->get(\Magento\Customer\Api\GroupManagementInterface::class)
            ->getDefaultGroup()->getId();
        $custom = $this->getProvider();
        $item = new DataObject(['code' => 'Loki unprotected button', 'tax_class_id' => 3]);
        $custom->saveItem($item);

        foreach ([0, $defaultId] as $protectedId) {
            $request->setParam('id', $protectedId);
            self::assertNotContains('delete', $ids($this->getProvider()));
        }
        $request->setParam('id', (int)$item->getId());
        self::assertContains('delete', $ids($this->getProvider()));
        $request->setParam('id', null);
    }

    public function testSaverKeepsExclusionsWhenOnlyNameAndTaxClassChange(): void
    {
        $provider = $this->getProvider();
        $item = new DataObject([
            'code' => 'Loki keep exclusions',
            'tax_class_id' => 3,
            'excluded_website_ids' => [1],
        ]);
        $provider->saveItem($item);
        $id = (int)$item->getId();
        $saver = Bootstrap::getObjectManager()->get(\Loki\AdminCustomerGroup\Group\GroupSaver::class);

        $saver->save($id, 'Loki kept exclusions', 3);

        self::assertSame('Loki kept exclusions', $provider->getItem($id)->getData('code'));
        self::assertEquals([1], $provider->getItem($id)->getData('excluded_website_ids'));
    }
}
