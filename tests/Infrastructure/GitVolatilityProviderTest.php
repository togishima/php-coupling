<?php

declare(strict_types=1);

namespace PhpCoupling\Tests\Infrastructure;

use PhpCoupling\Infrastructure\GitVolatilityProvider;
use PHPUnit\Framework\TestCase;

class GitVolatilityProviderTest extends TestCase
{
    private const DAY = 86400;

    public function testWeightsSumPerFileAndDecayWithAge(): void
    {
        $now = 1_800_000_000;
        $log = implode("\n", [
            '@' . $now,
            '',
            'src/A.php',
            'src/B.php',
            '@' . ($now - 90 * self::DAY),
            '',
            'src/A.php',
        ]);

        $weights = GitVolatilityProvider::weightsFromLog($log, $now);

        // A commit made now weighs 1.0, one made 90 days ago weighs 0.5.
        $this->assertEqualsWithDelta(1.5, $weights['src/A.php'], 0.0001);
        $this->assertEqualsWithDelta(1.0, $weights['src/B.php'], 0.0001);
    }

    public function testEmptyLogHasNoWeights(): void
    {
        $this->assertSame([], GitVolatilityProvider::weightsFromLog('', 1_800_000_000));
    }

    public function testVolatilityIsReadFromTheRepositoryHistory(): void
    {
        $repo = sys_get_temp_dir() . '/php-coupling-test-' . bin2hex(random_bytes(4));
        mkdir($repo . '/src', 0777, true);
        $git = 'git -C ' . escapeshellarg($repo) . ' -c user.name=t -c user.email=t@example.com ';
        try {
            file_put_contents($repo . '/src/Touched.php', "<?php\n");
            file_put_contents($repo . '/src/Untracked.php', "<?php\n");
            exec('git -C ' . escapeshellarg($repo) . ' init -q');
            exec($git . 'add src/Touched.php');
            exec($git . 'commit -q -m first');

            $provider = new GitVolatilityProvider($repo . '/src');

            // One fresh commit out of the 10 weighted commits that count as fully volatile.
            $this->assertEqualsWithDelta(0.1, $provider->getVolatility(realpath($repo) . '/src/Touched.php'), 0.001);
            $this->assertSame(0.0, $provider->getVolatility(realpath($repo) . '/src/Untracked.php'));
        } finally {
            exec('rm -rf ' . escapeshellarg($repo));
        }
    }

    public function testDirectoryOutsideAGitRepositoryHasNoVolatility(): void
    {
        $dir = sys_get_temp_dir() . '/php-coupling-test-' . bin2hex(random_bytes(4));
        mkdir($dir);
        try {
            file_put_contents($dir . '/A.php', "<?php\n");
            $provider = new GitVolatilityProvider($dir);

            $this->assertSame(0.0, $provider->getVolatility($dir . '/A.php'));
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
