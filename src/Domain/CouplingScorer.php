<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

class CouplingScorer implements ScorerInterface
{
    public function calculateStrength(Dependency $dependency, ?ClassInfo $targetInfo): int
    {
        $type = $dependency->type;
        $targetType = $targetInfo ? $targetInfo->type : null;

        // Strength 1: Contract (Interface)
        if ($type === Dependency::TYPE_IMPLEMENTS) {
            return 1;
        }
        if ($targetType === ClassInfo::TYPE_INTERFACE && 
           (in_array($type, [Dependency::TYPE_PROPERTY, Dependency::TYPE_METHOD_PARAM, Dependency::TYPE_METHOD_RETURN]))) {
            return 1;
        }

        // Strength 3: Structural (Trait)
        if ($type === Dependency::TYPE_USE_TRAIT) {
            return 3;
        }

        // Strength 4: High-Risk (Abstract Class Inheritance)
        if ($type === Dependency::TYPE_EXTENDS && $targetType === ClassInfo::TYPE_ABSTRACT) {
            return 4;
        }

        // Strength 5: Functional (Concrete Inheritance, New, Static)
        if ($type === Dependency::TYPE_EXTENDS && $targetType === ClassInfo::TYPE_CLASS) {
            return 5;
        }
        if ($type === Dependency::TYPE_NEW) {
            return 5;
        }
        if ($type === Dependency::TYPE_STATIC_CALL) {
             return 5;
        }
        
        // Strength 2: Model (Type hinting to Concrete Class)
        if (in_array($type, [Dependency::TYPE_PROPERTY, Dependency::TYPE_METHOD_PARAM, Dependency::TYPE_METHOD_RETURN])) {
             if ($targetType === ClassInfo::TYPE_CLASS) {
                 return 2; 
             }
             // Default for unknown or other types of hints
             return 2;
        }
        
        return 0; // Unknown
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
