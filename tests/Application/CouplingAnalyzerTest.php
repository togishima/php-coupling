<?php

declare(strict_types=1);

namespace PhpCoupling\Tests\Application;

use PhpCoupling\Application\CouplingAnalyzer;
use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\CouplingConfig;
use PhpCoupling\Domain\CouplingScorer;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\VolatilityProviderInterface;
use PhpCoupling\Infrastructure\InMemoryRepository;
use PHPUnit\Framework\TestCase;

class CouplingAnalyzerTest extends TestCase
{
    public function testVolatilityIsLookedUpByTheTargetClassFile(): void
    {
        $repository = new InMemoryRepository();
        $repository->saveClass(new ClassInfo('App\\Billing\\Invoice', '/repo/src/Billing/Invoice.php', ClassInfo::TYPE_CLASS));
        $repository->saveDependency(new Dependency('App\\Order\\Checkout', 'App\\Billing\\Invoice', Dependency::TYPE_NEW, 10));
        $provider = new RecordingVolatilityProvider(['/repo/src/Billing/Invoice.php' => 1.0]);

        $rows = iterator_to_array($this->analyzer($repository, $provider)->analyze(), false);

        $this->assertSame(['/repo/src/Billing/Invoice.php'], $provider->requested);
        $this->assertSame(1.0, $rows[0]['volatility']);
    }

    public function testExternalTargetHasNoVolatility(): void
    {
        $repository = new InMemoryRepository();
        $repository->saveDependency(new Dependency('App\\Order\\Checkout', 'Vendor\\Sdk\\Client', Dependency::TYPE_NEW, 10));
        $provider = new RecordingVolatilityProvider([]);

        $rows = iterator_to_array($this->analyzer($repository, $provider)->analyze(), false);

        $this->assertSame([], $provider->requested, 'a class outside the analyzed tree has no file to look up');
        $this->assertSame(0.0, $rows[0]['volatility']);
    }

    private function analyzer(InMemoryRepository $repository, VolatilityProviderInterface $provider): CouplingAnalyzer
    {
        return new CouplingAnalyzer($repository, new CouplingScorer(new CouplingConfig()), $provider);
    }
}

class RecordingVolatilityProvider implements VolatilityProviderInterface
{
    /** @var string[] */
    public array $requested = [];

    /** @var array<string, float> */
    private array $byFile;

    /**
     * @param array<string, float> $byFile
     */
    public function __construct(array $byFile)
    {
        $this->byFile = $byFile;
    }

    public function getVolatility(string $filePath): float
    {
        $this->requested[] = $filePath;

        return $this->byFile[$filePath] ?? 0.0;
    }
}
