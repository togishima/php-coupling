<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure;

use PhpCoupling\Domain\FileSystemInterface;

class SingleFileSystem implements FileSystemInterface
{
    public function findPhpFiles(string $directory): array
    {
        return [$directory];
    }
}
