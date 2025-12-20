<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use PhpCoupling\Application\Collector\ClassMapCollector;
use PhpCoupling\Application\Collector\DependencyCollector;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\RepositoryInterface;
use PhpCoupling\Infrastructure\PhpParserAdapter;
use PhpCoupling\Infrastructure\PhpParserTraverser;
use PhpCoupling\Infrastructure\PhpParser\PhpParserVisitorFactory;
use PhpParser\ParserFactory;
use PhpParser\NodeTraverser;

/**
 * A worker that receives file paths via STDIN (one per line)
 * and outputs results via STDOUT as JSON Lines.
 */

// Sink repository that just prints to STDOUT
class StreamRepository implements RepositoryInterface
{
    public function saveClass(ClassInfo $class): void
    {
        echo json_encode(['type' => 'class', 'data' => $class]) . "\n";
    }

    public function saveDependency(Dependency $dependency): void
    {
        echo json_encode(['type' => 'dependency', 'data' => $dependency]) . "\n";
    }

    public function getClassMap(): array { return []; }
    public function getDependencies(): array { return []; }
    public function clear(): void {}
}

// Minimal FileSystem for the worker (just returns the file itself)
class SingleFileSystem implements \PhpCoupling\Domain\FileSystemInterface
{
    public function findPhpFiles(string $directory): array
    {
        return [$directory];
    }
}

$parserFactory = new ParserFactory();
$parser = new PhpParserAdapter($parserFactory->createForNewestSupportedVersion());
$traverser = new PhpParserTraverser(new NodeTraverser());
$factory = new DomainFactory();
$repo = new StreamRepository();
$fileSystem = new SingleFileSystem();
$visitorFactory = new PhpParserVisitorFactory($factory, $repo);

$classCollector = new ClassMapCollector($parser, $fileSystem, $traverser, $visitorFactory);
$depCollector = new DependencyCollector($parser, $fileSystem, $traverser, $visitorFactory);

// Read file paths from STDIN
while ($filePath = fgets(STDIN)) {
    $filePath = trim($filePath);
    if ($filePath === '') continue;

    if (!file_exists($filePath)) {
        continue;
    }

    // Process both class map and dependencies in one pass to save IO/Parse time
    $classCollector->collect($filePath);
    $depCollector->collect($filePath);
}
