<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

class CouplingConfig
{
    /**
     * Maps basic dependency types to their default levels.
     */
    public const TYPE_MAP = [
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
    public static function resolveLevel(Dependency $dependency, ?ClassInfo $targetInfo): CouplingLevel
    {
        $type = $dependency->type;
        $targetType = $targetInfo ? $targetInfo->type : null;

        // Rule: Extends depends on target type
        if ($type === Dependency::TYPE_EXTENDS) {
            if ($targetType === ClassInfo::TYPE_ABSTRACT) {
                return CouplingLevel::HIGH_RISK;
            }
            return CouplingLevel::FUNCTIONAL;
        }

        // Rule: If target is interface, it's always Contract for type hints
        if ($targetType === ClassInfo::TYPE_INTERFACE && 
            in_array($type, [Dependency::TYPE_PROPERTY, Dependency::TYPE_METHOD_PARAM, Dependency::TYPE_METHOD_RETURN])) {
            return CouplingLevel::CONTRACT;
        }

        return self::TYPE_MAP[$type] ?? CouplingLevel::FUNCTIONAL; // Default fallback
    }
}
