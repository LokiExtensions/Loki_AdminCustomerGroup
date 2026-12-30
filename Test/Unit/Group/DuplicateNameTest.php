<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Group;

use Loki\AdminCustomerGroup\Group\DuplicateName;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

class DuplicateNameTest extends TestCase
{
    public function testFirstCopyIsPrefixedAndLaterCopiesAreNumbered(): void
    {
        $name = new DuplicateName();
        self::assertSame('Copy of Wholesale', $name->generate('Wholesale'));
        self::assertSame('Copy of Wholesale (2)', $name->generate('Wholesale', ['Copy of Wholesale']));
        self::assertSame(
            'Copy of Wholesale (3)',
            $name->generate('Wholesale', ['Copy of Wholesale', 'Copy of Wholesale (2)'])
        );
    }

    public function testExistingNamesAreComparedIgnoringCase(): void
    {
        self::assertSame(
            'Copy of Wholesale (2)',
            (new DuplicateName())->generate('Wholesale', ['COPY OF WHOLESALE'])
        );
    }

    public function testGapsInTheNumberingAreFilledInOrder(): void
    {
        self::assertSame(
            'Copy of Wholesale (2)',
            (new DuplicateName())->generate('Wholesale', ['Copy of Wholesale', 'Copy of Wholesale (3)'])
        );
    }

    public function testLongNamesAreShortenedButKeepPrefixAndNumber(): void
    {
        $source = str_repeat('a', 32);
        $name = new DuplicateName();
        self::assertSame('Copy of ' . str_repeat('a', 24), $name->generate($source));
        self::assertSame(
            'Copy of ' . str_repeat('a', 20) . ' (2)',
            $name->generate($source, ['Copy of ' . str_repeat('a', 24)])
        );
    }

    public function testMultibyteNamesAreCutByCharacterAndTrailingSpaceIsDropped(): void
    {
        $name = (new DuplicateName())->generate(str_repeat('日', 23) . ' ' . str_repeat('x', 8));
        self::assertSame('Copy of ' . str_repeat('日', 23), $name);
        self::assertSame(31, mb_strlen($name));
    }

    public function testRunningOutOfNumbersIsReported(): void
    {
        $taken = ['Copy of X'];
        for ($attempt = 2; $attempt <= DuplicateName::MAX_ATTEMPTS; $attempt++) {
            $taken[] = 'Copy of X (' . $attempt . ')';
        }
        $this->expectException(LocalizedException::class);
        (new DuplicateName())->generate('X', $taken);
    }

    public function testCaseIsIgnoredForNonAsciiLettersToo(): void
    {
        $name = new DuplicateName();

        self::assertSame('Copy of école (2)', $name->generate('école', ['COPY OF ÉCOLE']));
        self::assertSame('Copy of ÉCOLE (2)', $name->generate('ÉCOLE', ['copy of école']));
    }

    public function testTheLastAllowedNumberIsStillUsed(): void
    {
        $taken = ['Copy of X'];
        for ($attempt = 2; $attempt < DuplicateName::MAX_ATTEMPTS; $attempt++) {
            $taken[] = 'Copy of X (' . $attempt . ')';
        }

        self::assertSame('Copy of X (' . DuplicateName::MAX_ATTEMPTS . ')', (new DuplicateName())->generate('X', $taken));
    }

    public function testCandidatesListEveryNameThatCanBeTriedInOrder(): void
    {
        $candidates = (new DuplicateName())->candidates('Wholesale');

        self::assertCount(DuplicateName::MAX_ATTEMPTS, $candidates);
        self::assertSame('Copy of Wholesale', $candidates[0]);
        self::assertSame('Copy of Wholesale (2)', $candidates[1]);
        self::assertSame('Copy of Wholesale (99)', $candidates[98]);
        self::assertSame(array_unique($candidates), $candidates);
    }

    public function testNoCandidateExceedsTheGroupCodeLength(): void
    {
        foreach ((new DuplicateName())->candidates(str_repeat('日', 40)) as $candidate) {
            self::assertLessThanOrEqual(32, mb_strlen($candidate));
        }
    }
}
