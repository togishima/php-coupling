<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure;

use PhpCoupling\Domain\ClassInfo;
use PhpCoupling\Domain\Dependency;
use PhpCoupling\Domain\DomainFactory;
use PhpCoupling\Domain\RepositoryInterface;
use PDO;

class SqliteRepository implements RepositoryInterface
{
    private PDO $pdo;
    private DomainFactory $factory;

    public function __construct(PDO $pdo, DomainFactory $factory)
    {
        $this->pdo = $pdo;
        $this->factory = $factory;
        $this->initSchema();
    }

    private function initSchema(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS classes (
                name TEXT PRIMARY KEY,
                file_path TEXT,
                type TEXT
            );
            CREATE TABLE IF NOT EXISTS dependencies (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                source TEXT,
                target TEXT,
                type TEXT,
                line INTEGER
            );
            CREATE INDEX IF NOT EXISTS idx_dependencies_source ON dependencies(source);
        ");
    }

    public function saveClass(ClassInfo $class): void
    {
        $stmt = $this->pdo->prepare("INSERT OR REPLACE INTO classes (name, file_path, type) VALUES (?, ?, ?)");
        $stmt->execute([$class->name, $class->filePath, $class->type]);
    }

    public function saveDependency(Dependency $dependency): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO dependencies (source, target, type, line) VALUES (?, ?, ?, ?)");
        $stmt->execute([$dependency->sourceClass, $dependency->targetClass, $dependency->type, $dependency->line]);
    }

    public function getClassMap(): array
    {
        $stmt = $this->pdo->query('SELECT name, file_path, type FROM classes');
        if ($stmt === false) {
            return [];
        }
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        
        $map = [];
        foreach ($rows as $row) {
            $map[$row['name']] = $this->factory->createClassInfo($row['name'], $row['file_path'], $row['type']);
        }
        return $map;
    }

    public function getDependencies(): array
    {
        $stmt = $this->pdo->query('SELECT source, target, type, line FROM dependencies');
        if ($stmt === false) {
            return [];
        }
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        
        $dependencies = [];
        foreach ($rows as $row) {
            $dependencies[] = $this->factory->createDependency($row['source'], $row['target'], $row['type'], (int)$row['line']);
        }
        return $dependencies;
    }

    public function clear(): void
    {
        $this->pdo->exec("DELETE FROM classes");
        $this->pdo->exec("DELETE FROM dependencies");
    }
}
