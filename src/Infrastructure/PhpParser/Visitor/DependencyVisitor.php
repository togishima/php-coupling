<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure\PhpParser\Visitor;

use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Domain\RepositoryInterface;
use PhpParser\Node;
use PhpParser\NodeVisitor;

class DependencyVisitor implements NodeVisitor
{
    private DomainFactory $factory;
    private RepositoryInterface $repository;
    private ?string $currentClass = null;

    public function __construct(DomainFactory $factory, RepositoryInterface $repository)
    {
        $this->factory = $factory;
        $this->repository = $repository;
    }

    public function beforeTraverse(array $nodes)
    {
        $this->currentClass = null;
        return null;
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

    public function afterTraverse(array $nodes)
    {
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

    /**
     * @param Node|null $type
     */
    private function getTypeName(?Node $type): ?string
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
        if (in_array(strtolower($target), ['self', 'static', 'parent', 'string', 'int', 'bool', 'void', 'array', 'iterable', 'object'], true)) {
            return;
        }

        // Exclude PHP built-in classes
        try {
            if (class_exists($target) || interface_exists($target) || trait_exists($target)) {
                $reflection = new \ReflectionClass($target);
                if ($reflection->isInternal()) {
                    return;
                }
            }
        } catch (\Throwable $e) {
            // Ignore if we can't reflect or check existence
        }

        if (!$this->currentClass || !$target) {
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
}
