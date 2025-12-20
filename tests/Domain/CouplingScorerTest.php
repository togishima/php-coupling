<?php

declare(strict_types=1);

namespace PhpCoupling\Tests\Domain;

use PHPUnit\Framework\TestCase;
use PhpCoupling\Domain\CouplingScorer;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\ClassInfo;

class CouplingScorerTest extends TestCase
{
    private CouplingScorer $scorer;

    protected function setUp(): void
    {
        $config = new \PhpCoupling\Domain\CouplingConfig();
        $this->scorer = new CouplingScorer($config);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('distanceDataProvider')]
    public function testCalculateDistance(string $classA, string $classB, float $expected, bool $isExternal = false): void
    {
        $this->assertEquals($expected, $this->scorer->calculateDistance($classA, $classB, $isExternal));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: float}>
     */
    public static function distanceDataProvider(): array
    {
        return [
            'Same class' => ['App\\Foo', 'App\\Foo', 0.0],
            'Same namespace' => ['App\\Foo', 'App\\Bar', 0.50],
            'Close layers' => ['App\\Service\\AuthService', 'App\\Repository\\UserRepo', 0.50],
            'Far external' => ['App\\MyClass', 'Vendor\\ExternalClass', 1.00, true],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('strengthDataProvider')]
    public function testCalculateStrength(string $type, ?ClassInfo $targetInfo, float $expected): void
    {
        $dependency = new Dependency('Source', 'Target', $type, 1);
        $this->assertEquals($expected, $this->scorer->calculateStrength($dependency, $targetInfo));
    }

    /**
     * @return array<string, array{0: string, 1: ClassInfo|null, 2: float}>
     */
    public static function strengthDataProvider(): array
    {
        $target = new ClassInfo('TargetClass', '/fake/path', 'class');
        return [
            'Interface dependency' => ['implements', $target, 0.0],
            'New dependency' => ['new', $target, 0.5],
            'Extends dependency' => ['extends', $target, 0.5],
            'External (no info)' => ['new', null, 0.5],
        ];
    }

    public function testCalculateBalanceScore(): void
    {
        // Strong (Functional: 0.75) + Close (0.50 normalized) + Low Volatility (0.0)
        // Alignment = 1.0 - |0.75 - (1.0 - 0.5)| = 1.0 - |0.75 - 0.5| = 1.0 - 0.25 = 0.75
        // Volatility Impact = 1.0 - (0.0 * 0.75) = 1.0
        // Score = 0.75 * 1.0 = 0.75
        $this->assertEquals(0.75, $this->scorer->calculateBalanceScore(0.75, 0.50, 0.0));

        // Strong (Intrusive: 1.0) + Far (1.0 normalized) + High Volatility (1.0)
        // Alignment = 1.0 - |1.0 - (1.0 - 1.0)| = 1.0 - |1.0| = 0.0
        // Score = 0.0
        $this->assertEquals(0.0, $this->scorer->calculateBalanceScore(1.0, 1.0, 1.0));
    }
}
