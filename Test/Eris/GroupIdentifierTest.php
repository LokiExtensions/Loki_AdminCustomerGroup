<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Loki\AdminCustomerGroup\Form\GroupProvider;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

class GroupIdentifierTest extends TestCase
{
    use TestTrait;

    public function testNonNegativeIdentifiersRoundTrip(): void
    {
        $provider = $this->getMockBuilder(GroupProvider::class)->disableOriginalConstructor()
            ->onlyMethods([])->getMock();
        $this->forAll(Generators::nat())->then(function (int $id) use ($provider): void {
            $this->assertSame($id, $provider->validateId($id));
            $this->assertSame($id, $provider->validateId((string)$id));
        });
    }

    public function testArrayIdentifiersAreNeverCoerced(): void
    {
        $provider = $this->getMockBuilder(GroupProvider::class)->disableOriginalConstructor()
            ->onlyMethods([])->getMock();
        $this->forAll(Generators::nat())->then(function (int $id) use ($provider): void {
            try {
                $provider->validateId([$id]);
                $this->fail('Array identifiers must be rejected.');
            } catch (LocalizedException $exception) {
                $this->assertNotSame('', $exception->getMessage());
            }
        });
    }
}
