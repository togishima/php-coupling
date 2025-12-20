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

    public static function createDefault(): self
    {
        return new self(new \PhpParser\NodeTraverser());
    }

    /**
     * @param array<mixed> $nodes
     * @param array<\PhpParser\NodeVisitor> $visitors
     * @return array<mixed>
     */
    public function traverse(array $nodes, array $visitors): array
    {
        foreach ($visitors as $visitor) {
            $this->traverser->addVisitor($visitor);
        }

        return $this->traverser->traverse($nodes);
    }
}
