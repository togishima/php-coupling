<?php

declare(strict_types=1);

namespace PhpCoupling\Application;

use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\RepositoryInterface;

class ParallelOrchestrator
{
    private int $workerCount;
    private \PhpCoupling\Domain\DomainFactory $factory;

    public function __construct(\PhpCoupling\Domain\DomainFactory $factory, int $workerCount = 4)
    {
        $this->factory = $factory;
        $this->workerCount = $workerCount;
        // No longer needed: $this->workerScript
    }

    /**
     * @param string[] $files
     */
    public function run(array $files, RepositoryInterface $repository): void
    {
        if ($files === []) {
            return;
        }

        // Clamp worker count to the number of files if small
        $count = min($this->workerCount, count($files));
        $chunkSize = max(1, (int)ceil(count($files) / $this->workerCount));
        $chunks = array_chunk($files, $chunkSize);

        $processes = [];
        $pipes = [];
        $listFiles = [];

        // Determine the command to run the worker
        // If we are running from a PHAR, argv[0] is the PHAR path.
        // If we are running from source, argv[0] is bin/php-coupling.
        $binary = PHP_BINARY;
        $script = $_SERVER['argv'][0] ?? 'bin/php-coupling';
        
        $command = sprintf('%s %s worker', $binary, escapeshellarg($script));

        foreach ($chunks as $i => $chunk) {
            // The file list is handed over as a file, not written into a
            // pipe. A list larger than the pipe buffer would block here while
            // the worker blocks on its own full output pipe, which nobody
            // reads until every worker has been started.
            $listFile = tempnam(sys_get_temp_dir(), 'php-coupling-files');
            if ($listFile === false) {
                throw new \RuntimeException('Could not create a temporary file for the worker file list');
            }
            file_put_contents($listFile, implode("\n", $chunk) . "\n");
            $listFiles[] = $listFile;

            $descriptorspec = [
                0 => ["file", $listFile, "r"], // STDIN
                1 => ["pipe", "w"], // STDOUT
                2 => ["pipe", "w"]  // STDERR
            ];

            $process = proc_open($command, $descriptorspec, $processPipes);

            if (is_resource($process)) {
                stream_set_blocking($processPipes[1], false);
                stream_set_blocking($processPipes[2], false);

                $processes[$i] = $process;
                $pipes[$i] = [
                    'stdout' => $processPipes[1],
                    'stderr' => $processPipes[2],
                    'out_buffer' => ''
                ];
            }
        }

        // Read results back
        while ($processes !== []) {
            $read = array_column($pipes, 'stdout');
            $write = null;
            $except = null;

            if (stream_select($read, $write, $except, 1) > 0) {
                foreach ($read as $stream) {
                    $index = array_search($stream, array_column($pipes, 'stdout'));
                    if ($index === false) continue;

                    $realIndex = array_keys($pipes)[$index];
                    $data = fread($stream, 8192);
                    
                    if ($data === false || ($data === '' && feof($stream))) {
                        // Worker finished
                        proc_close($processes[$realIndex]);
                        unset($processes[$realIndex]);
                        unset($pipes[$realIndex]);
                        continue;
                    }

                    $pipes[$realIndex]['out_buffer'] .= $data;
                    $this->processBuffer($pipes[$realIndex]['out_buffer'], $repository);
                }
            }

            // Check if any process has exited but we missed it in stream_select
            foreach ($processes as $i => $process) {
                $status = proc_get_status($process);
                if (!$status['running']) {
                    // Final read
                    if (isset($pipes[$i]['stdout']) && is_resource($pipes[$i]['stdout'])) {
                        $data = stream_get_contents($pipes[$i]['stdout']);
                        $pipes[$i]['out_buffer'] .= $data;
                        $this->processBuffer($pipes[$i]['out_buffer'], $repository, true);
                    }

                    proc_close($process);
                    unset($processes[$i]);
                    unset($pipes[$i]);
                }
            }
        }

        foreach ($listFiles as $listFile) {
            @unlink($listFile);
        }
    }

    private function processBuffer(string &$buffer, RepositoryInterface $repository, bool $force = false): void
    {
        $lines = explode("\n", $buffer);
        if (!$force) {
            $buffer = array_pop($lines); // Save partial line
        } else {
            $buffer = '';
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;

            $payload = json_decode($line, true);
            if ($payload && isset($payload['type'], $payload['data'])) {
                if ($payload['type'] === 'class') {
                    $d = $payload['data'];
                    $repository->saveClass($this->factory->createClassInfo($d['name'], $d['filePath'], $d['type']));
                } elseif ($payload['type'] === 'dependency') {
                    $d = $payload['data'];
                    $repository->saveDependency($this->factory->createDependency($d['sourceClass'], $d['targetClass'], $d['type'], (int)$d['line']));
                }
            }
        }
    }
}
