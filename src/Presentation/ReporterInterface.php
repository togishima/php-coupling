<?php

declare(strict_types=1);

namespace PhpCoupling\Presentation;

interface ReporterInterface
{
    public function printHeader(): void;
    public function printGroupHeader(string $component): void;

    /**
     * @param array<string, mixed> $res
     */
    public function printRow(array $res): void;

    /**
     * @param array<string, int> $gradeDistribution
     */
    public function printSummary(int $count, float $totalBalance, int $criticalIssues, int $warningIssues, string $avgGrade, array $gradeDistribution): void;
    public function printMetrics(float $duration, float $peakMemory): void;
}
