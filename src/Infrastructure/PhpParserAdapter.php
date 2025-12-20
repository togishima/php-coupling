<?php

declare(strict_types=1);

namespace PhpCoupling\Infrastructure;

use PhpCoupling\Domain\ParserInterface;
use PhpParser\Parser;

class PhpParserAdapter implements ParserInterface
{
    private Parser $parser;

    public function __construct(Parser $parser)
    {
        $this->parser = $parser;
    }

    public function parse(string $code): ?array
    {
        return $this->parser->parse($code);
    }
}
