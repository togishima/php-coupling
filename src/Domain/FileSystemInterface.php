<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

interface FileSystemInterface
{
    /**
     * @param string $directory
     * @return string[] List of absolute file paths
     */
    public function findPhpFiles(string $directory): array;
}
