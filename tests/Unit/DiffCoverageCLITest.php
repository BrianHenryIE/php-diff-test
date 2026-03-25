<?php

namespace BrianHenryIE\PhpDiffTest\Unit;

use BrianHenryIE\PhpDiffTest\DiffCoverageCLI;
use BrianHenryIE\PhpDiffTest\TestCase;

/**
 * @coversDefaultClass \BrianHenryIE\PhpDiffTest\DiffCoverage
 */
class DiffCoverageCLITest extends TestCase
{
    public function testNameIsSet(): void
    {
        $sut = new DiffCoverageCLI();

        $this->assertEquals('coverage', $sut->getName());
    }
}
