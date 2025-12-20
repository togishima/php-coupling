<?php

declare(strict_types=1);

namespace PhpCoupling\Domain;

interface ParserInterface
{
    /**
     * @param string $code
     * @return array|\PhpParser\Node[]|null
     */
    /**
     * @return array<mixed>
     */
    public function parse(string $code): array;
}
