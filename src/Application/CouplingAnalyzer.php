<?php

declare(strict_types=1);

namespace PhpCoupling\Application;

use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\ScorerInterface;
use PhpCoupling\Domain\RepositoryInterface;

class CouplingAnalyzer
{
    private RepositoryInterface $repository;
    private ScorerInterface $scorer;

    public function __construct(RepositoryInterface $repository, ScorerInterface $scorer)
    {
        $this->repository = $repository;
        $this->scorer = $scorer;
    }

    public function analyze(): array
    {
        $results = [];
        $classMap = $this->repository->getClassMap();
        $dependencies = $this->repository->getDependencies();

        foreach ($dependencies as $dependency) {
            // Self dependency ignored
            if ($dependency->sourceClass === $dependency->targetClass) {
                continue;
            }

            // Resolve target class info
            $targetInfo = $classMap[$dependency->targetClass] ?? null;

            // Calculate metrics via Scorer (distance is now normalized float)
            $distance = $this->scorer->calculateDistance($dependency->sourceClass, $dependency->targetClass);
            $strength = $this->scorer->calculateStrength($dependency, $targetInfo);

            $results[] = [
                'source' => $dependency->sourceClass,
                'target' => $dependency->targetClass,
                'type' => $dependency->type,
                'line' => $dependency->line,
                'distance' => $distance,
                'strength' => $strength,
                'isDisturbing' => ($strength >= \PhpCoupling\Domain\CouplingLevel::FUNCTIONAL && $distance >= 0.5),
            ];
        }

        return $results;
    }
}
