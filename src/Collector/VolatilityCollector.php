<?php

declare(strict_types=1);

namespace PhpCoupling\Collector;

class VolatilityCollector
{
    /**
     * @return array<string, int> Map of file path => commit count
     */
    public function collect(string $directory, int $days = 90): array
    {
        $volatility = [];
        
        // Ensure directory is absolute path for matching
        $directory = realpath($directory);
        
        // Git command to get commit counts per file in the last X days
        // git log --name-only --format='' --since="90 days ago" <directory> | sort | uniq -c
        // This gives total commits touching the file. 
        // Note: moved (renamed) files might be tricky, but for PoC simple log is fine.
        
        $cmd = sprintf(
            'git log --name-only --format="" --since="%d days ago" %s | sort | uniq -c',
            $days,
            escapeshellarg($directory)
        );

        exec($cmd, $output, $returnVar);

        if ($returnVar !== 0) {
            // Git might not be initialized or error
            // Return empty array or throw? For PoC, empty is safer fallback.
            error_log("Warning: Failed to run git log in $directory");
            return [];
        }

        foreach ($output as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // Format: "   5 src/Foo.php"
            if (preg_match('/^(\d+)\s+(.+)$/', $line, $matches)) {
                $count = (int)$matches[1];
                $file = $matches[2];
                // git output paths are relative to repo root usually, or relative to CWD if run from subdir?
                // If we run git from project root, paths are relative to root.
                // We need to map them to absolute paths to match ClassInfo->filePath.
                
                // Assuming script is run from project root or we can resolve it.
                // Let's assume we run from where .git is.
                // Ideally we find .git root.
                // For this PoC, let's assume relative path resolving from CWD.
                $absPath = realpath($file);
                if ($absPath) {
                   $volatility[$absPath] = $count;
                }
            }
        }

        return $volatility;
    }
}
