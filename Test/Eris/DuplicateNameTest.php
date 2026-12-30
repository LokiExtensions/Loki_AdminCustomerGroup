<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Loki\AdminCustomerGroup\Group\DuplicateName;
use Magento\Customer\Model\GroupManagement;
use PHPUnit\Framework\TestCase;

class DuplicateNameTest extends TestCase
{
    use TestTrait;

    private function names(): \Eris\Generator
    {
        $characters = Generators::elements(['a', 'B', 'é', '日', '😀', ' ', '(', ')', '2', '-']);

        return Generators::bind(
            Generators::choose(1, 60),
            static fn (int $length) => Generators::map(
                static fn (array $chars): string => implode('', $chars),
                Generators::vector($length, $characters)
            )
        );
    }

    public function testResultFitsTheGroupCodeAndKeepsThePrefix(): void
    {
        $this->forAll($this->names())->then(function (string $source): void {
            $name = (new DuplicateName())->generate($source);
            self::assertLessThanOrEqual(GroupManagement::GROUP_CODE_MAX_LENGTH, mb_strlen($name));
            self::assertTrue(mb_check_encoding($name, 'UTF-8'));
            self::assertStringStartsWith(DuplicateName::PREFIX, $name);
        });
    }

    public function testResultIsNeverInTheTakenSetAndIsDeterministic(): void
    {
        $this->forAll($this->names(), Generators::choose(0, 12))->then(function (string $source, int $clashes): void {
            $generator = new DuplicateName();
            $taken = [];
            for ($index = 0; $index < $clashes; $index++) {
                $taken[] = strtoupper($generator->generate($source, $taken));
            }
            $name = $generator->generate($source, $taken);
            self::assertNotContains(mb_strtolower($name), array_map('mb_strtolower', $taken));
            self::assertSame($name, $generator->generate($source, $taken));
        });
    }

    public function testSuccessiveCopiesAreAllDistinct(): void
    {
        $this->forAll($this->names())->then(function (string $source): void {
            $generator = new DuplicateName();
            $taken = [];
            for ($index = 0; $index < 15; $index++) {
                $taken[] = $generator->generate($source, $taken);
            }
            self::assertCount(15, array_unique(array_map('mb_strtolower', $taken)));
        });
    }
}
