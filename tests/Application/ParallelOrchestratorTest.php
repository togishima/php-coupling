<?php

declare(strict_types=1);

namespace PhpCoupling\Tests\Application;

use PHPUnit\Framework\TestCase;

class ParallelOrchestratorTest extends TestCase
{
    private const FILES = 3000;
    private const TIMEOUT_SECONDS = 60;

    /**
     * With one worker, both the file list sent to the worker and the results
     * it sends back are far larger than an OS pipe buffer (64 KB).
     */
    public function testAnalysisFinishesWhenAWorkerGetsMoreFilesThanAPipeHolds(): void
    {
        $dir = sys_get_temp_dir() . '/php-coupling-many-' . bin2hex(random_bytes(4));
        mkdir($dir);
        try {
            for ($i = 0; $i < self::FILES; $i++) {
                file_put_contents(
                    "$dir/GeneratedClassWithALongEnoughName$i.php",
                    "<?php\nnamespace Generated\\Fixture;\nclass GeneratedClassWithALongEnoughName$i extends \\Vendor\\Library\\Base {}\n"
                );
            }

            $command = sprintf(
                '%s %s %s --workers=1 --format=markdown --show=all',
                escapeshellarg(PHP_BINARY),
                escapeshellarg(dirname(__DIR__, 2) . '/bin/php-coupling'),
                escapeshellarg($dir)
            );
            $output = tempnam(sys_get_temp_dir(), 'php-coupling-out');
            $this->assertIsString($output);
            $process = proc_open($command, [1 => ['file', $output, 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, $dir);
            $this->assertIsResource($process);

            $deadline = time() + self::TIMEOUT_SECONDS;
            do {
                usleep(100_000);
                $status = proc_get_status($process);
            } while ($status['running'] && time() < $deadline);

            if ($status['running']) {
                // Kill the worker first: it is blocked on a pipe and would outlive its parent.
                exec('pkill -P ' . (int)$status['pid']);
                proc_terminate($process, 9);
                $this->fail('the analysis did not finish within ' . self::TIMEOUT_SECONDS . ' seconds');
            }

            $report = (string)file_get_contents($output);
            unlink($output);
            $this->assertSame(self::FILES, substr_count($report, '| extends |'));
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
