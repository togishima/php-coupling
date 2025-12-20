<?php

declare(strict_types=1);

namespace PhpCoupling\Presentation\Cli;

use PhpCoupling\Domain\CouplingLevel;

class ConsoleReporter
{
    private const RED = "\033[0;31m";
    private const YELLOW = "\033[0;33m";
    private const RESET = "\033[0m";

    public function printHeader(): void
    {
        printf(
            "%-50s %-50s %-10s %-5s %-5s %-5s %-6s %-9s\n",
            "Source", "Target", "Type", "Dst", "Str", "Vol", "Score", "Grade"
        );
        echo str_repeat("-", 149) . "\n";
    }

    public function printRow(array $res, float $volatility, float $balanceScore): void
    {
        $grade = CouplingLevel::getGrade($balanceScore);
        
        $output = sprintf(
            "%-50s %-50s %-10s %5.2f %5.2f %5.2f %6.2f %-9s",
            substr($res['source'], -50),
            substr($res['target'], -50),
            $res['type'],
            $res['distance'],
            $res['strength'],
            $volatility,
            $balanceScore,
            $grade
        );

        if ($balanceScore < 0.4) {
            echo self::RED . $output . " [CRITICAL]" . self::RESET . "\n";
        } elseif ($balanceScore < 0.6) {
            echo self::YELLOW . $output . " [WARNING]" . self::RESET . "\n";
        } else {
            echo $output . "\n";
        }
    }

    public function printSummary(int $count, float $totalBalance, int $significantIssues): void
    {
        echo "\nAnalysis Complete.\n";
        if ($count > 0) {
            $avgBalance = $totalBalance / $count;
            printf("Average Balance Score: %.2f (%s)\n", $avgBalance, CouplingLevel::getGrade($avgBalance));
        } else {
            echo "No significant coupling issues found.\n";
        }
        echo "Found $significantIssues significant issues.\n";
    }

    public function printMetrics(float $duration, float $peakMemory): void
    {
        echo "\nPerformance Metrics:\n";
        printf("Duration: %.2f seconds\n", $duration);
        printf("Peak Memory: %.2f MB\n", $peakMemory);
    }
}
