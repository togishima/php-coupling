<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

class CouplingScorer implements ScorerInterface
{
    public function calculateStrength(Dependency $dependency, ?ClassInfo $targetInfo): int
    {
        return CouplingConfig::resolveLevel($dependency, $targetInfo)->value;
    }

    public function calculateDistance(string $classA, string $classB): int
    {
        if ($classA === $classB) {
            return 0;
        }

        $partsA = explode('\\', $classA);
        $partsB = explode('\\', $classB);
        
        $countA = count($partsA);
        $countB = count($partsB);

        $commonPrefix = 0;
        $minCount = min($countA, $countB);

        for ($i = 0; $i < $minCount; $i++) {
            if ($partsA[$i] === $partsB[$i]) {
                $commonPrefix++;
            } else {
                break;
            }
        }

        return ($countA + $countB) - 2 * $commonPrefix;
    }
}
