<?php

namespace BrianHenryIE\PhpDiffTest\Unit;

use BrianHenryIE\PhpDiffTest\DiffFilter;
use BrianHenryIE\PhpDiffTest\DiffLines;
use BrianHenryIE\PhpDiffTest\Granularity;
use BrianHenryIE\PhpDiffTest\TestCase;
use Mockery;

/**
 * @coversDefaultClass \BrianHenryIE\PhpDiffTest\DiffFilter
 */
class DiffFilterTest extends TestCase
{
    /**
     * @covers ::__construct
     */
    public function testConstructorWithDiffLines(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffFilter = new DiffFilter('/path/to/repo/', $diffLines);

        $this->assertInstanceOf(DiffFilter::class, $diffFilter);
    }

    /**
     * @covers ::isNumberInRange
     */
    public function testIsNumberInRangeWithNumberInRange(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffFilter = new DiffFilter('/tmp/', $diffLines);

        $reflection = new \ReflectionClass($diffFilter);
        $method = $reflection->getMethod('isNumberInRange');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $this->assertTrue($method->invoke($diffFilter, 5, [1, 10]));
        $this->assertTrue($method->invoke($diffFilter, 1, [1, 10]));
        $this->assertTrue($method->invoke($diffFilter, 10, [1, 10]));
    }

    /**
     * @covers ::isNumberInRange
     */
    public function testIsNumberInRangeWithNumberOutsideRange(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffFilter = new DiffFilter('/tmp/', $diffLines);

        $reflection = new \ReflectionClass($diffFilter);
        $method = $reflection->getMethod('isNumberInRange');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $this->assertFalse($method->invoke($diffFilter, 0, [1, 10]));
        $this->assertFalse($method->invoke($diffFilter, 11, [1, 10]));
        $this->assertFalse($method->invoke($diffFilter, 15, [1, 10]));
    }

    /**
     * @covers ::isNumberInRange
     */
    public function testIsNumberInRangeWithReversedRange(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffFilter = new DiffFilter('/tmp/', $diffLines);

        $reflection = new \ReflectionClass($diffFilter);
        $method = $reflection->getMethod('isNumberInRange');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        // Should work even with reversed range because method sorts
        $this->assertTrue($method->invoke($diffFilter, 5, [10, 1]));
    }

    /**
     * @covers ::isNumberInRanges
     */
    public function testIsNumberInRangesWithMultipleRanges(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffFilter = new DiffFilter('/tmp/', $diffLines);

        $reflection = new \ReflectionClass($diffFilter);
        $method = $reflection->getMethod('isNumberInRanges');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $ranges = [[1, 5], [10, 15], [20, 25]];

        $this->assertTrue($method->invoke($diffFilter, 3, $ranges));
        $this->assertTrue($method->invoke($diffFilter, 12, $ranges));
        $this->assertTrue($method->invoke($diffFilter, 22, $ranges));
        $this->assertFalse($method->invoke($diffFilter, 7, $ranges));
        $this->assertFalse($method->invoke($diffFilter, 30, $ranges));
    }

    /**
     * @covers ::rangeIntercepts
     */
    public function testRangeInterceptsWithOverlappingRanges(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffFilter = new DiffFilter('/tmp/', $diffLines);

        $reflection = new \ReflectionClass($diffFilter);
        $method = $reflection->getMethod('rangeIntercepts');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        // Complete overlap
        $this->assertTrue($method->invoke($diffFilter, [1, 10], [5, 8]));
        // Partial overlap - start
        $this->assertTrue($method->invoke($diffFilter, [1, 10], [8, 15]));
        // Partial overlap - end
        $this->assertTrue($method->invoke($diffFilter, [10, 20], [5, 12]));
        // Exact match
        $this->assertTrue($method->invoke($diffFilter, [5, 10], [5, 10]));
        // One range inside another
        $this->assertTrue($method->invoke($diffFilter, [5, 8], [1, 10]));
    }

    /**
     * @covers ::rangeIntercepts
     */
    public function testRangeInterceptsWithNonOverlappingRanges(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffFilter = new DiffFilter('/tmp/', $diffLines);

        $reflection = new \ReflectionClass($diffFilter);
        $method = $reflection->getMethod('rangeIntercepts');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        // No overlap
        $this->assertFalse($method->invoke($diffFilter, [1, 5], [10, 15]));
        $this->assertFalse($method->invoke($diffFilter, [10, 15], [1, 5]));
        // Adjacent but not overlapping
        $this->assertFalse($method->invoke($diffFilter, [1, 5], [6, 10]));
    }

    /**
     * @covers ::rangeIntercepts
     */
    public function testRangeInterceptsWithReversedRanges(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffFilter = new DiffFilter('/tmp/', $diffLines);

        $reflection = new \ReflectionClass($diffFilter);
        $method = $reflection->getMethod('rangeIntercepts');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        // Should handle reversed ranges
        $this->assertTrue($method->invoke($diffFilter, [10, 1], [5, 8]));
        $this->assertTrue($method->invoke($diffFilter, [1, 10], [8, 5]));
        $this->assertTrue($method->invoke($diffFilter, [10, 1], [15, 8]));
    }

    /**
     * @covers ::fqdnToCodeceptionFriendlyShortname
     */
    public function testFqdnToCodeceptionFriendlyShortname(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffFilter = new DiffFilter('/tmp/', $diffLines);

        $reflection = new \ReflectionClass($diffFilter);
        $method = $reflection->getMethod('fqdnToCodeceptionFriendlyShortname');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $result = $method->invoke(
            $diffFilter,
            'BrianHenryIE\\PhpDiffTest\\DiffLinesTest::testGetChangedFiles'
        );

        $this->assertEquals('DiffLinesTest:testGetChangedFiles', $result);
    }

    /**
     * @covers ::fqdnToCodeceptionFriendlyShortname
     */
    public function testFqdnToCodeceptionFriendlyShortnameWithSimpleClass(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffFilter = new DiffFilter('/tmp/', $diffLines);

        $reflection = new \ReflectionClass($diffFilter);
        $method = $reflection->getMethod('fqdnToCodeceptionFriendlyShortname');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $result = $method->invoke($diffFilter, 'SimpleTest::testMethod');

        $this->assertEquals('SimpleTest:testMethod', $result);
    }

    /**
     * @covers ::getCodeceptionSuites
     */
    public function testGetCodeceptionSuitesFindsYmlFiles(): void
    {
        // Create temporary test directory
        $tempDir = sys_get_temp_dir() . '/php-diff-test-' . uniqid();
        mkdir($tempDir);
        mkdir($tempDir . '/tests');

        // Create fake suite files
        touch($tempDir . '/tests/unit.suite.yml');
        touch($tempDir . '/tests/integration.suite.yaml');

        $diffLines = Mockery::mock(DiffLines::class);
        $diffFilter = new DiffFilter($tempDir, $diffLines);

        $reflection = new \ReflectionClass($diffFilter);
        $method = $reflection->getMethod('getCodeceptionSuites');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $result = $method->invoke($diffFilter, $tempDir);

        $this->assertArrayHasKey('unit', $result);
        $this->assertArrayHasKey('integration', $result);
        $this->assertStringContainsString('unit.suite.yml', $result['unit']);
        $this->assertStringContainsString('integration.suite.yaml', $result['integration']);

        // Cleanup
        unlink($tempDir . '/tests/unit.suite.yml');
        unlink($tempDir . '/tests/integration.suite.yaml');
        rmdir($tempDir . '/tests');
        rmdir($tempDir);
    }

    /**
     * @covers ::getCodeceptionSuites
     */
    public function testGetCodeceptionSuitesReturnsEmptyWhenNoFiles(): void
    {
        $tempDir = sys_get_temp_dir() . '/php-diff-test-empty-' . uniqid();
        mkdir($tempDir);
        mkdir($tempDir . '/tests');

        $diffLines = Mockery::mock(DiffLines::class);
        $diffFilter = new DiffFilter($tempDir, $diffLines);

        $reflection = new \ReflectionClass($diffFilter);
        $method = $reflection->getMethod('getCodeceptionSuites');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $result = $method->invoke($diffFilter, $tempDir);

        $this->assertIsArray($result);
        $this->assertEmpty($result);

        // Cleanup
        rmdir($tempDir . '/tests');
        rmdir($tempDir);
    }
}
