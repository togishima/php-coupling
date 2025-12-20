<?php

declare(strict_types=1);

namespace PhpCoupling\Collector;

use PhpCoupling\Domain\AstTraverserInterface;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Domain\FileSystemInterface;
use PhpCoupling\Domain\ParserInterface;
use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;

class DependencyCollector
{
    private ParserInterface $parser;
    private FileSystemInterface $fileSystem;
    private AstTraverserInterface $traverser;
    private DomainFactory $factory;

    /** @var Dependency[] */
    private array $dependencies = [];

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

    /**
     * @return Dependency[]
     */
    public function collect(string $directory): array
    {
        $this->dependencies = [];
        $files = $this->fileSystem->findPhpFiles($directory);

        foreach ($files as $filePath) {
            $this->scanFile($filePath);
        }

        return $this->dependencies;
    }

    private function scanFile(string $filePath): void
    {
        try {
            $code = file_get_contents($filePath);
            $stmts = $this->parser->parse($code);

            if ($stmts === null) {
                return;
            }

            $visitor = new class($this->dependencies, $this->factory) extends NodeVisitorAbstract {
                private array $dependencies;
                private DomainFactory $factory;
                private ?string $currentClass = null;

                public function __construct(array &$dependencies, DomainFactory $factory)
                {
                    $this->dependencies = &$dependencies;
                    $this->factory = $factory;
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
                                $this->addDependency($typeName, Dependency::TYPE_METHOD_PARAM, $param->getLine());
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
                    // Filter out built-in types
                    if (in_array(strtolower($target), ['self', 'static', 'parent', 'string', 'int', 'bool', 'void', 'array', 'iterable', 'object'])) {
                        return;
                    }

                    $this->dependencies[] = $this->factory->createDependency(
                        $this->currentClass,
                        $target,
                        $type,
                        $line
                    );
                }
            };

            $this->traverser->traverse($stmts, [$visitor]);

        } catch (\Throwable $e) {
            error_log("Failed to parse dependencies for $filePath: " . $e->getMessage());
        }
    }
}
