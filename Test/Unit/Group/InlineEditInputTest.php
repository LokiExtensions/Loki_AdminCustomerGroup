<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Group;

use Loki\AdminCustomerGroup\Grid\SelectedIds;
use Loki\AdminCustomerGroup\Group\InlineEditInput;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InlineEditInputTest extends TestCase
{
    public function testParsesTheShapeSentByTheSharedInlineEditor(): void
    {
        $changes = (new InlineEditInput(new SelectedIds()))->parse([
            '5' => ['customer_group_code' => ' Wholesale ', 'tax_class_id' => '3', 'customer_group_id' => '5'],
        ]);

        self::assertSame([5 => ['code' => ' Wholesale ', 'tax_class_id' => '3']], $changes);
    }

    public function testASingleFieldLeavesTheOtherOneUnset(): void
    {
        $changes = (new InlineEditInput(new SelectedIds()))->parse(['0' => ['tax_class_id' => 4]]);

        self::assertSame([0 => ['code' => null, 'tax_class_id' => '4']], $changes);
    }

    #[DataProvider('invalidInput')]
    public function testRejectsAnyOtherShape(mixed $items): void
    {
        $this->expectException(LocalizedException::class);
        (new InlineEditInput(new SelectedIds()))->parse($items);
    }

    public static function invalidInput(): array
    {
        $tooMany = array_fill(1, InlineEditInput::MAX_ITEMS + 1, ['customer_group_code' => 'x']);

        return [
            'missing' => [null],
            'string' => ['5'],
            'empty' => [[]],
            'too many' => [$tooMany],
            'padded id' => [['05' => ['customer_group_code' => 'x']]],
            'negative id' => [['-1' => ['customer_group_code' => 'x']]],
            'non numeric id' => [['abc' => ['customer_group_code' => 'x']]],
            'item not an array' => [['5' => 'x']],
            'only the index field' => [['5' => ['customer_group_id' => '5']]],
            'empty item' => [['5' => []]],
            'unknown field' => [['5' => ['customer_group_code' => 'x', 'excluded_website_ids' => ['1']]]],
            'index field of another group' => [['5' => ['customer_group_code' => 'x', 'customer_group_id' => '6']]],
            'array code' => [['5' => ['customer_group_code' => ['x']]]],
            'bool tax class' => [['5' => ['tax_class_id' => true]]],
            'overlong value' => [['5' => ['customer_group_code' => str_repeat('a', 256)]]],
        ];
    }

    public function testAcceptsExactlyTheMaximumNumberOfItems(): void
    {
        $items = array_fill(1, InlineEditInput::MAX_ITEMS, ['customer_group_code' => 'x']);

        self::assertCount(InlineEditInput::MAX_ITEMS, (new InlineEditInput(new SelectedIds()))->parse($items));
    }

    public function testEveryItemIsParsedNotJustTheFirst(): void
    {
        $changes = (new InlineEditInput(new SelectedIds()))->parse([
            '5' => ['customer_group_code' => 'A'],
            '6' => ['tax_class_id' => '3'],
        ]);

        self::assertSame([5 => ['code' => 'A', 'tax_class_id' => null], 6 => ['code' => null, 'tax_class_id' => '3']], $changes);
    }

    public function testTextOfExactlyTheMaximumLengthIsAcceptedAndLongerIsRejected(): void
    {
        $changes = (new InlineEditInput(new SelectedIds()))->parse(['5' => ['customer_group_code' => str_repeat('a', 255)]]);
        self::assertSame(str_repeat('a', 255), $changes[5]['code']);

        $this->expectException(LocalizedException::class);
        (new InlineEditInput(new SelectedIds()))->parse(['5' => ['customer_group_code' => str_repeat('a', 256)]]);
    }
}
