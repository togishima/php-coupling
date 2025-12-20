<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

interface ScorerInterface
{
    public function calculateStrength(Dependency $dependency, ?ClassInfo $targetInfo): float;

    public function calculateDistance(string $classA, string $classB, bool $isExternal = false): float;

    public function calculateAlignment(float $strength, float $distance): float;

    public function calculateBalanceScore(float $strength, float $distance, float $volatility): float;
    public function getGrade(float $score): string;
}
