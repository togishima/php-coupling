<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure\PhpParser;

use PhpCoupling\Application\Collector\VisitorFactoryInterface;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Domain\RepositoryInterface;
use PhpCoupling\Infrastructure\PhpParser\Visitor\ClassVisitor;
use PhpCoupling\Infrastructure\PhpParser\Visitor\DependencyVisitor;
use PhpParser\NodeVisitor\NameResolver;

class PhpParserVisitorFactory implements VisitorFactoryInterface
{
    private DomainFactory $factory;
    private RepositoryInterface $repository;

    public function __construct(DomainFactory $factory, RepositoryInterface $repository)
    {
        $this->factory = $factory;
        $this->repository = $repository;
    }

    public function createClassVisitor(string $filePath): array
    {
        // Require NameResolver to handle namespaced names
        return [
            new NameResolver(),
            new ClassVisitor($filePath, $this->factory, $this->repository)
        ];
    }

    public function createDependencyVisitor(): array
    {
        return [
            new NameResolver(),
            new DependencyVisitor($this->factory, $this->repository)
        ];
    }
}
