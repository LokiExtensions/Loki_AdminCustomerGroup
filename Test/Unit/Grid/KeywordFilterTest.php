<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Grid\KeywordFilter;
use Magento\Framework\Api\Filter;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

class KeywordFilterTest extends TestCase
{
    public function testUsesOneOrConditionAndEscapesLikeWildcards(): void
    {
        $collection = $this->createMock(AbstractDb::class);
        $collection->expects(self::once())->method('addFieldToFilter')->with(
            ['main_table.customer_group_code', 'tax_class_table.class_name'],
            [['like' => '%50\\%\\_off%'], ['like' => '%50\\%\\_off%']]
        );
        (new KeywordFilter())->apply($collection, new Filter(['value' => ' 50%_off ']));
    }

    public function testRejectsNonTextSearch(): void
    {
        $this->expectException(LocalizedException::class);
        (new KeywordFilter())->apply(
            $this->createMock(AbstractDb::class),
            new Filter(['value' => ['nested']])
        );
    }

    public function testSearchTextOfExactlyTheMaximumLengthIsAccepted(): void
    {
        $collection = $this->createMock(AbstractDb::class);
        $collection->expects(self::once())->method('addFieldToFilter');

        (new KeywordFilter())->apply($collection, new Filter(['value' => str_repeat('a', 255)]));
    }

    public function testSearchTextBeyondTheMaximumLengthIsRejected(): void
    {
        $collection = $this->createMock(AbstractDb::class);
        $collection->expects(self::never())->method('addFieldToFilter');

        $this->expectException(LocalizedException::class);
        (new KeywordFilter())->apply($collection, new Filter(['value' => str_repeat('a', 256)]));
    }
}
