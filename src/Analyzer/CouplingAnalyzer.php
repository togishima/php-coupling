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
            $distance = $this->scorer->calculateDistance($dependency->sourceClass, $dependency->targetClass);
            $strength = $this->scorer->calculateStrength($dependency, $targetInfo);

            $results[] = [
                'source' => $dependency->sourceClass,
                'target' => $dependency->targetClass,
                'type' => $dependency->type,
                'line' => $dependency->line,
                'distance' => $distance,
                'strength' => $strength,
                'isDisturbing' => ($strength >= 4 && $distance >= 2),
            ];
        }

        return $results;
    }
}
