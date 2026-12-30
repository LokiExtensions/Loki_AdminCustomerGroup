<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\BulkDelete;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\StateException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class BulkDeleteTest extends TestCase
{
    public function testContinuesAfterCoreRejectionAndUnexpectedFailure(): void
    {
        $repository = $this->createMock(GroupRepositoryInterface::class);
        $repository->expects(self::exactly(4))->method('deleteById')->willReturnCallback(
            static function (int $id): bool {
                if ($id === 0) {
                    throw new StateException(__('Cannot delete group.'));
                }
                if ($id === 7) {
                    throw new \RuntimeException('Private database details');
                }
                return true;
            }
        );
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error');
        $result = (new BulkDelete($repository, $logger))->execute([0, 6, 7, 8]);
        self::assertSame([6, 8], $result['deleted']);
        self::assertArrayHasKey(0, $result['rejected']);
        self::assertArrayHasKey(7, $result['rejected']);
        self::assertStringNotContainsString('Private', (string)$result['rejected'][7]);
    }
}
