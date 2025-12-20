<?php

declare(strict_types=1);

namespace PhpCoupling\Presentation\Cli;

use PhpCoupling\Application\AnalysisRequest;
use PhpCoupling\Application\AnalysisService;
use PhpCoupling\Presentation\ReporterFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class AnalyzeCliHandler
{
    private AnalysisService $service;
    private ReporterFactory $reporterFactory;

    public function __construct(AnalysisService $service, ReporterFactory $reporterFactory)
    {
        $this->service = $service;
        $this->reporterFactory = $reporterFactory;
    }

    public function configure(Command $command): void
    {
        $command
            ->setName('analyze')
            ->setDescription('Analyze architecture coupling and balance')
            ->addArgument('path', InputArgument::OPTIONAL, 'Path to the source directory', 'src')
            ->addOption('disk', 'd', InputOption::VALUE_NONE, 'Use SQLite Disk Repository (persistent)')
            ->addOption('short', 's', InputOption::VALUE_NONE, 'Use intelligent namespace abbreviation')
            ->addOption('format', 'f', InputOption::VALUE_REQUIRED, 'Output format (console, markdown)', 'console')
            ->addOption('workers', 'w', InputOption::VALUE_REQUIRED, 'Number of parallel worker processes', '4')
            ->addOption('threshold', 't', InputOption::VALUE_REQUIRED, 'Minimum required Overall Balance Score (0.0-1.0)')
            ->addOption('fail-on-critical', null, InputOption::VALUE_NONE, 'Fail if any critical issues (D/F) are found')
            ->addOption('show', 'S', InputOption::VALUE_REQUIRED, 'Filter output issues (all, warning, critical)', 'warning');
    }

    public function handle(InputInterface $input, OutputInterface $output): int
    {
        $startTime = microtime(true);
        $io = new SymfonyStyle($input, $output);

        $pathArg = $input->getArgument('path');
        $targetDir = realpath($pathArg);

        if (!$targetDir || !is_dir($targetDir)) {
            $io->error("Directory not found: $pathArg");
            return Command::FAILURE;
        }

        $format = $input->getOption('format');
        $shorten = $input->getOption('short');
        $showFilter = $input->getOption('show');

        $request = new AnalysisRequest(
            $targetDir,
            (bool)$input->getOption('disk'),
            (int)$input->getOption('workers'),
            $input->getOption('threshold') !== null ? (float)$input->getOption('threshold') : null,
            (bool)$input->getOption('fail-on-critical')
        );

        $reporter = $this->reporterFactory->create($format, $shorten);

        if ($format !== 'markdown') {
            $io->title("⚖️ php-coupling: Balanced Architecture Analyzer");
            $io->note([
                "Mode: " . ($request->useDisk ? "SQLite Disk" : "In-Memory"),
                "Target: " . $request->targetDir,
                "Workers: " . $request->workerCount,
                "Show: " . ucfirst($showFilter)
            ]);
            $io->text("🚀 Analyzing...");
        }

        $response = $this->service->performAnalysis($request);
        $results = $response['results'];
        $summary = $response['summary'];

        $reporter->printHeader();

        $groupedResults = [];
        $filterGrades = match ($showFilter) {
            'critical' => ['D', 'F'],
            'warning' => ['C', 'D', 'F'],
            default => ['A', 'B', 'C', 'D', 'F'], // 'all'
        };

        foreach ($results as $res) {
            if (!in_array($res['grade'], $filterGrades, true)) {
                continue;
            }
            $parts = explode('\\', $res['source']);
            $component = (count($parts) >= 2) ? $parts[1] : 'Root';
            $groupedResults[$component][] = $res;
        }
        ksort($groupedResults);

        foreach ($groupedResults as $component => $compResults) {
            $reporter->printGroupHeader($component);
            foreach ($compResults as $res) {
                $reporter->printRow($res);
            }
        }

        $reporter->printSummary(
            $summary['count'],
            $summary['totalBalance'],
            $summary['criticalIssues'],
            $summary['warningIssues'],
            $summary['avgGrade'],
            $summary['gradeDistribution']
        );

        $endTime = microtime(true);
        $reporter->printMetrics($endTime - $startTime, memory_get_peak_usage(true) / 1024 / 1024);

        if ($this->shouldFail($request, $summary)) {
            $this->printFailure($io, $format, $request, $summary);
            return Command::FAILURE;
        }

        if ($format !== 'markdown' && ($request->threshold !== null || $request->failOnCritical)) {
            $io->success("STATUS: SUCCESS");
        }

        return Command::SUCCESS;
    }

    /**
     * @param array<string, mixed> $summary
     */
    private function shouldFail(AnalysisRequest $request, array $summary): bool
    {
        if ($request->threshold !== null && $summary['avgBalance'] < $request->threshold) {
            return true;
        }
        if ($request->failOnCritical && $summary['criticalIssues'] > 0) {
            return true;
        }
        return false;
    }

    /**
     * @param array<string, mixed> $summary
     */
    private function printFailure(SymfonyStyle $io, string $format, AnalysisRequest $request, array $summary): void
    {
        $reasons = [];
        if ($request->threshold !== null && $summary['avgBalance'] < $request->threshold) {
            $reasons[] = sprintf("Average Balance Score (%.2f) below threshold (%.2f)", $summary['avgBalance'], $request->threshold);
        }
        if ($request->failOnCritical && $summary['criticalIssues'] > 0) {
            $reasons[] = sprintf("Found %d Critical Issues", $summary['criticalIssues']);
        }

        if ($format !== 'markdown') {
            $io->caution("STATUS: FAILED");
            foreach ($reasons as $reason) {
                $io->text(" - $reason");
            }
        } else {
            echo "\n> [!CAUTION]\n> **STATUS: FAILED**\n";
            foreach ($reasons as $reason) {
                echo "> - $reason\n";
            }
        }
    }
}
