<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

interface AstTraverserInterface
{
    /**
     * @param array<mixed> $nodes
     * @param array<object> $visitors
     * @return array<mixed>
     */
    public function traverse(array $nodes, array $visitors): array;
}
