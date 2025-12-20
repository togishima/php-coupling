<?php

declare(strict_types=1);

namespace PhpCoupling\Presentation\Cli;

use PhpCoupling\Domain\CouplingLevel;
use PhpCoupling\Presentation\ReporterInterface;

class ConsoleReporter implements ReporterInterface
{
    private const RED = "\e[31m";
    private const GREEN = "\e[32m";
    private const YELLOW = "\e[33m";
    private const MAGENTA = "\e[35m";
    private const CYAN = "\e[36m";
    private const BOLD = "\e[1m";
    private const RESET = "\e[0m";

    private bool $shorten;

    public function __construct(bool $shorten = false)
    {
        $this->shorten = $shorten;
    }

    public function printHeader(): void
    {
        echo "\n" . self::BOLD . self::CYAN . str_repeat("━", 155) . self::RESET . "\n";
        printf(
            self::BOLD . self::CYAN . "  %-55s %-50s %-12s %-6s %-6s %-6s %-8s %-9s" . self::RESET . "\n",
            "Source Class", "Target Class", "Type", "Dist", "Str", "Vol", "Score", "Grade"
        );
        echo self::CYAN . str_repeat("━", 155) . self::RESET . "\n";
    }

    public function printGroupHeader(string $groupName): void
    {
        echo "\n " . self::BOLD . self::MAGENTA . "📦 Component: $groupName" . self::RESET . "\n";
        echo " " . self::MAGENTA . str_repeat("╌", 40) . self::RESET . "\n";
    }

    /**
     * @param array<string, mixed> $res
     */
    public function printRow(array $res): void
    {
        $balanceScore = $res['balanceScore'];
        $grade = $res['grade'];
        
        $color = $this->getGradeColor($grade);
        $statusIcon = $this->getStatusIcon($balanceScore);

        $source = $this->formatClassName($res['source'], 55);
        $target = $this->formatClassName($res['target'], 50);

        printf(
            "  %-55s %-50s %-12s %6.2f %6.2f %6.2f %s%8.2f%s %s%-9s%s %s\n",
            $source,
            $target,
            $res['type'],
            $res['distance'],
            $res['strength'],
            $res['volatility'],
            $color, $balanceScore, self::RESET,
            self::BOLD . $color, $grade, self::RESET,
            $statusIcon
        );
    }

    private function getStatusIcon(float $score): string
    {
        if ($score >= 0.8) return self::GREEN . "✓" . self::RESET;
        if ($score >= 0.6) return self::CYAN . "ℹ" . self::RESET;
        if ($score >= 0.4) return self::YELLOW . "⚠" . self::RESET;
        return self::RED . "✘" . self::RESET;
    }

    private function getGradeColor(string $grade): string
    {
        switch ($grade) {
            case 'A': return self::GREEN;
            case 'B': return self::CYAN;
            case 'C': return self::YELLOW;
            case 'D': return self::RED;
            case 'F': return self::RED . self::BOLD;
            default: return self::RESET;
        }
    }

    private function formatClassName(string $name, int $maxLength): string
    {
        if (!$this->shorten) {
            if (strlen($name) > $maxLength) {
                return '...' . substr($name, -($maxLength - 3));
            }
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

        $result = implode('\\', $abbreviatedParts) . '\\' . $className;

        if (strlen($result) > $maxLength) {
            return '...' . substr($result, -($maxLength - 3));
        }

        return $result;
    }

    /**
     * @param array<string, int> $gradeDistribution
     */
    public function printSummary(int $count, float $totalBalance, int $criticalIssues, int $warningIssues, string $avgGrade, array $gradeDistribution): void
    {
        $avgBalance = $count > 0 ? $totalBalance / $count : 0.0;
        $color = $this->getGradeColor($avgGrade);
        
        echo "\n" . self::BOLD . self::CYAN . "📊 Architecture Health Dashboard" . self::RESET . "\n";
        echo self::CYAN . str_repeat("━", 75) . self::RESET . "\n";
        
        printf("  %-30s : %d\n", "Dependencies Analyzed", $count);
        printf("  %-30s : %s%d %s%s\n", "Critical Issues (D/F)", self::RED, $criticalIssues, $criticalIssues > 0 ? "✘" : "✓", self::RESET);
        printf("  %-30s : %s%d %s%s\n", "Architecture Warnings (C)", self::YELLOW, $warningIssues, $warningIssues > 0 ? "⚠" : "✓", self::RESET);
        
        echo "  " . str_repeat("╌", 40) . "\n";
        
        // Grade Distribution Row
        echo "  " . self::BOLD . "Grade Distribution:" . self::RESET . "  ";
        foreach (['A', 'B', 'C', 'D', 'F'] as $g) {
            $gCount = $gradeDistribution[$g] ?? 0;
            $gColor = $this->getGradeColor($g);
            printf("%s %-2s: %-3d %s ", $gColor, $g, $gCount, self::RESET);
        }
        echo "\n  " . str_repeat("╌", 40) . "\n";

        $barWidth = 40;
        $filled = (int)($avgBalance * $barWidth);
        $bar = self::GREEN . str_repeat("█", $filled) . self::RESET . str_repeat("░", $barWidth - $filled);
        
        printf("  %-30s : %s [%.2f]\n", "Overall Balance Score", $bar, $avgBalance);
        printf("  %-30s : %s%s%s\n", "Project Grade", self::BOLD . $color, $avgGrade, self::RESET);
        
        echo self::CYAN . str_repeat("━", 75) . self::RESET . "\n";
    }

    public function printMetrics(float $duration, float $peakMemory): void
    {
        echo "\n " . self::BOLD . "⚡ Performance" . self::RESET . "\n";
        printf("  ⏱  Duration    : %s%.2f seconds%s\n", self::YELLOW, $duration, self::RESET);
        printf("  💾 Peak Memory : %s%.2f MB%s\n", self::YELLOW, $peakMemory, self::RESET);
        echo "\n";
    }
}
