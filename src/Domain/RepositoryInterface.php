<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

interface RepositoryInterface
{
    public function saveClass(ClassInfo $class): void;

    public function saveDependency(Dependency $dependency): void;

    /**
     * @return array<string, ClassInfo>
     */
    public function getClassMap(): array;

    /**
     * @return Dependency[]
     */
    public function getDependencies(): array;

    /**
     * Stream dependencies one at a time, in the same order as
     * getDependencies(), without materializing the full list.
     *
     * @return iterable<Dependency>
     */
    public function iterateDependencies(): iterable;

    public function clear(): void;
}
