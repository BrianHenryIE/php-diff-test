<?php

namespace BrianHenryIE\PhpDiffTest\Unit;

use BrianHenryIE\PhpDiffTest\DiffLines;
use BrianHenryIE\PhpDiffTest\TestCase;
use Gitonomy\Git\Diff\Diff;
use Gitonomy\Git\Diff\File;
use Gitonomy\Git\Diff\FileChange;
use Gitonomy\Git\Repository;
use Gitonomy\Git\WorkingCopy;
use Mockery;
use ReflectionClass;

/**
 * @coversDefaultClass \BrianHenryIE\PhpDiffTest\DiffLines
 */
class DiffLinesTest extends TestCase
{
    /**
     * @covers ::__construct
     */
    public function testConstructorWithRepository(): void
    {
        $repository = Mockery::mock(Repository::class);
        $diffLines = new DiffLines('/path/to/repo/', $repository);

        $this->assertInstanceOf(DiffLines::class, $diffLines);
    }

    /**
     * @covers ::getNumberOfLinesInAFile
     */
    public function testGetNumberOfLinesInReadableFile(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'test');
        // Without trailing newline, SplFileObject->key() returns 0, so result is 0-1 = -1
        // But with trailing newline, it returns the correct number
        file_put_contents($tempFile, "line1\nline2\nline3\n");

        $repository = Mockery::mock(Repository::class);
        $diffLines = new DiffLines('/tmp/', $repository);

        $reflection = new ReflectionClass($diffLines);
        $method = $reflection->getMethod('getNumberOfLinesInAFile');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $result = $method->invoke($diffLines, $tempFile);

        // With 3 lines + trailing newline, key() returns 3, so 3-1 = 2
        $this->assertEquals(2, $result);

        unlink($tempFile);
    }

    /**
     * @covers ::getNumberOfLinesInAFile
     */
    public function testGetNumberOfLinesInUnreadableFile(): void
    {
        $repository = Mockery::mock(Repository::class);
        $diffLines = new DiffLines('/tmp/', $repository);

        $reflection = new ReflectionClass($diffLines);
        $method = $reflection->getMethod('getNumberOfLinesInAFile');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $result = $method->invoke($diffLines, '/nonexistent/file.php');

        $this->assertEquals(PHP_INT_MAX, $result);
    }

    /**
     * @covers ::getChangedFiles
     */
    public function testGetChangedFilesReturnsAllTypes(): void
    {
        $file1 = Mockery::mock(File::class);
        $file2 = Mockery::mock(File::class);

        $diff = Mockery::mock(Diff::class);
        $diff->shouldReceive('getFiles')->andReturn([$file1]);

        $staged = Mockery::mock(Diff::class);
        $staged->shouldReceive('getFiles')->andReturn([$file2]);

        $pending = Mockery::mock(Diff::class);
        $pending->shouldReceive('getFiles')->andReturn([]);

        $workingCopy = Mockery::mock(WorkingCopy::class);
        $workingCopy->shouldReceive('getDiffStaged')->andReturn($staged);
        $workingCopy->shouldReceive('getDiffPending')->andReturn($pending);
        $workingCopy->shouldReceive('getUntrackedFiles')->andReturn(['untracked.php']);

        $repository = Mockery::mock(Repository::class);
        $repository->shouldReceive('getDiff')->with('main..HEAD~0')->andReturn($diff);
        $repository->shouldReceive('getWorkingCopy')->andReturn($workingCopy);

        $diffLines = new DiffLines('/tmp/', $repository);

        $reflection = new ReflectionClass($diffLines);
        $method = $reflection->getMethod('getChangedFiles');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $result = $method->invoke($diffLines, $repository, 'main', 'HEAD~0');

        $this->assertCount(3, $result);
        $this->assertContains('untracked.php', $result);
    }

    /**
     * @covers ::getChangedLinesPerFile
     */
    public function testGetChangedLinesPerFileForNewFile(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($tempFile, "line1\nline2\nline3\n");

        $fileChange = Mockery::mock(FileChange::class);
        $fileChange->shouldReceive('getRangeOldStart')->andReturn(0);
        $fileChange->shouldReceive('getRangeOldCount')->andReturn(0);

        $file = Mockery::mock(File::class);
        $file->shouldReceive('getChanges')->andReturn([$fileChange]);

        $repository = Mockery::mock(Repository::class);
        $diffLines = new DiffLines('/tmp/', $repository);

        $reflection = new ReflectionClass($diffLines);
        $method = $reflection->getMethod('getChangedLinesPerFile');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $result = $method->invoke($diffLines, $file, $tempFile);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        // With trailing newline, getNumberOfLinesInAFile returns 2
        $this->assertEquals([0, 2], $result[0]);

        unlink($tempFile);
    }

    /**
     * @covers ::getChangedLinesPerFile
     */
    public function testGetChangedLinesPerFileForModifiedFile(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($tempFile, "line1\nline2\nline3\nline4\nline5\n");

        $fileChange = Mockery::mock(FileChange::class);
        $fileChange->shouldReceive('getRangeOldStart')->andReturn(5);
        $fileChange->shouldReceive('getRangeOldCount')->andReturn(5);
        $fileChange->shouldReceive('getRangeNewStart')->andReturn(5);
        $fileChange->shouldReceive('getRangeNewCount')->andReturn(5);

        $file = Mockery::mock(File::class);
        $file->shouldReceive('getChanges')->andReturn([$fileChange]);

        $repository = Mockery::mock(Repository::class);
        $diffLines = new DiffLines('/tmp/', $repository);

        $reflection = new ReflectionClass($diffLines);
        $method = $reflection->getMethod('getChangedLinesPerFile');
        PHP_VERSION_ID < 80100 && $method->setAccessible(true);

        $result = $method->invoke($diffLines, $file, $tempFile);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        // Context lines are subtracted: start+3, start+count-3
        $this->assertEquals([8, 7], $result[0]);

        unlink($tempFile);
    }

    /**
     * @covers ::getChangedLines
     */
    public function testGetChangedLinesFiltersDeletedFiles(): void
    {
        $file1 = Mockery::mock(File::class);
        $file1->shouldReceive('isDeletion')->andReturn(true);

        $file2 = Mockery::mock(File::class);
        $file2->shouldReceive('isDeletion')->andReturn(false);
        $file2->shouldReceive('getName')->andReturn('test.php');
        $file2->shouldReceive('getChanges')->andReturn([]);

        $diff = Mockery::mock(Diff::class);
        $diff->shouldReceive('getFiles')->andReturn([$file1, $file2]);

        $staged = Mockery::mock(Diff::class);
        $staged->shouldReceive('getFiles')->andReturn([]);

        $pending = Mockery::mock(Diff::class);
        $pending->shouldReceive('getFiles')->andReturn([]);

        $workingCopy = Mockery::mock(WorkingCopy::class);
        $workingCopy->shouldReceive('getDiffStaged')->andReturn($staged);
        $workingCopy->shouldReceive('getDiffPending')->andReturn($pending);
        $workingCopy->shouldReceive('getUntrackedFiles')->andReturn([]);

        $repository = Mockery::mock(Repository::class);
        $repository->shouldReceive('getDiff')->with('main..HEAD~0')->andReturn($diff);
        $repository->shouldReceive('getWorkingCopy')->andReturn($workingCopy);

        $diffLines = new DiffLines('/tmp/', $repository);

        $result = $diffLines->getChangedLines('main', 'HEAD~0');

        // Should only contain file2, not the deleted file1
        $this->assertCount(1, $result);
        $this->assertArrayHasKey('/tmp/test.php', $result);
    }

    /**
     * @covers ::getChangedLines
     */
    public function testGetChangedLinesWithFilePathFilter(): void
    {
        $file1 = Mockery::mock(File::class);
        $file1->shouldReceive('isDeletion')->andReturn(false);
        $file1->shouldReceive('getName')->andReturn('src/Test.php');
        $file1->shouldReceive('getChanges')->andReturn([]);

        $file2 = Mockery::mock(File::class);
        $file2->shouldReceive('isDeletion')->andReturn(false);
        $file2->shouldReceive('getName')->andReturn('src/Other.txt');
        $file2->shouldReceive('getChanges')->andReturn([]);

        $diff = Mockery::mock(Diff::class);
        $diff->shouldReceive('getFiles')->andReturn([$file1, $file2]);

        $staged = Mockery::mock(Diff::class);
        $staged->shouldReceive('getFiles')->andReturn([]);

        $pending = Mockery::mock(Diff::class);
        $pending->shouldReceive('getFiles')->andReturn([]);

        $workingCopy = Mockery::mock(WorkingCopy::class);
        $workingCopy->shouldReceive('getDiffStaged')->andReturn($staged);
        $workingCopy->shouldReceive('getDiffPending')->andReturn($pending);
        $workingCopy->shouldReceive('getUntrackedFiles')->andReturn([]);

        $repository = Mockery::mock(Repository::class);
        $repository->shouldReceive('getDiff')->with('main..HEAD~0')->andReturn($diff);
        $repository->shouldReceive('getWorkingCopy')->andReturn($workingCopy);

        $diffLines = new DiffLines('/tmp/', $repository);

        $phpFilter = fn($path) => str_ends_with($path, '.php');
        $result = $diffLines->getChangedLines('main', 'HEAD~0', $phpFilter);

        // Should only contain .php files
        $this->assertCount(1, $result);
        $this->assertArrayHasKey('/tmp/src/Test.php', $result);
        $this->assertArrayNotHasKey('/tmp/src/Other.txt', $result);
    }
}
