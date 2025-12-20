<?php

declare(strict_types=1);

namespace PhpCoupling\Presentation\Markdown;

use PhpCoupling\Presentation\ReporterInterface;

class MarkdownReporter implements ReporterInterface
{
    private bool $shorten;

    public function __construct(bool $shorten = false)
    {
        $this->shorten = $shorten;
    }

    public function printHeader(): void
    {
        echo "# Architecture Coupling Report\n\n";
        echo "| Source Class | Target Class | Type | Dist | Str | Vol | Score | Grade |\n";
        echo "| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |\n";
    }

    public function printGroupHeader(string $groupName): void
    {
        echo "### 📦 Component: $groupName\n\n";
    }

    /**
     * @param array<string, mixed> $res
     */
    public function printRow(array $res): void
    {
        $source = $this->formatClassName($res['source'], 55);
        $target = $this->formatClassName($res['target'], 50);
        $statusIcon = $this->getStatusIcon($res['balanceScore']);

        printf(
            "| %s | %s | %s | %.2f | %.2f | %.2f | **%.2f** | %s %s |\n",
            str_replace('\\', '\\\\', $source),
            str_replace('\\', '\\\\', $target),
            $res['type'],
            $res['distance'],
            $res['strength'],
            $res['volatility'],
            $res['balanceScore'],
            $res['grade'],
            $statusIcon
        );
    }

    private function getStatusIcon(float $score): string
    {
        if ($score >= 0.8) return '✅';
        if ($score >= 0.6) return 'ℹ️';
        if ($score >= 0.4) return '⚠️';
        return '❌';
    }

    private function formatClassName(string $name, int $maxLength): string
    {
        if (!$this->shorten) {
            return $name;
        }

        if (strlen($name) <= $maxLength) {
            return $name;
        }

        $parts = explode('\\', $name);
        $className = array_pop($parts);
        
        $abbreviatedParts = array_map(function($part) {
            return $part !== '' ? $part[0] : '';
        }, $parts);

        return implode('\\', $abbreviatedParts) . '\\' . $className;
    }

    /**
     * @param array<string, int> $gradeDistribution
     */
    public function printSummary(int $count, float $totalBalance, int $criticalIssues, int $warningIssues, string $avgGrade, array $gradeDistribution): void
    {
        $avgBalance = $count > 0 ? $totalBalance / $count : 0.0;
        
        echo "\n## 📊 Architecture Health Dashboard\n\n";
        echo "| Metric | Value |\n";
        echo "| :--- | :--- |\n";
        printf("| Dependencies Analyzed | %d |\n", $count);
        printf("| Critical Issues (D/F) | **%d** %s |\n", $criticalIssues, $criticalIssues > 0 ? '❌' : '✅');
        printf("| Architecture Warnings (C) | %d %s |\n", $warningIssues, $warningIssues > 0 ? '⚠️' : '✅');
        printf("| Overall Balance Score | **%.2f** |\n", $avgBalance);
        printf("| Project Grade | **%s** |\n", $avgGrade);
        
        echo "\n### Grade Distribution\n\n";
        echo "| A | B | C | D | F |\n";
        echo "| :---: | :---: | :---: | :---: | :---: |\n";
        printf(
            "| %d | %d | %d | %d | %d |\n",
            $gradeDistribution['A'] ?? 0,
            $gradeDistribution['B'] ?? 0,
            $gradeDistribution['C'] ?? 0,
            $gradeDistribution['D'] ?? 0,
            $gradeDistribution['F'] ?? 0
        );
    }

    public function printMetrics(float $duration, float $peakMemory): void
    {
        echo "\n--- \n";
        echo "### ⚡ Performance\n";
        printf("- **Duration**: %.2f seconds\n", $duration);
        printf("- **Peak Memory**: %.2f MB\n", $peakMemory);
    }
}
