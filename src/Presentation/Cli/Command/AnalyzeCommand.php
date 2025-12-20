<?php

declare(strict_types=1);

namespace PhpCoupling\Presentation\Cli\Command;

use PhpCoupling\Application\CouplingAnalyzer;
use PhpCoupling\Application\ParallelOrchestrator;
use PhpCoupling\Domain\CouplingConfig;
use PhpCoupling\Domain\CouplingLevel;
use PhpCoupling\Domain\CouplingScorer;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Infrastructure\GitVolatilityProvider;
use PhpCoupling\Infrastructure\RecursiveFileSystem;
use PhpCoupling\Infrastructure\SqliteRepository;
use PhpCoupling\Presentation\Cli\ConsoleReporter;
use PhpCoupling\Presentation\Markdown\MarkdownReporter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class AnalyzeCommand extends Command
{
    protected static $defaultName = 'analyze';

    protected function configure(): void
    {
        $this
            ->setName('analyze')
            ->setDescription('Analyze architecture coupling and balance')
            ->addArgument('path', InputArgument::OPTIONAL, 'Path to the source directory', 'src')
            ->addOption('disk', 'd', InputOption::VALUE_NONE, 'Use SQLite Disk Repository (persistent)')
            ->addOption('short', 's', InputOption::VALUE_NONE, 'Use intelligent namespace abbreviation')
            ->addOption('format', 'f', InputOption::VALUE_REQUIRED, 'Output format (console, markdown)', 'console')
            ->addOption('workers', 'w', InputOption::VALUE_REQUIRED, 'Number of parallel worker processes', '4')
            ->addOption('threshold', 't', InputOption::VALUE_REQUIRED, 'Minimum required Overall Balance Score (0.0-1.0)')
            ->addOption('fail-on-critical', null, InputOption::VALUE_NONE, 'Fail if any critical issues (D/F) are found');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $startTime = microtime(true);
        $io = new SymfonyStyle($input, $output);

        $pathArg = $input->getArgument('path');
        $targetDir = realpath($pathArg);

        if (!$targetDir || !is_dir($targetDir)) {
            $io->error("Directory not found: $pathArg");
            return Command::FAILURE;
        }

        $useDisk = $input->getOption('disk');
        $shorten = $input->getOption('short');
        $format = $input->getOption('format');
        $workerCount = (int)$input->getOption('workers');
        $threshold = $input->getOption('threshold') !== null ? (float)$input->getOption('threshold') : null;
        $failOnCritical = $input->getOption('fail-on-critical');

        // Select Reporter
        if ($format === 'markdown') {
            $reporter = new MarkdownReporter($shorten);
        } else {
            $reporter = new ConsoleReporter($shorten);
            $io->title("⚖️ php-coupling: Balanced Architecture Analyzer");
        }

        $factory = new DomainFactory();
        $fileSystem = new RecursiveFileSystem();
        $dbPath = '.php-coupling.db';

        if ($format !== 'markdown') {
            $io->note([
                "Mode: " . ($useDisk ? "SQLite Disk (.php-coupling.db)" : "In-Memory (Fast)"),
                "Target: $targetDir",
                "Workers: $workerCount"
            ]);
        }

        if ($useDisk) {
            $pdo = new \PDO("sqlite:$dbPath");
        } else {
            $pdo = new \PDO('sqlite::memory:');
        }
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $repository = new SqliteRepository($pdo, $factory);

        if ($useDisk) {
            $repository->clear();
        }

        $files = $fileSystem->findPhpFiles($targetDir);
        
        if ($format !== 'markdown') {
            $io->text("🚀 Parsing files...");
        }

        $orchestrator = new ParallelOrchestrator($factory, $workerCount);
        $orchestrator->run($files, $repository);

        if ($format !== 'markdown') {
            $io->text("🔍 Calculating scores & volatility...");
        }

        $volatilityProvider = new GitVolatilityProvider(dirname($targetDir));
        $config = new CouplingConfig();
        $scorer = new CouplingScorer($config);
        $analyzer = new CouplingAnalyzer($repository, $scorer, $volatilityProvider);
        $analysisResults = $analyzer->analyze();

        $reporter->printHeader();

        $totalBalance = 0;
        $count = 0;
        $criticalIssues = 0;
        $warningIssues = 0;
        $gradeCounts = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];

        $groupedResults = [];
        foreach ($analysisResults as $res) {
            if (!$res['isDisturbing']) continue;

            $parts = explode('\\', $res['source']);
            $component = (count($parts) >= 2) ? $parts[1] : 'Root';
            $groupedResults[$component][] = $res;
        }

        ksort($groupedResults);

        foreach ($groupedResults as $component => $results) {
            $reporter->printGroupHeader($component);
            foreach ($results as $res) {
                $totalBalance += $res['balanceScore'];
                $count++;
                
                $grade = $res['grade'];
                $gradeCounts[$grade] = ($gradeCounts[$grade] ?? 0) + 1;
                
                if (in_array($grade, ['D', 'F'])) {
                    $criticalIssues++;
                } elseif ($grade === 'C') {
                    $warningIssues++;
                }
                
                $reporter->printRow($res);
            }
        }

        $avgBalance = $count > 0 ? $totalBalance / $count : 0.0;
        $avgGrade = CouplingLevel::getGrade($avgBalance);
        $reporter->printSummary($count, $totalBalance, $criticalIssues, $warningIssues, $avgGrade, $gradeCounts);

        $endTime = microtime(true);
        $reporter->printMetrics($endTime - $startTime, memory_get_peak_usage(true) / 1024 / 1024);

        if (file_exists($dbPath)) {
            unlink($dbPath);
        }

        // --- Quality Gate Checks ---
        $failed = false;
        $failureReasons = [];

        if ($threshold !== null && $avgBalance < $threshold) {
            $failed = true;
            $failureReasons[] = sprintf("Average Balance Score (%.2f) is below threshold (%.2f)", $avgBalance, $threshold);
        }

        if ($failOnCritical && $criticalIssues > 0) {
            $failed = true;
            $failureReasons[] = sprintf("Found %d Critical Issues (Grade D/F)", $criticalIssues);
        }

        if ($failed) {
            if ($format !== 'markdown') {
                $io->caution("STATUS: FAILED");
                foreach ($failureReasons as $reason) {
                    $io->text(" - $reason");
                }
            } else {
                echo "\n> [!CAUTION]\n";
                echo "> **STATUS: FAILED**\n";
                foreach ($failureReasons as $reason) {
                    echo "> - $reason\n";
                }
            }
            return Command::FAILURE;
        }

        if ($format !== 'markdown' && ($threshold !== null || $failOnCritical)) {
            $io->success("STATUS: SUCCESS");
        }

        return Command::SUCCESS;
    }
}
