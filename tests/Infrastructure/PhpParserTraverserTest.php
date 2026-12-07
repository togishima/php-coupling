<?php

declare(strict_types=1);

namespace PhpCoupling\Tests\Infrastructure;

use PhpCoupling\Infrastructure\PhpParserAdapter;
use PhpCoupling\Infrastructure\PhpParserTraverser;
use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;
use PHPUnit\Framework\TestCase;

class PhpParserTraverserTest extends TestCase
{
    public function testVisitorsFromAnEarlierTraversalDoNotSeeLaterNodes(): void
    {
        $traverser = PhpParserTraverser::createDefault();
        $parser = PhpParserAdapter::createDefault();
        $first = new ClassCountingVisitor();
        $second = new ClassCountingVisitor();

        $traverser->traverse($parser->parse('<?php class A {}'), [$first]);
        $traverser->traverse($parser->parse('<?php class B {}'), [$second]);

        $this->assertSame(1, $first->count, 'the first visitor must only see the first file');
        $this->assertSame(1, $second->count);
    }
}

class ClassCountingVisitor extends NodeVisitorAbstract
{
    public int $count = 0;

    public function enterNode(Node $node)
    {
        if ($node instanceof Node\Stmt\Class_) {
            $this->count++;
        }
        return null;
    }
}
