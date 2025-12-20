<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

class ClassInfo
{
    public const TYPE_CLASS = 'class';
    public const TYPE_ABSTRACT = 'abstract';
    public const TYPE_INTERFACE = 'interface';
    public const TYPE_TRAIT = 'trait';

    public string $name;
    public string $filePath;
    public string $type;

    public function __construct(string $name, string $filePath, string $type)
    {
        $this->name = $name;
        $this->filePath = $filePath;
        $this->type = $type;
    }

    public function isAbstract(): bool
    {
        return $this->type === self::TYPE_ABSTRACT;
    }

    public function isInterface(): bool
    {
        return $this->type === self::TYPE_INTERFACE;
    }
}
