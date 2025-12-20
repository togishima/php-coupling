<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

interface VolatilityProviderInterface
{
    /**
     * @param string $filePath
     * @return float Normalized volatility score (0.0 - 1.0)
     */
    public function getVolatility(string $filePath): float;
}
