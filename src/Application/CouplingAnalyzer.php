<?php

declare(strict_types=1);

namespace PhpCoupling\Application;

use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\ScorerInterface;
use PhpCoupling\Domain\RepositoryInterface;
use PhpCoupling\Domain\VolatilityProviderInterface;

class CouplingAnalyzer
{
    private RepositoryInterface $repository;
    private ScorerInterface $scorer;
    private VolatilityProviderInterface $volatilityProvider;

    public function __construct(
        RepositoryInterface $repository, 
        ScorerInterface $scorer,
        VolatilityProviderInterface $volatilityProvider
    ) {
        $this->repository = $repository;
        $this->scorer = $scorer;
        $this->volatilityProvider = $volatilityProvider;
    }

    /**
     * Score dependencies one at a time, yielding each result row as soon as
     * it is computed. Neither the full dependency list nor the full result
     * list is ever materialized by this method.
     *
     * @return \Generator<int, array<string, mixed>>
     */
    public function analyze(): \Generator
    {
        $classMap = $this->repository->getClassMap();

        foreach ($this->repository->iterateDependencies() as $dependency) {
            // Self dependency ignored
            if ($dependency->sourceClass === $dependency->targetClass) {
                continue;
            }

            // Resolve target class info
            $targetInfo = $classMap[$dependency->targetClass] ?? null;

            // Calculate metrics via Scorer
            $isExternal = ($targetInfo === null);
            $strength = $this->scorer->calculateStrength($dependency, $targetInfo);
            $distance = $this->scorer->calculateDistance($dependency->sourceClass, $dependency->targetClass, $isExternal);
            
            // Volatility of the file that declares the target. A class outside
            // the analyzed tree has no file here, so its history is unknown.
            $volatility = $targetInfo === null
                ? 0.0
                : $this->volatilityProvider->getVolatility($targetInfo->filePath);

            // Balance Score (centralized calculation)
            $balanceScore = $this->scorer->calculateBalanceScore($strength, $distance, $volatility);

            yield [
                'source' => $dependency->sourceClass,
                'target' => $dependency->targetClass,
                'type' => $dependency->type,
                'line' => $dependency->line,
                'distance' => $distance,
                'strength' => $strength,
                'volatility' => $volatility,
                'balanceScore' => $balanceScore,
                'grade' => $this->scorer->getGrade($balanceScore),
                'isDisturbing' => ($strength >= \PhpCoupling\Domain\CouplingLevel::FUNCTIONAL && $distance >= 0.5),
            ];
        }
    }
}
