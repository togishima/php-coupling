<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure;

use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\RepositoryInterface;

class InMemoryRepository implements RepositoryInterface
{
    /** @var array<string, ClassInfo> */
    private array $classMap = [];

    /** @var Dependency[] */
    private array $dependencies = [];

    public function saveClass(ClassInfo $class): void
    {
        $this->classMap[$class->name] = $class;
    }

    public function saveDependency(Dependency $dependency): void
    {
        $this->dependencies[] = $dependency;
    }

    public function getClassMap(): array
    {
        return $this->classMap;
    }

    public function getDependencies(): array
    {
        return $this->dependencies;
    }

    public function iterateDependencies(): iterable
    {
        yield from $this->dependencies;
    }

    public function clear(): void
    {
        $this->classMap = [];
        $this->dependencies = [];
    }
}
