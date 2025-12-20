<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure;

use PhpCoupling\Domain\AstTraverserInterface;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;

class PhpParserTraverser implements AstTraverserInterface
{
    public function traverse(array $nodes, array $visitors): void
    {
        $traverser = new NodeTraverser();
        $traverser->addVisitor(new NameResolver());
        
        foreach ($visitors as $visitor) {
            $traverser->addVisitor($visitor);
        }

        $traverser->traverse($nodes);
    }
}
