<?php

declare(strict_types=1);

namespace PhpCoupling\Collector;

use PhpCoupling\Domain\AstTraverserInterface;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Domain\FileSystemInterface;
use PhpCoupling\Domain\ParserInterface;
use PhpCoupling\Domain\RepositoryInterface;
use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;

class DependencyCollector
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

            $visitor = new class($this->factory, $this->repository) extends NodeVisitorAbstract {
                private DomainFactory $factory;
                private RepositoryInterface $repository;
                private ?string $currentClass = null;

                public function __construct(DomainFactory $factory, RepositoryInterface $repository)
                {
                    $this->factory = $factory;
                    $this->repository = $repository;
                }

                public function enterNode(Node $node)
                {
                    if ($node instanceof Node\Stmt\ClassLike && $node->namespacedName) {
                        $this->currentClass = $node->namespacedName->toString();
                    }

                    if ($this->currentClass === null) {
                        return null;
                    }

                    $this->extractDependencies($node);

                    return null;
                }

                public function leaveNode(Node $node)
                {
                    if ($node instanceof Node\Stmt\ClassLike) {
                        $this->currentClass = null;
                    }
                    return null;
                }

                private function extractDependencies(Node $node): void
                {
                    // Extends
                    if ($node instanceof Node\Stmt\Class_ && $node->extends) {
                        $this->addDependency($node->extends->toString(), Dependency::TYPE_EXTENDS, $node->getLine());
                    }

                    // Implements
                    if ($node instanceof Node\Stmt\Class_ || $node instanceof Node\Stmt\Interface_) {
                        foreach ($node->implements ?? [] as $interface) {
                            $this->addDependency($interface->toString(), Dependency::TYPE_IMPLEMENTS, $node->getLine());
                        }
                    }

                    // Trait Use
                    if ($node instanceof Node\Stmt\TraitUse) {
                        foreach ($node->traits as $trait) {
                            $this->addDependency($trait->toString(), Dependency::TYPE_USE_TRAIT, $node->getLine());
                        }
                    }

                    // new ClassName()
                    if ($node instanceof Node\Expr\New_ && $node->class instanceof Node\Name) {
                        $this->addDependency($node->class->toString(), Dependency::TYPE_NEW, $node->getLine());
                    }

                    // Static call
                    if ($node instanceof Node\Expr\StaticCall && $node->class instanceof Node\Name) {
                        $this->addDependency($node->class->toString(), Dependency::TYPE_STATIC_CALL, $node->getLine());
                    }

                    // Static property access
                    if ($node instanceof Node\Expr\StaticPropertyFetch && $node->class instanceof Node\Name) {
                        $this->addDependency($node->class->toString(), Dependency::TYPE_STATIC_CALL, $node->getLine());
                    }

                    // Property type hint
                    if ($node instanceof Node\Stmt\Property) {
                        $typeName = $this->getTypeName($node->type);
                        if ($typeName) {
                            $this->addDependency($typeName, Dependency::TYPE_PROPERTY, $node->getLine());
                        }
                    }

                    // Method parameter or return type
                    if ($node instanceof Node\Stmt\ClassMethod) {
                        foreach ($node->params as $param) {
                            $typeName = $this->getTypeName($param->type);
                            if ($typeName) {
                                $this->addDependency($typeName, Dependency::TYPE_METHOD_PARAM, $node->getLine());
                            }
                        }
                        $returnTypeName = $this->getTypeName($node->returnType);
                        if ($returnTypeName) {
                            $this->addDependency($returnTypeName, Dependency::TYPE_METHOD_RETURN, $node->getLine());
                        }
                    }
                }

                private function getTypeName($type): ?string
                {
                    if ($type instanceof Node\Name) {
                        return $type->toString();
                    }
                    if ($type instanceof Node\NullableType && $type->type instanceof Node\Name) {
                        return $type->type->toString();
                    }
                    return null;
                }

                private function addDependency(string $target, string $type, int $line): void
                {
                    if (in_array(strtolower($target), ['self', 'static', 'parent', 'string', 'int', 'bool', 'void', 'array', 'iterable', 'object'])) {
                        return;
                    }

                    $dependency = $this->factory->createDependency(
                        $this->currentClass,
                        $target,
                        $type,
                        $line
                    );
                    $this->repository->saveDependency($dependency);
                }
            };

            $this->traverser->traverse($stmts, [$visitor]);

        } catch (\Throwable $e) {
            error_log("Failed to parse dependencies for $filePath: " . $e->getMessage());
        }
    }
}
