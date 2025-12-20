<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

interface ScorerInterface
{
    public function calculateStrength(Dependency $dependency, ?ClassInfo $targetInfo): int;

    public function calculateDistance(string $classA, string $classB): int;
}
