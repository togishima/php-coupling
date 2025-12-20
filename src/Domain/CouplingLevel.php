<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

enum CouplingLevel: int
{
    case CONTRACT = 1;
    case MODEL = 2;
    case STRUCTURAL = 3;
    case HIGH_RISK = 4;
    case FUNCTIONAL = 5;

    public function label(): string
    {
        return match($this) {
            self::CONTRACT => 'Contract',
            self::MODEL => 'Model',
            self::STRUCTURAL => 'Structural',
            self::HIGH_RISK => 'High-Risk',
            self::FUNCTIONAL => 'Functional',
        };
    }
}
