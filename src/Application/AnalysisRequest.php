<?php

declare(strict_types=1);

namespace PhpCoupling\Application;

class AnalysisRequest
{
    public string $targetDir;
    public bool $useDisk;
    public int $workerCount;
    public ?float $threshold;
    public bool $failOnCritical;

    public function __construct(
        string $targetDir,
        bool $useDisk = false,
        int $workerCount = 4,
        ?float $threshold = null,
        bool $failOnCritical = false
    ) {
        $this->targetDir = $targetDir;
        $this->useDisk = $useDisk;
        $this->workerCount = $workerCount;
        $this->threshold = $threshold;
        $this->failOnCritical = $failOnCritical;
    }
}
