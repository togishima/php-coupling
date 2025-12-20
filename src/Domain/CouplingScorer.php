<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

class CouplingScorer implements ScorerInterface
{
    public function calculateStrength(Dependency $dependency, ?ClassInfo $targetInfo): float
    {
        return CouplingConfig::resolveLevel($dependency, $targetInfo);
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

    /**
     * Alignment: how well strength and distance match the ideal patterns
     * Ideal: (strong + close) OR (weak + far)
     */
    public function calculateAlignment(float $strength, float $distance): float
    {
        // cargo-coupling: 1.0 - (strength - (1.0 - distance)).abs()
        return 1.0 - abs($strength - (1.0 - $distance));
    }

    /**
     * Combined score: alignment * stability_impact
     */
    public function calculateBalanceScore(float $strength, float $distance, float $volatility): float
    {
        $alignment = $this->calculateAlignment($strength, $distance);
        $volatilityImpact = 1.0 - ($volatility * $strength);
        
        return $alignment * $volatilityImpact;
    }
}
