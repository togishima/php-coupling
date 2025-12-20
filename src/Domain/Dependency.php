<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

class Dependency
{
    public const TYPE_EXTENDS = 'extends';
    public const TYPE_IMPLEMENTS = 'implements';
    public const TYPE_USE_TRAIT = 'use_trait';
    public const TYPE_PROPERTY = 'property';
    public const TYPE_METHOD_PARAM = 'method_param';
    public const TYPE_METHOD_RETURN = 'method_return';
    public const TYPE_NEW = 'new';
    public const TYPE_STATIC_CALL = 'static_call';

    public string $sourceClass;
    public string $targetClass;
    public string $type;
    public int $line;

    public function __construct(string $sourceClass, string $targetClass, string $type, int $line)
    {
        $this->sourceClass = $sourceClass;
        $this->targetClass = $targetClass;
        $this->type = $type;
        $this->line = $line;
    }
}
