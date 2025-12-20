<?php

declare(strict_types=1);

namespace PhpCoupling\Application\Collector;

interface VisitorFactoryInterface
{
    /**
     * @return object[]
     */
    public function createClassVisitor(string $filePath): array;

    /**
     * @return object[]
     */
    public function createDependencyVisitor(): array;
}
