<?php

declare(strict_types=1);

namespace PhpCoupling\Presentation\Cli\Command;

use PhpCoupling\Application\Collector\ClassMapCollector;
use PhpCoupling\Application\Collector\DependencyCollector;
use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Domain\FileSystemInterface;
use PhpCoupling\Domain\RepositoryInterface;
use PhpCoupling\Infrastructure\PhpParser\PhpParserVisitorFactory;
use PhpCoupling\Infrastructure\PhpParserAdapter;
use PhpCoupling\Infrastructure\PhpParserTraverser;
use PhpParser\NodeTraverser;
use PhpParser\ParserFactory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'worker')]
class WorkerCommand extends Command
{
    protected static string $defaultName = 'worker';

    protected function configure(): void
    {
        $this->setName('worker')
             ->setDescription('Internal worker process for parallel analysis')
             ->setHidden(true); // Don't show in list
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Suppress Symfony output decorations, we need pure JSON lines
        $output->setVerbosity(OutputInterface::VERBOSITY_QUIET);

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
        // We use raw PHP STDIN here because Symfony Input doesn't abstract streaming stdin easily
        $stdin = fopen('php://stdin', 'r');
        if ($stdin === false) {
             return Command::FAILURE;
        }

        while ($filePath = fgets($stdin)) {
            $filePath = trim($filePath);
            if ($filePath === '') continue;

            if (!file_exists($filePath)) {
                continue;
            }

            try {
                $classCollector->collect($filePath);
                $depCollector->collect($filePath);
            } catch (\Throwable $e) {
                // Ignore parsing errors to keep worker alive, or log to stderr?
                fwrite(STDERR, "Error processing $filePath: " . $e->getMessage() . "\n");
            }
        }
        
        fclose($stdin);

        return Command::SUCCESS;
    }
}

// Helper classes restricted to this file for now (or could be real infrastructure classes)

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

class SingleFileSystem implements FileSystemInterface
{
    public function findPhpFiles(string $directory): array
    {
        return [$directory];
    }
}
