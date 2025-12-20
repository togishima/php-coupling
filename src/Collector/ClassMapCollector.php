<?php

declare(strict_types=1);

namespace PhpCoupling\Collector;

use PhpCoupling\Domain\AstTraverserInterface;
use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Domain\FileSystemInterface;
use PhpCoupling\Domain\ParserInterface;
use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;

class ClassMapCollector
{
    private ParserInterface $parser;
    private FileSystemInterface $fileSystem;
    private AstTraverserInterface $traverser;
    private DomainFactory $factory;

    /** @var array<string, ClassInfo> */
    private array $classMap = [];

    public function __construct(
        ParserInterface $parser,
        FileSystemInterface $fileSystem,
        AstTraverserInterface $traverser,
        DomainFactory $factory
    ) {
        $this->parser = $parser;
        $this->fileSystem = $fileSystem;
        $this->traverser = $traverser;
        $this->factory = $factory;
    }

    public function collect(string $directory): array
    {
        $this->classMap = [];
        $files = $this->fileSystem->findPhpFiles($directory);

        foreach ($files as $filePath) {
            $this->scanFile($filePath);
        }

        return $this->classMap;
    }

    private function scanFile(string $filePath): void
    {
        try {
            $code = file_get_contents($filePath);
            $stmts = $this->parser->parse($code);

            if ($stmts === null) {
                return;
            }

            $visitor = new class($this->classMap, $filePath, $this->factory) extends NodeVisitorAbstract {
                private array $classMap;
                private string $filePath;
                private DomainFactory $factory;

                public function __construct(array &$classMap, string $filePath, DomainFactory $factory)
                {
                    $this->classMap = &$classMap;
                    $this->filePath = $filePath;
                    $this->factory = $factory;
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

                        // Store in map via factory
                        $this->classMap[$name] = $this->factory->createClassInfo($name, $this->filePath, $type);
                    }
                    return null;
                }
            };

            $this->traverser->traverse($stmts, [$visitor]);

        } catch (\Throwable $e) {
            // Ignore parse errors for now
            error_log("Failed to parse $filePath: " . $e->getMessage());
        }
    }
}
