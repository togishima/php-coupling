<?php

declare(strict_types=1);

namespace PhpCoupling\Presentation;

interface ReporterInterface
{
    public function printHeader(): void;
    public function printGroupHeader(string $groupName): void;
    public function printRow(array $res): void;
    public function printSummary(int $count, float $totalBalance, int $criticalIssues, int $warningIssues, string $avgGrade, array $gradeDistribution): void;
    public function printMetrics(float $duration, float $peakMemory): void;
}
