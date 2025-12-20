<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

interface AstTraverserInterface
{
    /**
     * @param array $nodes
     * @param array $visitors
     * @return void
     */
    public function traverse(array $nodes, array $visitors): void;
}
