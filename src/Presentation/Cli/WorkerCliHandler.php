<?php

declare(strict_types=1);

namespace PhpCoupling\Presentation\Cli;

use PhpCoupling\Application\Collector\ClassMapCollector;
use PhpCoupling\Application\Collector\DependencyCollector;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Infrastructure\PhpParser\PhpParserVisitorFactory;
use PhpCoupling\Infrastructure\PhpParserAdapter;
use PhpCoupling\Infrastructure\PhpParserTraverser;
use PhpCoupling\Infrastructure\StreamRepository;
use PhpCoupling\Infrastructure\SingleFileSystem;
use PhpParser\NodeTraverser;
use PhpParser\ParserFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class WorkerCliHandler
{
    public function configure(Command $command): void
    {
        $command
            ->setName('worker')
            ->setDescription('Internal worker process for parallel analysis')
            ->setHidden(true);
    }

    public function handle(InputInterface $input, OutputInterface $output): int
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
