<?php

namespace BrianHenryIE\PhpDiffTest\Unit;

use BrianHenryIE\PhpDiffTest\DiffFilter\TestMethodRecorderVisitor;
use BrianHenryIE\PhpDiffTest\TestCase;
use PhpParser\NodeTraverser;
use PhpParser\ParserFactory;

/**
 * @coversDefaultClass \BrianHenryIE\PhpDiffTest\DiffFilter\TestMethodRecorderVisitor
 */
class TestMethodRecorderVisitorTest extends TestCase
{
    /**
     * @covers ::getMethods
     */
    public function testGetMethodsReturnsEmptyArrayInitially(): void
    {
        $visitor = new TestMethodRecorderVisitor();

        $this->assertIsArray($visitor->getMethods());
        $this->assertEmpty($visitor->getMethods());
    }

    /**
     * @covers ::enterNode
     * @covers ::isTestMethod
     * @covers ::addMethod
     * @covers ::getMethods
     */
    public function testVisitorFindsTestMethods(): void
    {
        $code = <<<'PHP'
<?php
namespace MyNamespace;

class MyTest extends \PHPUnit\Framework\TestCase
{
    public function testSomething()
    {
        $this->assertTrue(true);
    }

    public function testAnotherThing()
    {
        $this->assertEquals(1, 1);
    }

    public function nonTestMethod()
    {
        return 'not a test';
    }
}
PHP;

        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $ast = $parser->parse($code);

        $visitor = new TestMethodRecorderVisitor();
        $traverser = new NodeTraverser();
        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        $methods = $visitor->getMethods();

        $this->assertCount(2, $methods);
        $this->assertArrayHasKey('MyNamespace\\MyTest::testSomething', $methods);
        $this->assertArrayHasKey('MyNamespace\\MyTest::testAnotherThing', $methods);
        $this->assertArrayNotHasKey('MyNamespace\\MyTest::nonTestMethod', $methods);
    }

    /**
     * @covers ::enterNode
     * @covers ::isTestMethod
     */
    public function testVisitorIgnoresNonTestMethods(): void
    {
        $code = <<<'PHP'
<?php
namespace MyNamespace;

class MyTest
{
    public function setUp()
    {
    }

    public function tearDown()
    {
    }

    public function helper()
    {
    }
}
PHP;

        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $ast = $parser->parse($code);

        $visitor = new TestMethodRecorderVisitor();
        $traverser = new NodeTraverser();
        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        $methods = $visitor->getMethods();

        $this->assertEmpty($methods);
    }

    /**
     * @covers ::enterNode
     * @covers ::getMethods
     */
    public function testVisitorRecordsLineNumbers(): void
    {
        $code = <<<'PHP'
<?php
namespace MyNamespace;

class MyTest
{
    public function testMethod()
    {
        $x = 1;
        $y = 2;
        return $x + $y;
    }
}
PHP;

        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $ast = $parser->parse($code);

        $visitor = new TestMethodRecorderVisitor();
        $traverser = new NodeTraverser();
        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        $methods = $visitor->getMethods();

        $this->assertArrayHasKey('MyNamespace\\MyTest::testMethod', $methods);
        $range = $methods['MyNamespace\\MyTest::testMethod'];
        $this->assertIsArray($range);
        $this->assertCount(2, $range);
        $this->assertIsInt($range[0]); // start line
        $this->assertIsInt($range[1]); // end line
        $this->assertGreaterThan($range[0], $range[1]); // end > start
    }

    /**
     * @covers ::enterNode
     */
    public function testVisitorHandlesMultipleClasses(): void
    {
        $code = <<<'PHP'
<?php
namespace MyNamespace;

class FirstTest
{
    public function testFirst()
    {
    }
}

class SecondTest
{
    public function testSecond()
    {
    }
}
PHP;

        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $ast = $parser->parse($code);

        $visitor = new TestMethodRecorderVisitor();
        $traverser = new NodeTraverser();
        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        $methods = $visitor->getMethods();

        $this->assertCount(2, $methods);
        $this->assertArrayHasKey('MyNamespace\\FirstTest::testFirst', $methods);
        $this->assertArrayHasKey('MyNamespace\\SecondTest::testSecond', $methods);
    }

    /**
     * @covers ::enterNode
     */
    public function testVisitorHandlesClassWithoutNamespace(): void
    {
        $code = <<<'PHP'
<?php

class MyTest
{
    public function testSomething()
    {
    }
}
PHP;

        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $ast = $parser->parse($code);

        $visitor = new TestMethodRecorderVisitor();
        $traverser = new NodeTraverser();
        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        $methods = $visitor->getMethods();

        $this->assertCount(1, $methods);
        // When no namespace, it should still work but have leading backslash
        $keys = array_keys($methods);
        $this->assertStringContainsString('MyTest::testSomething', $keys[0]);
    }

    /**
     * @covers ::isTestMethod
     */
    public function testIsTestMethodIdentifiesTestPrefix(): void
    {
        $code = <<<'PHP'
<?php
namespace Test;

class ExampleTest
{
    public function testWithPrefix() {}
    public function testAnotherOne() {}
    public function test() {}
    public function testing() {} // should not match (testing not test*)
}
PHP;

        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $ast = $parser->parse($code);

        $visitor = new TestMethodRecorderVisitor();
        $traverser = new NodeTraverser();
        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        $methods = $visitor->getMethods();

        // 'test' and 'testWithPrefix' and 'testAnotherOne' should match
        // 'testing' starts with 'test' so it should also match
        $this->assertCount(4, $methods);
        $this->assertArrayHasKey('Test\\ExampleTest::testWithPrefix', $methods);
        $this->assertArrayHasKey('Test\\ExampleTest::testAnotherOne', $methods);
        $this->assertArrayHasKey('Test\\ExampleTest::test', $methods);
        $this->assertArrayHasKey('Test\\ExampleTest::testing', $methods);
    }
}
