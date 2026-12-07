<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure;

use PhpCoupling\Domain\VolatilityProviderInterface;

class GitVolatilityProvider implements VolatilityProviderInterface
{
    private string $baseDir;
    private float $highVolatilityThreshold = 10.0; // Weighted commits
    /** @var array<string, float>|null Weighted commit count per absolute file path */
    private ?array $weights = null;

    public function __construct(string $baseDir)
    {
        $this->baseDir = $baseDir;
    }

    public function getVolatility(string $filePath): float
    {
        if ($this->weights === null) {
            $this->weights = $this->loadWeights();
        }

        $weight = $this->weights[$filePath] ?? 0.0;

        // Normalize: 1.0 if total weighted commits >= threshold
        return min(1.0, $weight / $this->highVolatilityThreshold);
    }

    /**
     * Sum the recency weight of every commit per file.
     *
     * Formula: Weight = 1 / (1 + (DaysSinceCommit / 90)^2)
     * Weight is ~1.0 for recent, 0.5 for 90 days ago, ~0.2 for 180 days ago.
     *
     * @param string $log Output of `git log --format=@%at --name-only`
     * @return array<string, float> Weighted commit count per path as printed by git
     */
    public static function weightsFromLog(string $log, int $now): array
    {
        $weights = [];
        $weight = 0.0;

        foreach (explode("\n", $log) as $line) {
            if ($line === '') {
                continue;
            }
            if ($line[0] === '@') {
                $daysSince = ($now - (int)substr($line, 1)) / (24 * 3600);
                $weight = 1.0 / (1.0 + pow($daysSince / 90.0, 2));
                continue;
            }
            $weights[$line] = ($weights[$line] ?? 0.0) + $weight;
        }

        return $weights;
    }

    /**
     * Read the history of the whole directory in one pass. Asking git for
     * each file separately takes minutes on a large repository.
     *
     * @return array<string, float>
     */
    private function loadWeights(): array
    {
        $git = 'git -C ' . escapeshellarg($this->baseDir);

        $root = shell_exec($git . ' rev-parse --show-toplevel 2>/dev/null');
        if (!is_string($root) || trim($root) === '') {
            return [];
        }
        $root = trim($root);

        $log = shell_exec($git . ' log --format=@%at --name-only -- . 2>/dev/null');
        if (!is_string($log)) {
            return [];
        }

        $weights = [];
        foreach (self::weightsFromLog($log, time()) as $path => $weight) {
            $weights[$root . '/' . $path] = $weight;
        }

        return $weights;
    }
}
