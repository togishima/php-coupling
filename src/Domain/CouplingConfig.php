<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

class CouplingConfig
{
    /**
     * Maps basic dependency types to their default levels.
     */
    public const TYPE_MAP = [
        Dependency::TYPE_EXTENDS => CouplingLevel::FUNCTIONAL,
        Dependency::TYPE_IMPLEMENTS => CouplingLevel::CONTRACT,
        Dependency::TYPE_USE_TRAIT => CouplingLevel::STRUCTURAL,
        Dependency::TYPE_NEW => CouplingLevel::FUNCTIONAL,
        Dependency::TYPE_STATIC_CALL => CouplingLevel::FUNCTIONAL,
        Dependency::TYPE_PROPERTY => CouplingLevel::MODEL,
        Dependency::TYPE_METHOD_PARAM => CouplingLevel::MODEL,
        Dependency::TYPE_METHOD_RETURN => CouplingLevel::MODEL,
    ];

    /**
     * Special rules based on target class type.
     */
    public function resolveLevel(Dependency $dependency, ?ClassInfo $targetInfo): float
    {
        $type = $dependency->type;
        $targetType = $targetInfo ? $targetInfo->type : null;

        // Rule: External dependencies with strong coupling
        if ($targetInfo === null) {
            if (in_array($type, [Dependency::TYPE_NEW, Dependency::TYPE_STATIC_CALL], true)) {
                return CouplingLevel::FUNCTIONAL;
            }
            if ($type === Dependency::TYPE_EXTENDS) {
                return CouplingLevel::INTRUSIVE;
            }
        }

        // Rule: Extends depends on target type
        if ($type === Dependency::TYPE_EXTENDS) {
            if ($targetType === ClassInfo::TYPE_ABSTRACT) {
                return CouplingLevel::HIGH_RISK;
            }
            return CouplingLevel::FUNCTIONAL;
        }

        // Rule: If target is interface, it's always Contract for type hints
        if ($targetType === ClassInfo::TYPE_INTERFACE && 
            in_array($type, [Dependency::TYPE_PROPERTY, Dependency::TYPE_METHOD_PARAM, Dependency::TYPE_METHOD_RETURN], true)) {
            return CouplingLevel::CONTRACT;
        }

        return self::TYPE_MAP[$type] ?? CouplingLevel::FUNCTIONAL; // Default fallback
    }

    /**
     * Normalizes distance to 0.0 - 1.0 (Same: 0.25, Different: 0.50, External: 1.0)
     */
    public function normalizeDistance(int $rawDistance, bool $isExternal = false): float
    {
        if ($rawDistance === 0) {
            return 0.25; // Same namespace
        }
        if ($rawDistance <= 4) {
            return 0.50; // Close (e.g. cross-layer within same package)
        }
        
        // Distinguish internal "Far" from external dependencies.
        // Conceptually, internal cross-layer is 0.75, while external is 1.0.
        return $isExternal ? 1.00 : 0.75;
    }

    /**
     * Normalizes volatility to 0.0 - 1.0 (Low: 0.0, Medium: 0.5, High: 1.0)
     */
    public function normalizeVolatility(int $commitCount): float
    {
        if ($commitCount <= 2) {
            return 0.0;
        }
        if ($commitCount <= 10) {
            return 0.5;
        }
        return 1.0;
    }
}
