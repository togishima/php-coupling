<?php

declare(strict_types=1);

namespace PhpCoupling\Collector;

use PhpCoupling\Domain\Dependency;
use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitorAbstract;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class DependencyCollector
{
    private Parser $parser;
    /** @var Dependency[] */
    private array $dependencies = [];

    public function __construct()
    {
        $this->parser = (new ParserFactory())->createForNewestSupportedVersion();
    }

    /**
     * @return Dependency[]
     */
    public function collect(string $directory): array
    {
        $this->dependencies = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));

        foreach ($files as $file) {
            if ($file->isDir() || $file->getExtension() !== 'php') {
                continue;
            }

            $this->scanFile($file->getPathname());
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

            $traverser = new NodeTraverser();
            $traverser->addVisitor(new NameResolver());
            $traverser->addVisitor(new class($this->dependencies) extends NodeVisitorAbstract {
                private array $dependencies;
                private ?string $currentClass = null;

                public function __construct(array &$dependencies)
                {
                    $this->dependencies = &$dependencies;
                }

                public function enterNode(Node $node)
                {
                    // Track current class context
                    if ($node instanceof Node\Stmt\ClassLike) {
                        if ($node->namespacedName) {
                            $this->currentClass = $node->namespacedName->toString();
                        } elseif ($node->name) {
                            $this->currentClass = (string) $node->name;
                        }
                    }

                    if ($this->currentClass === null) {
                        return null;
                    }

                    // 1. Inheritance (Extends)
                    if ($node instanceof Node\Stmt\Class_ && $node->extends) {
                        $target = $node->extends->toString();
                        $this->addDependency($target, Dependency::TYPE_EXTENDS, $node->getLine());
                    }

                    // 2. Implementation (Implements)
                    if ($node instanceof Node\Stmt\Class_ && !empty($node->implements)) {
                        foreach ($node->implements as $interface) {
                            $this->addDependency($interface->toString(), Dependency::TYPE_IMPLEMENTS, $interface->getLine());
                        }
                    }
                    
                    // 2b. Interface Inheritance (Interface extends Interface)
                     if ($node instanceof Node\Stmt\Interface_ && !empty($node->extends)) {
                        foreach ($node->extends as $interface) {
                             $this->addDependency($interface->toString(), Dependency::TYPE_EXTENDS, $interface->getLine());
                        }
                    }

                    // 3. Traits
                    if ($node instanceof Node\Stmt\TraitUse) {
                        foreach ($node->traits as $trait) {
                            $this->addDependency($trait->toString(), Dependency::TYPE_USE_TRAIT, $trait->getLine());
                        }
                    }

                    // 4. Properties (Typed)
                    if ($node instanceof Node\Stmt\Property) {
                        if ($node->type instanceof Node\Name) {
                             $this->addDependency($node->type->toString(), Dependency::TYPE_PROPERTY, $node->getLine());
                        } elseif ($node->type instanceof Node\ComplexType) {
                            // Handle nullable or union types if necessary, simplistic for now
                            // For nullable ?Type, it is usually NullableType wrapping Name
                             if ($node->type instanceof Node\NullableType && $node->type->type instanceof Node\Name) {
                                  $this->addDependency($node->type->type->toString(), Dependency::TYPE_PROPERTY, $node->getLine());
                             }
                        }
                    }

                    // 5. Method Parameters and Return Types
                    if ($node instanceof Node\Stmt\ClassMethod) {
                        foreach ($node->params as $param) {
                            if ($param->type instanceof Node\Name) {
                                $this->addDependency($param->type->toString(), Dependency::TYPE_METHOD_PARAM, $param->getLine());
                            } elseif ($param->type instanceof Node\NullableType && $param->type->type instanceof Node\Name) {
                                 $this->addDependency($param->type->type->toString(), Dependency::TYPE_METHOD_PARAM, $param->getLine());
                            }
                        }
                        
                        if ($node->returnType instanceof Node\Name) {
                            $this->addDependency($node->returnType->toString(), Dependency::TYPE_METHOD_RETURN, $node->getLine());
                        } elseif ($node->returnType instanceof Node\NullableType && $node->returnType->type instanceof Node\Name) {
                             $this->addDependency($node->returnType->type->toString(), Dependency::TYPE_METHOD_RETURN, $node->getLine());
                        }
                    }

                    // 6. Instantiation (New)
                    if ($node instanceof Node\Expr\New_ && $node->class instanceof Node\Name) {
                        $this->addDependency($node->class->toString(), Dependency::TYPE_NEW, $node->getLine());
                    }

                    // 7. Static Calls
                    if ($node instanceof Node\Expr\StaticCall && $node->class instanceof Node\Name) {
                        // Exclude self, static, parent
                        $className = $node->class->toString();
                        if (!in_array($className, ['self', 'static', 'parent'])) {
                             $this->addDependency($className, Dependency::TYPE_STATIC_CALL, $node->getLine());
                        }
                    }
                    
                    return null;
                }

                private function addDependency(string $target, string $type, int $line): void
                {
                    // Filter out built-in types (int, string, bool, etc.) roughly if they are not namespaced? 
                    // Actually Node\Name usually resolves to what is written. 
                    // Standard PHP classes (Exception, DateTime) are valid dependencies.
                    // Scalar types usually don't come as Node\Name in property types in newer parsed versions unless they are actually classes?
                    // Let's keep it simple and filter later if needed or rely on ClassMap to validate existence.
                    
                    $this->dependencies[] = new Dependency(
                        $this->currentClass,
                        $target,
                        $type,
                        $line
                    );
                }
            });

            $traverser->traverse($stmts);

        } catch (\Throwable $e) {
            error_log("Failed to parse dependencies for $filePath: " . $e->getMessage());
        }
    }
}
