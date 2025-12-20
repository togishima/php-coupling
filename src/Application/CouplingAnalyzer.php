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
     * @return array<int, array<string, mixed>>
     */
    public function analyze(): array
    {
        $results = [];
        $classMap = $this->repository->getClassMap();
        $dependencies = $this->repository->getDependencies();

        foreach ($dependencies as $dependency) {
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
            
            // Volatility
            $volatility = $this->volatilityProvider->getVolatility($dependency->targetClass);

            // Balance Score (centralized calculation)
            $balanceScore = $this->scorer->calculateBalanceScore($strength, $distance, $volatility);

            $results[] = [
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

        return $results;
    }
}
