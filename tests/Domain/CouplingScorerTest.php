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
        $this->scorer = new CouplingScorer();
    }

    /**
     * @dataProvider distanceDataProvider
     */
    public function testCalculateDistance(string $classA, string $classB, int $expected): void
    {
        $this->assertEquals($expected, $this->scorer->calculateDistance($classA, $classB));
    }

    public function distanceDataProvider(): array
    {
        return [
            'same class' => ['App\Domain\User', 'App\Domain\User', 0],
            'same namespace' => ['App\Domain\User', 'App\Domain\Post', 2],
            'different namespace depth (depth 3 vs 3)' => ['App\Domain\User', 'App\Infrastructure\DB', 4], 
            'different namespace depth (depth 2 vs 3)' => ['App\User', 'App\Domain\Post', 3],
            'completely different' => ['Foo\Bar', 'Baz\Qux', 4],
            'root namespace' => ['User', 'Post', 2],
        ];
    }

    /**
     * @dataProvider strengthDataProvider
     */
    public function testCalculateStrength(string $type, ?string $targetType, int $expected): void
    {
        $dependency = new Dependency('Source', 'Target', $type, 1);
        $targetInfo = $targetType ? new ClassInfo('Target', 'path/to/target.php', $targetType) : null;

        $this->assertEquals($expected, $this->scorer->calculateStrength($dependency, $targetInfo));
    }

    public function strengthDataProvider(): array
    {
        return [
            'implements interface' => [Dependency::TYPE_IMPLEMENTS, ClassInfo::TYPE_INTERFACE, 1],
            'param type interface' => [Dependency::TYPE_METHOD_PARAM, ClassInfo::TYPE_INTERFACE, 1],
            'use trait' => [Dependency::TYPE_USE_TRAIT, ClassInfo::TYPE_TRAIT, 3],
            'extends abstract' => [Dependency::TYPE_EXTENDS, ClassInfo::TYPE_ABSTRACT, 4],
            'extends concrete' => [Dependency::TYPE_EXTENDS, ClassInfo::TYPE_CLASS, 5],
            'new concrete' => [Dependency::TYPE_NEW, ClassInfo::TYPE_CLASS, 5],
            'static call' => [Dependency::TYPE_STATIC_CALL, ClassInfo::TYPE_CLASS, 5],
            'property concrete class' => [Dependency::TYPE_PROPERTY, ClassInfo::TYPE_CLASS, 2],
            'unknown target is 2 for hints' => [Dependency::TYPE_METHOD_RETURN, null, 2],
        ];
    }
}
