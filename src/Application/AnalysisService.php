<?php

declare(strict_types=1);

namespace PhpCoupling\Application;

use PhpCoupling\Domain\CouplingConfig;
use PhpCoupling\Domain\CouplingScorer;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Infrastructure\GitVolatilityProvider;
use PhpCoupling\Infrastructure\RecursiveFileSystem;
use PhpCoupling\Infrastructure\SqliteRepository;

class AnalysisService
{
    private DomainFactory $factory;
    private RecursiveFileSystem $fileSystem;
    private CouplingScorer $scorer;

    public function __construct(
        DomainFactory $factory, 
        RecursiveFileSystem $fileSystem,
        CouplingScorer $scorer
    ) {
        $this->factory = $factory;
        $this->fileSystem = $fileSystem;
        $this->scorer = $scorer;
    }

    /**
     * @return array{results: array<int, array<string, mixed>>, summary: array<string, mixed>}
     */
    public function performAnalysis(AnalysisRequest $request): array
    {
        $dbPath = '.php-coupling.db';
        if ($request->useDisk) {
            $pdo = new \PDO("sqlite:$dbPath");
        } else {
            $pdo = new \PDO('sqlite::memory:');
        }
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $repository = new SqliteRepository($pdo, $this->factory);

        if ($request->useDisk) {
            $repository->clear();
        }

        $files = $this->fileSystem->findPhpFiles($request->targetDir);
        
        $orchestrator = new ParallelOrchestrator($this->factory, $request->workerCount);
        $orchestrator->run($files, $repository);

        $volatilityProvider = new GitVolatilityProvider(dirname($request->targetDir));
        $analyzer = new CouplingAnalyzer($repository, $this->scorer, $volatilityProvider);

        // Calculate summary metrics centrally, consuming the analyzer's
        // result stream once. Only disturbing rows are retained (they are
        // what the presentation layer prints); everything else is folded
        // into the aggregates below and discarded.
        $totalBalance = 0;
        $count = 0;
        $criticalIssues = 0;
        $warningIssues = 0;
        $gradeCounts = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];

        $disturbingResults = [];
        foreach ($analyzer->analyze() as $res) {
            if (!$res['isDisturbing']) continue;

            $totalBalance += $res['balanceScore'];
            $count++;
            
            $grade = $res['grade'];
            $gradeCounts[$grade]++;
            
            if (in_array($grade, ['D', 'F'], true)) {
                $criticalIssues++;
            } elseif ($grade === 'C') {
                $warningIssues++;
            }
            
            $disturbingResults[] = $res;
        }

        $avgBalance = $count > 0 ? $totalBalance / $count : 0.0;

        if (file_exists($dbPath)) {
            unlink($dbPath);
        }

        return [
            'results' => $disturbingResults,
            'summary' => [
                'count' => $count,
                'totalBalance' => $totalBalance,
                'avgBalance' => $avgBalance,
                'avgGrade' => $this->scorer->getGrade($avgBalance),
                'significantCount' => $criticalIssues + $warningIssues,
                'criticalIssues' => $criticalIssues,
                'warningIssues' => $warningIssues,
                'gradeDistribution' => $gradeCounts,
            ]
        ];
    }
}
