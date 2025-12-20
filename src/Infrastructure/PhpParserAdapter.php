<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure;

use PhpCoupling\Domain\ParserInterface;
use PhpParser\Error;
use PhpParser\Parser;

class PhpParserAdapter implements ParserInterface
{
    private Parser $parser;

    public function __construct(Parser $parser)
    {
        $this->parser = $parser;
    }

    public static function createDefault(): self
    {
        $factory = new \PhpParser\ParserFactory();
        return new self($factory->createForNewestSupportedVersion());
    }

    /**
     * @return array<mixed>
     */
    public function parse(string $code): array
    {
        try {
            $stmts = $this->parser->parse($code);
            return $stmts ?? [];
        } catch (Error $e) {
            return [];
        }
    }
}
