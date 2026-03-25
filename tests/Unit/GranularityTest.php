<?php

namespace BrianHenryIE\PhpDiffTest\Unit;

use BrianHenryIE\PhpDiffTest\Granularity;
use BrianHenryIE\PhpDiffTest\TestCase;

/**
 * @coversDefaultClass \BrianHenryIE\PhpDiffTest\Granularity
 */
class GranularityTest extends TestCase
{
    public function testFileCase(): void
    {
        $granularity = Granularity::FILE;

        $this->assertEquals('file', $granularity->value);
    }

    public function testLineCase(): void
    {
        $granularity = Granularity::LINE;

        $this->assertEquals('line', $granularity->value);
    }

    public function testFromString(): void
    {
        $this->assertEquals(Granularity::FILE, Granularity::from('file'));
        $this->assertEquals(Granularity::LINE, Granularity::from('line'));
    }

    public function testCases(): void
    {
        $cases = Granularity::cases();

        $this->assertCount(2, $cases);
        $this->assertContains(Granularity::FILE, $cases);
        $this->assertContains(Granularity::LINE, $cases);
    }
}
