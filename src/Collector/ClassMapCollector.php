<?php

declare(strict_types=1);

namespace PhpCoupling\Collector;

use PhpCoupling\Domain\ClassInfo;
use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitorAbstract;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class ClassMapCollector
{
    private Parser $parser;
    /** @var array<string, ClassInfo> */
    private array $classMap = [];

    public function __construct()
    {
        $this->parser = (new ParserFactory())->createForNewestSupportedVersion();
    }

    public function collect(string $directory): array
    {
        $this->classMap = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));

        foreach ($files as $file) {
            if ($file->isDir() || $file->getExtension() !== 'php') {
                continue;
            }

            $this->scanFile($file->getPathname());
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

            $traverser = new NodeTraverser();
            $traverser->addVisitor(new NameResolver());
            $traverser->addVisitor(new class($this->classMap, $filePath) extends NodeVisitorAbstract {
                private array $classMap;
                private string $filePath;

                public function __construct(array &$classMap, string $filePath)
                {
                    $this->classMap = &$classMap;
                    $this->filePath = $filePath;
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

                        // Store in map
                        $this->classMap[$name] = new ClassInfo($name, $this->filePath, $type);
                    }
                    return null;
                }
            });

            $traverser->traverse($stmts);

        } catch (\Throwable $e) {
            // Ignore parse errors for now
            error_log("Failed to parse $filePath: " . $e->getMessage());
        }
    }
}
