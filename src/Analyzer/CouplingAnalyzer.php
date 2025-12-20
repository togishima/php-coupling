<?php

declare(strict_types=1);

namespace PhpCoupling\Analyzer;

use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\ScorerInterface;

class CouplingAnalyzer
{
    /** @var array<string, ClassInfo> */
    private array $classMap;
    private ScorerInterface $scorer;

    public function __construct(array $classMap, ScorerInterface $scorer)
    {
        $this->classMap = $classMap;
        $this->scorer = $scorer;
    }

    public function analyze(array $dependencies): array
    {
        $results = [];

        foreach ($dependencies as $dependency) {
            // Self dependency ignored
            if ($dependency->sourceClass === $dependency->targetClass) {
                continue;
            }

            // Resolve target class info
            $targetInfo = $this->classMap[$dependency->targetClass] ?? null;

             // Calculate metrics via Scorer
            $rawDistance = $this->scorer->calculateDistance($dependency->sourceClass, $dependency->targetClass);
            $distance = \PhpCoupling\Domain\CouplingConfig::normalizeDistance($rawDistance);
            $strength = $this->scorer->calculateStrength($dependency, $targetInfo);

            $results[] = [
                'source' => $dependency->sourceClass,
                'target' => $dependency->targetClass,
                'type' => $dependency->type,
                'line' => $dependency->line,
                'distance' => $distance,
                'rawDistance' => $rawDistance,
                'strength' => $strength,
                'isDisturbing' => ($strength >= \PhpCoupling\Domain\CouplingLevel::FUNCTIONAL && $distance >= 0.5),
            ];
        }

        return $results;
    }
}
