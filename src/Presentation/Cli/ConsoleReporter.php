<?php

declare(strict_types=1);

namespace PhpCoupling\Presentation\Cli;

use PhpCoupling\Domain\CouplingLevel;

class ConsoleReporter
{
    private const RED = "\033[0;31m";
    private const YELLOW = "\033[0;33m";
    private const RESET = "\033[0m";

    private bool $shorten;

    public function __construct(bool $shorten = false)
    {
        $this->shorten = $shorten;
    }

    public function printHeader(): void
    {
        printf(
            "%-50s %-50s %-10s %-5s %-5s %-5s %-6s %-9s\n",
            "Source", "Target", "Type", "Dst", "Str", "Vol", "Score", "Grade"
        );
        echo str_repeat("-", 149) . "\n";
    }

    public function printGroupHeader(string $groupName): void
    {
        echo "\n" . self::YELLOW . "=== Component: $groupName ===" . self::RESET . "\n";
    }

    public function printRow(array $res): void
    {
        $balanceScore = $res['balanceScore'];
        $grade = $res['grade'];
        
        $output = sprintf(
            "%-50s %-50s %-10s %5.2f %5.2f %5.2f %6.2f %-9s",
            $this->formatClassName($res['source'], 50),
            $this->formatClassName($res['target'], 50),
            $res['type'],
            $res['distance'],
            $res['strength'],
            $res['volatility'],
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

    private function formatClassName(string $name, int $maxLength): string
    {
        // Default to FQDN if shortening is not requested
        if (!$this->shorten) {
            return $name;
        }

        if (strlen($name) <= $maxLength) {
            return $name;
        }

        $parts = explode('\\', $name);
        $className = array_pop($parts);
        
        // Abbreviate namespaces: PhpCoupling\Infrastructure -> P\I
        $abbreviatedParts = array_map(function($part) {
            return $part !== '' ? $part[0] : '';
        }, $parts);

        $result = implode('\\', $abbreviatedParts) . '\\' . $className;

        if (strlen($result) > $maxLength) {
            return '...' . substr($result, -($maxLength - 3));
        }

        return $result;
    }

    public function printSummary(int $count, float $totalBalance, int $significantIssues, string $avgGrade): void
    {
        echo "\nAnalysis Complete.\n";
        if ($count > 0) {
            $avgBalance = $totalBalance / $count;
            printf("Average Balance Score: %.2f (%s)\n", $avgBalance, $avgGrade);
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
