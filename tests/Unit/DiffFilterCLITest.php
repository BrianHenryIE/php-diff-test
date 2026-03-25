<?php

namespace BrianHenryIE\PhpDiffTest\Unit;

use BrianHenryIE\PhpDiffTest\DiffFilterCLI;
use BrianHenryIE\PhpDiffTest\TestCase;

/**
 * @coversDefaultClass \BrianHenryIE\PhpDiffTest\DiffCoverage
 */
class DiffFilterCLITest extends TestCase
{
    public function testNameIsSet(): void
    {
        $sut = new DiffFilterCLI();

        $this->assertEquals('filter', $sut->getName());
    }
}
