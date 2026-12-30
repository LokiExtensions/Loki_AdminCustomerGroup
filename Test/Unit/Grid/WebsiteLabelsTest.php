<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Test\Unit\Grid;

use Loki\AdminCustomerGroup\Form\WebsiteOptions;
use Loki\AdminCustomerGroup\Grid\WebsiteLabels;
use PHPUnit\Framework\TestCase;

class WebsiteLabelsTest extends TestCase
{
    public function testIdsAreReplacedByWebsiteNamesInGivenOrder(): void
    {
        self::assertSame('Second, Main Website', $this->labels()->format('2,1'));
    }

    public function testUnknownIdsStayVisibleAndBlanksAreIgnored(): void
    {
        self::assertSame('Main Website, 9', $this->labels()->format(' 1, ,9,'));
    }

    public function testNoExclusionsGiveAnEmptyCell(): void
    {
        self::assertSame('', $this->labels()->format(''));
    }

    private function labels(): WebsiteLabels
    {
        $options = $this->createStub(WebsiteOptions::class);
        $options->method('toOptionArray')->willReturn([
            ['value' => 1, 'label' => 'Main Website'],
            ['value' => 2, 'label' => 'Second'],
        ]);
        return new WebsiteLabels($options);
    }
}
