<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure;

use PhpCoupling\Domain\VolatilityProviderInterface;

class GitVolatilityProvider implements VolatilityProviderInterface
{
    private string $baseDir;
    private float $highVolatilityThreshold = 10.0; // Weighted commits
    /** @var array<string, float> */
    private array $cache = [];

    public function __construct(string $baseDir)
    {
        $this->baseDir = $baseDir;
    }

    public function getVolatility(string $filePath): float
    {
        if (isset($this->cache[$filePath])) {
            return $this->cache[$filePath];
        }

        if (!file_exists($filePath)) {
            return 0.0;
        }

        $command = sprintf(
            'git -C %s log --pretty=format:%%at -- %s 2>&1',
            escapeshellarg($this->baseDir),
            escapeshellarg($filePath)
        );

        $output = shell_exec($command);
        if (!$output) {
            return 0.0;
        }

        $timestamps = explode("\n", trim($output));
        $now = time();
        $totalWeight = 0.0;

        foreach ($timestamps as $timestamp) {
            $daysSince = ($now - (int)$timestamp) / (24 * 3600);
            
            // Formula: Weight = 1 / (1 + (DaysSinceCommit / 90)^2)
            // Weight is ~1.0 for recent, 0.5 for 90 days ago, ~0.2 for 180 days ago.
            $weight = 1.0 / (1.0 + pow($daysSince / 90.0, 2));
            $totalWeight += $weight;
        }

        // Normalize: 1.0 if total weighted commits >= threshold
        $result = min(1.0, $totalWeight / $this->highVolatilityThreshold);
        $this->cache[$filePath] = $result;

        return $result;
    }
}
