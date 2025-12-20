<?php

declare(strict_types=1);

namespace PhpCoupling\Analyzer;

use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\Dependency;

class CouplingAnalyzer
{
    /** @var array<string, ClassInfo> */
    private array $classMap;

    public function __construct(array $classMap)
    {
        $this->classMap = $classMap;
    }

    public function analyze(array $dependencies): array
    {
        $results = [];

        foreach ($dependencies as $dependency) {
            // Self dependency ignored?
            if ($dependency->sourceClass === $dependency->targetClass) {
                continue;
            }

            // Resolve target class info
            $targetInfo = $this->classMap[$dependency->targetClass] ?? null;

             // Calculate metrics
            $distance = $this->calculateDistance($dependency->sourceClass, $dependency->targetClass);
            $strength = $this->calculateStrength($dependency, $targetInfo);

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

    private function calculateDistance(string $classA, string $classB): int
    {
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

    private function calculateStrength(Dependency $dependency, ?ClassInfo $targetInfo): int
    {
        $type = $dependency->type;
        $targetType = $targetInfo ? $targetInfo->type : null;

        // Strength 1: Contract (Interface)
        if ($type === Dependency::TYPE_IMPLEMENTS) {
            return 1;
        }
        if ($targetType === ClassInfo::TYPE_INTERFACE && 
           ($type === Dependency::TYPE_PROPERTY || $type === Dependency::TYPE_METHOD_PARAM || $type === Dependency::TYPE_METHOD_RETURN)) {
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
        
        // Default fallbacks (e.g. usage of Concrete class in property/method)
        // Spec says: "Depends on DTOs, readonly classes" -> 2
        // But for generic concrete class usage, it's often stronger than interface but maybe not 5?
        // Spec is slightly ambiguous on "Property type being Concrete Class".
        // "Method Signature ... : ReturnType"
        // Let's assume usage of Concrete Class as Type Hint is Strength 2 (Model) or higher?
        // Spec table: 
        // 1: Interface
        // 2: DTO/Readonly
        // 3: Trait
        // 4: Extend Abstract
        // 5: Extend Concrete, New, Static
        
        // If it's a type hint (Property/Param/Return) and target is Concrete Class:
        // If simple data structure -> 2. If Service -> ??
        // Let's default to 2 for now as "Type Hinting" generally is better than "New".
        if (in_array($type, [Dependency::TYPE_PROPERTY, Dependency::TYPE_METHOD_PARAM, Dependency::TYPE_METHOD_RETURN])) {
             if ($targetType === ClassInfo::TYPE_CLASS) {
                 // ideally check if it's a DTO, but for now 2
                 return 2; 
             }
             // If target unknown or abstract (abstract class as type hint is better than extending it?)
             // Abstract class type hint -> Strength 4? Spec says "Abstract class to dependency is strong coupling" -> "extends AbstractClass" is 4.
             // "Type hinting to interface" is 1.
             // Type hinting to Abstract Class? Probably between 1 and 4. Let's say 3 or 4.
             // Let's assign 2 for generic class type hints for now to be safe, or 3?
             // Let's stick to 2 as per "Model" level for class type hints.
             return 2;
        }
        
        // Default
        return 0;
    }
}
