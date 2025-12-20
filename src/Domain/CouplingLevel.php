<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

/**
 * PHP 7.4 compatible Pseudo-Enum using class constants.
 */
final class CouplingLevel
{
    public const CONTRACT = 0.25;
    public const MODEL = 0.50;
    public const FUNCTIONAL = 0.75;
    public const INTRUSIVE = 1.00;
    
    // Kept for backward compatibility if needed, but not used in new logic
    public const STRUCTURAL = 0.35; 
    public const HIGH_RISK = 0.85;

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            (string)self::CONTRACT => 'Contract',
            (string)self::MODEL => 'Model',
            (string)self::STRUCTURAL => 'Structural',
            (string)self::FUNCTIONAL => 'Functional',
            (string)self::HIGH_RISK => 'High-Risk',
            (string)self::INTRUSIVE => 'Intrusive',
        ];
    }

    public static function getLabel(float $level): string
    {
        return self::labels()[(string)$level] ?? 'Unknown';
    }

    public static function getGrade(float $score): string
    {
        if ($score >= 0.8) return 'A';
        if ($score >= 0.6) return 'B';
        if ($score >= 0.4) return 'C';
        if ($score >= 0.2) return 'D';
        return 'F';
    }
}
