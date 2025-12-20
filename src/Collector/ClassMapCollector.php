<?php

declare(strict_types=1);

namespace PhpCoupling\Collector;

use PhpCoupling\Domain\AstTraverserInterface;
use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Domain\FileSystemInterface;
use PhpCoupling\Domain\ParserInterface;
use PhpCoupling\Domain\RepositoryInterface;
use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;

class ClassMapCollector
{
    private ParserInterface $parser;
    private FileSystemInterface $fileSystem;
    private AstTraverserInterface $traverser;
    private DomainFactory $factory;
    private RepositoryInterface $repository;

    public function __construct(
        ParserInterface $parser,
        FileSystemInterface $fileSystem,
        AstTraverserInterface $traverser,
        DomainFactory $factory,
        RepositoryInterface $repository
    ) {
        $this->parser = $parser;
        $this->fileSystem = $fileSystem;
        $this->traverser = $traverser;
        $this->factory = $factory;
        $this->repository = $repository;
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
            $stmts = $this->parser->parse($code);

            if ($stmts === null) {
                return;
            }

            $visitor = new class($filePath, $this->factory, $this->repository) extends NodeVisitorAbstract {
                private string $filePath;
                private DomainFactory $factory;
                private RepositoryInterface $repository;

                public function __construct(string $filePath, DomainFactory $factory, RepositoryInterface $repository)
                {
                    $this->filePath = $filePath;
                    $this->factory = $factory;
                    $this->repository = $repository;
                }

                public function enterNode(Node $node)
                {
                    if ($node instanceof Node\Stmt\ClassLike) {
                        $name = $node->namespacedName ? $node->namespacedName->toString() : (string) $node->name;
                        $type = ClassInfo::TYPE_CLASS;

                        if ($node instanceof Node\Stmt\Interface_) {
                            $type = ClassInfo::TYPE_INTERFACE;
                        } elseif ($node instanceof Node\Stmt\Trait_) {
                            $type = ClassInfo::TYPE_TRAIT;
                        } elseif ($node instanceof Node\Stmt\Class_) {
                            if ($node->isAbstract()) {
                                $type = ClassInfo::TYPE_ABSTRACT;
                            }
                        }

                        // Save to repository via factory
                        $classInfo = $this->factory->createClassInfo($name, $this->filePath, $type);
                        $this->repository->saveClass($classInfo);
                    }
                    return null;
                }
            };

            $this->traverser->traverse($stmts, [$visitor]);

        } catch (\Throwable $e) {
            error_log("Failed to parse $filePath: " . $e->getMessage());
        }
    }
}
