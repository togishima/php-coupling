<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure;

use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\RepositoryInterface;

class StreamRepository implements RepositoryInterface
{
    public function saveClass(ClassInfo $class): void
    {
        echo json_encode(['type' => 'class', 'data' => $class]) . "\n";
    }

    public function saveDependency(Dependency $dependency): void
    {
        echo json_encode(['type' => 'dependency', 'data' => $dependency]) . "\n";
    }

    public function getClassMap(): array { return []; }
    public function getDependencies(): array { return []; }
    public function iterateDependencies(): iterable { return []; }
    public function clear(): void {}
}
