<?php

declare(strict_types=1);

namespace PhpCoupling\Application\Collector;

use PhpCoupling\Domain\AstTraverserInterface;
use PhpCoupling\Domain\FileSystemInterface;
use PhpCoupling\Domain\ParserInterface;

class DependencyCollector
{
    private ParserInterface $parser;
    private FileSystemInterface $fileSystem;
    private AstTraverserInterface $traverser;
    private VisitorFactoryInterface $visitorFactory;

    public function __construct(
        ParserInterface $parser,
        FileSystemInterface $fileSystem,
        AstTraverserInterface $traverser,
        VisitorFactoryInterface $visitorFactory
    ) {
        $this->parser = $parser;
        $this->fileSystem = $fileSystem;
        $this->traverser = $traverser;
        $this->visitorFactory = $visitorFactory;
    }

    public function collect(string $directory): void
    {
        $files = $this->fileSystem->findPhpFiles($directory);

        foreach ($files as $filePath) {
            $this->scanFile($filePath);
        }
    }

    private function scanFile(string $filePath): void
    {
        try {
            $code = file_get_contents($filePath);
            if ($code === false) {
                return;
            }
            $stmts = $this->parser->parse($code);

            if ($stmts === null) {
                return;
            }

            $visitors = $this->visitorFactory->createDependencyVisitor();
            $this->traverser->traverse($stmts, $visitors);

        } catch (\Throwable $e) {
            error_log("Failed to parse dependencies for $filePath: " . $e->getMessage());
        }
    }
}
