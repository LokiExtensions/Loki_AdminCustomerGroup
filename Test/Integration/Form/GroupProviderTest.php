<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Integration\Form;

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
    private function getProvider(bool $allowed = true): GroupProvider
    {
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->method('isAllowed')->with('Magento_Customer::group')->willReturn($allowed);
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

    public function testReadRequiresGroupAcl(): void
    {
        $this->expectException(LocalizedException::class);
        $this->getProvider(false)->getItem(0);
    }

    public function testSaveRequiresGroupAcl(): void
    {
        $this->expectException(LocalizedException::class);
        $this->getProvider(false)->saveItem(new DataObject(['code' => 'Denied', 'tax_class_id' => 3]));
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
}
