<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

/**
 * PHP 7.4 compatible Pseudo-Enum using class constants.
 */
final class CouplingLevel
{
    public const CONTRACT = 0.00;
    public const MODEL = 0.25;
    public const FUNCTIONAL = 0.50;
    public const STRUCTURAL = 0.75;
    public const HIGH_RISK = 0.90;
    public const INTRUSIVE = 1.00;

    public static function getGrade(float $score): string
    {
        if ($score >= 0.8) return 'A';
        if ($score >= 0.6) return 'B';
        if ($score >= 0.4) return 'C';
        if ($score >= 0.2) return 'D';
        return 'F';
    }
}
