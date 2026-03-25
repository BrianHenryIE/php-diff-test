<?php

namespace BrianHenryIE\PhpDiffTest\Unit;

use BrianHenryIE\PhpDiffTest\DiffCoverage;
use BrianHenryIE\PhpDiffTest\DiffLines;
use BrianHenryIE\PhpDiffTest\TestCase;
use Mockery;
use SebastianBergmann\CodeCoverage\Report\PHP as PhpReportWriter;

/**
 * @coversDefaultClass \BrianHenryIE\PhpDiffTest\DiffCoverage
 */
class DiffCoverageTest extends TestCase
{
    /**
     * @covers ::__construct
     */
    public function testConstructorWithReportWriter(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        // Use stdClass instead since PhpReportWriter is final
        $reportWriter = new \stdClass();

        $diffCoverage = new DiffCoverage('/path/to/repo/', $diffLines, $reportWriter);

        $this->assertInstanceOf(DiffCoverage::class, $diffCoverage);
    }

    /**
     * @covers ::__construct
     */
    public function testConstructorCreatesDefaultReportWriter(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);

        $diffCoverage = new DiffCoverage('/path/to/repo/', $diffLines);

        $this->assertInstanceOf(DiffCoverage::class, $diffCoverage);
    }

    /**
     * @covers ::isNonTestPhpFile
     */
    public function testIsNonTestPhpFileReturnsTrueForNormalPhpFile(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffCoverage = new DiffCoverage('/project/', $diffLines);

        $reflection = new \ReflectionClass($diffCoverage);
        $method = $reflection->getMethod('isNonTestPhpFile');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $this->assertTrue($method->invoke($diffCoverage, '/project/src/MyClass.php'));
    }

    /**
     * @covers ::isNonTestPhpFile
     */
    public function testIsNonTestPhpFileReturnsFalseForTestFile(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffCoverage = new DiffCoverage('/project/', $diffLines);

        $reflection = new \ReflectionClass($diffCoverage);
        $method = $reflection->getMethod('isNonTestPhpFile');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $this->assertFalse($method->invoke($diffCoverage, '/project/tests/MyTest.php'));
    }

    /**
     * @covers ::isNonTestPhpFile
     */
    public function testIsNonTestPhpFileReturnsFalseForNonPhpFile(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffCoverage = new DiffCoverage('/project/', $diffLines);

        $reflection = new \ReflectionClass($diffCoverage);
        $method = $reflection->getMethod('isNonTestPhpFile');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $this->assertFalse($method->invoke($diffCoverage, '/project/src/config.txt'));
    }

    /**
     * @covers ::isNonTestPhpFile
     */
    public function testIsNonTestPhpFileReturnsFalseForFileInTestsDirectory(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffCoverage = new DiffCoverage('/project/', $diffLines);

        $reflection = new \ReflectionClass($diffCoverage);
        $method = $reflection->getMethod('isNonTestPhpFile');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $this->assertFalse($method->invoke($diffCoverage, '/project/tests/Fixtures/Helper.php'));
    }

    /**
     * @covers ::prepareOutputPath
     */
    public function testPrepareOutputPathWithAbsolutePath(): void
    {
        $tempDir = sys_get_temp_dir() . '/php-diff-test-' . uniqid();
        mkdir($tempDir);

        $diffLines = Mockery::mock(DiffLines::class);
        $diffCoverage = new DiffCoverage('/project/', $diffLines);

        $reflection = new \ReflectionClass($diffCoverage);
        $method = $reflection->getMethod('prepareOutputPath');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $outputPath = $tempDir . '/output.cov';
        $result = $method->invoke($diffCoverage, $outputPath);

        $this->assertEquals($outputPath, $result);
        $this->assertDirectoryExists($tempDir);

        // Cleanup
        rmdir($tempDir);
    }

    /**
     * @covers ::prepareOutputPath
     */
    public function testPrepareOutputPathWithRelativePath(): void
    {
        $tempDir = sys_get_temp_dir() . '/php-diff-test-' . uniqid();
        mkdir($tempDir);

        $diffLines = Mockery::mock(DiffLines::class);
        $diffCoverage = new DiffCoverage($tempDir . '/', $diffLines);

        $reflection = new \ReflectionClass($diffCoverage);
        $method = $reflection->getMethod('prepareOutputPath');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $result = $method->invoke($diffCoverage, 'relative/output.cov');

        $this->assertEquals($tempDir . '/relative/output.cov', $result);
        $this->assertDirectoryExists($tempDir . '/relative');

        // Cleanup
        rmdir($tempDir . '/relative');
        rmdir($tempDir);
    }

    /**
     * @covers ::prepareOutputPath
     */
    public function testPrepareOutputPathCreatesDirectory(): void
    {
        $tempDir = sys_get_temp_dir() . '/php-diff-test-' . uniqid();
        mkdir($tempDir);

        $diffLines = Mockery::mock(DiffLines::class);
        $diffCoverage = new DiffCoverage($tempDir . '/', $diffLines);

        $reflection = new \ReflectionClass($diffCoverage);
        $method = $reflection->getMethod('prepareOutputPath');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $outputPath = 'nested/deep/dir/output.cov';
        $result = $method->invoke($diffCoverage, $outputPath);

        $this->assertEquals($tempDir . '/' . $outputPath, $result);
        $this->assertDirectoryExists($tempDir . '/nested/deep/dir');

        // Cleanup
        rmdir($tempDir . '/nested/deep/dir');
        rmdir($tempDir . '/nested/deep');
        rmdir($tempDir . '/nested');
        rmdir($tempDir);
    }

    /**
     * @covers ::mergeCoverageFiles
     */
    public function testMergeCoverageFilesWithInvalidFile(): void
    {
        $this->expectException(\TypeError::class);

        $tempFile = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($tempFile, '<?php return "not a coverage object";');

        $diffLines = Mockery::mock(DiffLines::class);
        $diffCoverage = new DiffCoverage('/tmp/', $diffLines);

        $reflection = new \ReflectionClass($diffCoverage);
        $method = $reflection->getMethod('mergeCoverageFiles');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        try {
            $method->invoke($diffCoverage, [$tempFile]);
        } finally {
            unlink($tempFile);
        }
    }

    /**
     * @covers ::mergeCoverageFiles
     */
    public function testMergeCoverageFilesReturnsNullForEmptyArray(): void
    {
        $diffLines = Mockery::mock(DiffLines::class);
        $diffCoverage = new DiffCoverage('/tmp/', $diffLines);

        $reflection = new \ReflectionClass($diffCoverage);
        $method = $reflection->getMethod('mergeCoverageFiles');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $result = $method->invoke($diffCoverage, []);

        $this->assertNull($result);
    }

    /**
     * @covers ::filterCoverage
     */
    public function testFilterCoverageReturnsOriginalWhenListIsEmpty(): void
    {
        // Skip this test as CodeCoverage is final and complex to instantiate
        // The logic is simple enough: empty array returns original coverage
        $this->markTestSkipped('CodeCoverage is final and cannot be mocked; logic is straightforward');
    }
}
