<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

use PhpParser\NodeVisitor;

interface AstTraverserInterface
{
    /**
     * @param \PhpParser\Node[] $nodes
     * @param NodeVisitor[] $visitors
     * @return void
     */
    public function traverse(array $nodes, array $visitors): void;
}
