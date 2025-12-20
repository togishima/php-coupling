<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

/**
 * PHP 7.4 compatible Pseudo-Enum using class constants.
 */
final class CouplingLevel
{
    public const CONTRACT = 1;
    public const MODEL = 2;
    public const STRUCTURAL = 3;
    public const HIGH_RISK = 4;
    public const FUNCTIONAL = 5;

    /**
     * @return array<int, string>
     */
    public static function labels(): array
    {
        return [
            self::CONTRACT => 'Contract',
            self::MODEL => 'Model',
            self::STRUCTURAL => 'Structural',
            self::HIGH_RISK => 'High-Risk',
            self::FUNCTIONAL => 'Functional',
        ];
    }

    public static function getLabel(int $level): string
    {
        return self::labels()[$level] ?? 'Unknown';
    }
}
