<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure;

use PhpCoupling\Domain\AstTraverserInterface;
use PhpParser\NodeTraverserInterface;

class PhpParserTraverser implements AstTraverserInterface
{
    private NodeTraverserInterface $traverser;

    public function __construct(NodeTraverserInterface $traverser)
    {
        $this->traverser = $traverser;
    }

    public function traverse(array $nodes, array $visitors): void
    {
        foreach ($visitors as $visitor) {
            $this->traverser->addVisitor($visitor);
        }

        $this->traverser->traverse($nodes);
    }
}
