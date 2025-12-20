<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure\PhpParser\Visitor;

use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Domain\RepositoryInterface;
use PhpParser\Node;
use PhpParser\NodeVisitor;

class ClassVisitor implements NodeVisitor
{
    private string $filePath;
    private DomainFactory $factory;
    private RepositoryInterface $repository;

    public function __construct(string $filePath, DomainFactory $factory, RepositoryInterface $repository)
    {
        $this->filePath = $filePath;
        $this->factory = $factory;
        $this->repository = $repository;
    }

    public function beforeTraverse(array $nodes)
    {
        return null;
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

    public function leaveNode(Node $node)
    {
        return null;
    }

    public function afterTraverse(array $nodes)
    {
        return null;
    }
}
