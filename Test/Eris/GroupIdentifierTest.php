<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

class GroupIdentifierTest extends TestCase
{
    use TestTrait;

    public function testNonNegativeIdentifiersRoundTrip(): void
    {
        $selectedIds = new SelectedIds();
        $this->forAll(Generators::choose(0, 4294967295))->then(function (int $id) use ($selectedIds): void {
            $this->assertSame($id, $selectedIds->single($id));
            $this->assertSame($id, $selectedIds->single((string)$id));
        });
    }

    public function testArrayIdentifiersAreNeverCoerced(): void
    {
        $selectedIds = new SelectedIds();
        $this->forAll(Generators::nat())->then(function (int $id) use ($selectedIds): void {
            try {
                $selectedIds->single([$id]);
                $this->fail('Array identifiers must be rejected.');
            } catch (LocalizedException $exception) {
                $this->assertSame('Invalid customer group identifier.', $exception->getMessage());
            }
        });
    }

    public function testIdentifiersBeyondTheUnsignedRangeAreRejected(): void
    {
        $selectedIds = new SelectedIds();
        $this->forAll(Generators::choose(4294967296, PHP_INT_MAX))->then(function (int $id) use ($selectedIds): void {
            $this->assertNull($selectedIds->parse($id));
            $this->assertNull($selectedIds->parse((string)$id));
        });
    }
}
