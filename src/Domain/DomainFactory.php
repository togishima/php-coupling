<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

class DomainFactory
{
    public function createClassInfo(string $name, string $filePath, string $type): ClassInfo
    {
        return new ClassInfo($name, $filePath, $type);
    }

    public function createDependency(string $source, string $target, string $type, int $line): Dependency
    {
        return new Dependency($source, $target, $type, $line);
    }
}
